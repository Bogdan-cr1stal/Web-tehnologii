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

if (!in_array($method, ["GET", "POST", "PUT", "DELETE"], true)) {
    respond(false, "Недопустимий метод запиту.", 405);
}

if ($method !== "GET") {
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        respond(false, "Оновіть сторінку.", 403);
    }
}

try {
    if ($method === "GET") {
        $categories = $pdo->query("
            SELECT
                c.category_id AS id,
                c.category_id,
                c.name,
                c.description,
                c.emoji,
                COUNT(p.product_id) AS products_count,
                COUNT(
                    CASE WHEN p.is_active = 1 THEN 1 END
                ) AS active_products_count
            FROM categories AS c
            LEFT JOIN products AS p
                ON c.category_id = p.category_id
            GROUP BY
                c.category_id,
                c.name,
                c.description,
                c.emoji
            ORDER BY c.category_id
        ")->fetchAll();

        $statistics = [
            "total" => count($categories),
            "with_products" => 0,
            "empty" => 0,
            "total_products" => 0
        ];

        foreach ($categories as &$category) {
            foreach ([
                "id",
                "category_id",
                "products_count",
                "active_products_count"
            ] as $field) {
                $category[$field] = (int) $category[$field];
            }

            $category["description"] = $category["description"] ?? "";
            $category["emoji"] = $category["emoji"] ?: "🧸";

            $key = $category["products_count"] > 0
                ? "with_products"
                : "empty";

            $statistics[$key]++;
            $statistics["total_products"] += $category["products_count"];
        }

        unset($category);

        respond(true, "Категорії успішно отримано.", 200, [
            "categories" => $categories,
            "statistics" => $statistics
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond(false, "Некоректні дані.", 400);
    }

    $id = null;

    if ($method === "PUT" || $method === "DELETE") {
        $id = filter_var(
            $data["id"] ?? $data["category_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            respond(false, "Некоректний ID категорії.", 400);
        }

        $stmt = $pdo->prepare("
            SELECT category_id
            FROM categories
            WHERE category_id = ?
        ");

        $stmt->execute([$id]);

        if (!$stmt->fetchColumn()) {
            respond(false, "Категорію не знайдено.", 404);
        }
    }

    if ($method === "DELETE") {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM products
            WHERE category_id = ?
        ");

        $stmt->execute([$id]);

        if ($stmt->fetchColumn() > 0) {
            respond(
                false,
                "Неможливо видалити категорію, яка містить товари.",
                409
            );
        }

        $stmt = $pdo->prepare("
            DELETE FROM categories
            WHERE category_id = ?
        ");

        $stmt->execute([$id]);

        respond(true, "Категорію успішно видалено.");
    }

    $name = is_string($data["name"] ?? null)
        ? trim($data["name"])
        : "";

    $description = is_string($data["description"] ?? null)
        ? trim($data["description"])
        : "";

    $emoji = is_string($data["emoji"] ?? null)
        ? trim($data["emoji"])
        : "";

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        respond(false, "Некоректна назва категорії.", 400);
    }

    if (mb_strlen($description) > 5000) {
        respond(false, "Опис категорії занадто довгий.", 400);
    }

    if (mb_strlen($emoji) > 20) {
        respond(false, "Некоректна іконка категорії.", 400);
    }

    $values = [
        $name,
        $description,
        $emoji ?: "🧸"
    ];

    if ($method === "POST") {
        $stmt = $pdo->prepare("
            INSERT INTO categories (
                name,
                description,
                emoji
            )
            VALUES (?, ?, ?)
        ");

        $stmt->execute($values);

        respond(true, "Категорію успішно додано.", 201, [
            "id" => (int) $pdo->lastInsertId()
        ]);
    }

    $stmt = $pdo->prepare("
        UPDATE categories
        SET
            name = ?,
            description = ?,
            emoji = ?
        WHERE category_id = ?
    ");

    $values[] = $id;

    $stmt->execute($values);

    respond(true, "Категорію успішно оновлено.");

} catch (PDOException $e) {
    $errorCode = $e->errorInfo[1] ?? 0;

    if ($errorCode == 1062) {
        respond(false, "Категорія з такою назвою вже існує.", 409);
    }

    if ($errorCode == 1451) {
        respond(false, "Категорія містить пов’язані товари.", 409);
    }

    error_log($e->getMessage());

    respond(false, "Помилка під час роботи з категоріями.", 500);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(false, "Внутрішня помилка сервера.", 500);
}