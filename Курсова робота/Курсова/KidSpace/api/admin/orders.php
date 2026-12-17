<?php

require_once __DIR__ . "/../../includes/auth.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond(
    bool $success,
    string $message,
    int $status = 200,
    ?array $data = null
): void {
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (!isLoggedIn()) {
    respond(false, "Необхідно авторизуватися.", 401);
}

if (!isAdmin()) {
    respond(false, "Доступ заборонено.", 403);
}

$method = $_SERVER["REQUEST_METHOD"];

if (!in_array($method, ["GET", "PUT"], true)) {
    respond(false, "Недопустимий метод запиту.", 405);
}

if ($method === "PUT") {
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        respond(false, "Оновіть сторінку.", 403);
    }
}

$transitions = [
    "Нове" => ["Підтверджено", "Скасовано"],
    "Підтверджено" => ["Відправлено", "Скасовано"],
    "Відправлено" => ["Виконано"],
    "Виконано" => [],
    "Скасовано" => []
];

$statuses = array_keys($transitions);

try {
    if ($method === "GET") {
        if (isset($_GET["id"])) {
            $id = filter_var(
                $_GET["id"],
                FILTER_VALIDATE_INT
            );

            if (!$id || $id < 1) {
                respond(false, "Некоректний ID.", 400);
            }

            $stmt = $pdo->prepare("
                SELECT
                    o.*,
                    u.name AS user_name,
                    u.email AS user_email
                FROM orders AS o
                LEFT JOIN users AS u
                    ON o.user_id = u.user_id
                WHERE o.order_id = ?
            ");

            $stmt->execute([$id]);
            $order = $stmt->fetch();

            if (!$order) {
                respond(false, "Замовлення не знайдено.", 404);
            }

            $order["id"] = (int) $order["order_id"];
            $order["number"] = sprintf("KS-%06d", $id);
            $order["total"] = (float) $order["total"];

            $stmt = $pdo->prepare("
                SELECT
                    oi.order_item_id,
                    oi.product_id,
                    oi.quantity,
                    oi.price,
                    p.name,
                    p.image,
                    p.emoji,
                    oi.quantity * oi.price AS subtotal
                FROM order_items AS oi
                LEFT JOIN products AS p
                    ON oi.product_id = p.product_id
                WHERE oi.order_id = ?
                ORDER BY oi.order_item_id
            ");

            $stmt->execute([$id]);
            $items = $stmt->fetchAll();

            foreach ($items as &$item) {
                $item["product_id"] = (int) $item["product_id"];
                $item["quantity"] = (int) $item["quantity"];
                $item["price"] = (float) $item["price"];
                $item["subtotal"] = (float) $item["subtotal"];

                $item["image_url"] = $item["image"]
                    ? url($item["image"])
                    : null;
            }

            unset($item);

            $order["items"] = $items;

            respond(true, "Замовлення отримано.", 200, [
                "order" => $order,
                "statuses" => $statuses
            ]);
        }

        $orders = $pdo->query("
            SELECT
                o.order_id AS id,
                o.user_id,
                o.full_name,
                o.phone,
                o.email,
                o.city,
                o.delivery_service,
                o.branch,
                o.total,
                o.status,
                o.created_at,
                COALESCE(i.items_count, 0) AS items_count,
                COALESCE(i.total_quantity, 0) AS total_quantity
            FROM orders AS o
            LEFT JOIN (
                SELECT
                    order_id,
                    COUNT(*) AS items_count,
                    SUM(quantity) AS total_quantity
                FROM order_items
                GROUP BY order_id
            ) AS i
                ON o.order_id = i.order_id
            ORDER BY o.order_id DESC
        ")->fetchAll();

        $statistics = [
            "total" => count($orders),
            "new_orders" => 0,
            "confirmed" => 0,
            "shipped" => 0,
            "completed" => 0,
            "cancelled" => 0,
            "total_amount" => 0
        ];

        $statusKeys = [
            "Нове" => "new_orders",
            "Підтверджено" => "confirmed",
            "Відправлено" => "shipped",
            "Виконано" => "completed",
            "Скасовано" => "cancelled"
        ];

        $totalCents = 0;

        foreach ($orders as &$order) {
            foreach (["id", "items_count", "total_quantity"] as $field) {
                $order[$field] = (int) $order[$field];
            }

            $order["number"] = sprintf("KS-%06d", $order["id"]);
            $order["total"] = (float) $order["total"];

            $key = $statusKeys[$order["status"]] ?? null;

            if ($key !== null) {
                $statistics[$key]++;
            }

            if ($order["status"] !== "Скасовано") {
                $totalCents += (int) round($order["total"] * 100);
            }
        }

        unset($order);

        $statistics["total_amount"] = $totalCents / 100;

        respond(true, "Замовлення отримано.", 200, [
            "orders" => $orders,
            "statistics" => $statistics,
            "statuses" => $statuses
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond(false, "Некоректні дані.", 400);
    }

    $id = filter_var(
        $data["id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $newStatus = $data["status"] ?? "";

    if (!$id || $id < 1) {
        respond(false, "Некоректний ID.", 400);
    }

    if (!in_array($newStatus, $statuses, true)) {
        respond(false, "Некоректний статус.", 400);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT status
        FROM orders
        WHERE order_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);
    $oldStatus = $stmt->fetchColumn();

    if ($oldStatus === false) {
        $pdo->rollBack();

        respond(false, "Замовлення не знайдено.", 404);
    }

    if ($oldStatus === $newStatus) {
        $pdo->rollBack();

        respond(true, "Статус не змінився.");
    }

    if (!in_array(
        $newStatus,
        $transitions[$oldStatus] ?? [],
        true
    )) {
        $pdo->rollBack();

        respond(false, "Недопустима зміна статусу.", 409);
    }

    if ($newStatus === "Скасовано") {
        $stmt = $pdo->prepare("
            SELECT product_id, quantity
            FROM order_items
            WHERE order_id = ?
            ORDER BY product_id
        ");

        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $stockStmt = $pdo->prepare("
            UPDATE products
            SET stock = stock + ?
            WHERE product_id = ?
        ");

        foreach ($items as $item) {
            $stockStmt->execute([
                $item["quantity"],
                $item["product_id"]
            ]);

            if ($stockStmt->rowCount() !== 1) {
                throw new RuntimeException(
                    "Не вдалося повернути товар на склад."
                );
            }
        }
    }

    $stmt = $pdo->prepare("
        UPDATE orders
        SET status = ?
        WHERE order_id = ?
    ");

    $stmt->execute([$newStatus, $id]);

    $pdo->commit();

    $message = $newStatus === "Скасовано"
        ? "Замовлення скасовано. Товари повернено на склад."
        : "Статус замовлення успішно оновлено.";

    respond(true, $message, 200, [
        "id" => $id,
        "old_status" => $oldStatus,
        "status" => $newStatus
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    respond(false, "Помилка під час роботи із замовленнями.", 500);
}