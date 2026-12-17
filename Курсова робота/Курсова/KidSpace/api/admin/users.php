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
$currentAdminId = getUserId();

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

try {
    if ($method === "GET") {
        if (isset($_GET["id"])) {
            $id = filter_var($_GET["id"], FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                respond(false, "Некоректний ID.", 400);
            }

            $stmt = $pdo->prepare("
                SELECT
                    u.user_id AS id,
                    u.name,
                    u.email,
                    u.role_id,
                    r.name AS role,
                    u.created_at
                FROM users AS u
                INNER JOIN roles AS r
                    ON u.role_id = r.role_id
                WHERE u.user_id = ?
            ");

            $stmt->execute([$id]);
            $user = $stmt->fetch();

            if (!$user) {
                respond(false, "Користувача не знайдено.", 404);
            }

            $user["id"] = (int) $user["id"];
            $user["role_id"] = (int) $user["role_id"];
            $user["is_current"] = $id === $currentAdminId;

            $stmt = $pdo->prepare("
                SELECT
                    order_id AS id,
                    total,
                    status,
                    city,
                    delivery_service,
                    created_at
                FROM orders
                WHERE user_id = ?
                ORDER BY order_id DESC
            ");

            $stmt->execute([$id]);
            $orders = $stmt->fetchAll();

            $statistics = [
                "orders_count" => count($orders),
                "completed_orders" => 0,
                "cancelled_orders" => 0,
                "total_amount" => 0
            ];

            foreach ($orders as &$order) {
                $order["id"] = (int) $order["id"];
                $order["total"] = (float) $order["total"];
                $order["number"] = sprintf("KS-%06d", $order["id"]);

                if ($order["status"] === "Скасовано") {
                    $statistics["cancelled_orders"]++;
                } else {
                    $statistics["total_amount"] += $order["total"];
                }

                if ($order["status"] === "Виконано") {
                    $statistics["completed_orders"]++;
                }
            }

            unset($order);

            $statistics["total_amount"] = round(
                $statistics["total_amount"],
                2
            );

            $user["orders"] = $orders;
            $user["statistics"] = $statistics;

            respond(true, "Користувача отримано.", 200, [
                "user" => $user
            ]);
        }

        $users = $pdo->query("
            SELECT
                u.user_id AS id,
                u.name,
                u.email,
                u.role_id,
                r.name AS role,
                u.created_at,
                COUNT(o.order_id) AS orders_count,
                COALESCE(SUM(
                    CASE
                        WHEN o.status <> 'Скасовано'
                            THEN o.total
                        ELSE 0
                    END
                ), 0) AS total_amount
            FROM users AS u
            INNER JOIN roles AS r
                ON u.role_id = r.role_id
            LEFT JOIN orders AS o
                ON u.user_id = o.user_id
            GROUP BY
                u.user_id,
                u.name,
                u.email,
                u.role_id,
                r.name,
                u.created_at
            ORDER BY u.user_id DESC
        ")->fetchAll();

        $statistics = [
            "total" => count($users),
            "customers" => 0,
            "admins" => 0,
            "new_users" => 0
        ];

        $newUsersDate = strtotime("-30 days");

        foreach ($users as &$user) {
            foreach (["id", "role_id", "orders_count"] as $field) {
                $user[$field] = (int) $user[$field];
            }

            $user["total_amount"] = (float) $user["total_amount"];
            $user["is_current"] = $user["id"] === $currentAdminId;

            if ($user["role"] === "Admin") {
                $statistics["admins"]++;
            }

            if ($user["role"] === "User") {
                $statistics["customers"]++;
            }

            if (strtotime($user["created_at"]) >= $newUsersDate) {
                $statistics["new_users"]++;
            }
        }

        unset($user);

        $roles = $pdo->query("
            SELECT role_id, name
            FROM roles
            WHERE name IN ('User', 'Admin')
            ORDER BY role_id
        ")->fetchAll();

        foreach ($roles as &$role) {
            $role["role_id"] = (int) $role["role_id"];
        }

        unset($role);

        respond(true, "Користувачів успішно отримано.", 200, [
            "users" => $users,
            "statistics" => $statistics,
            "roles" => $roles,
            "current_admin_id" => $currentAdminId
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

    $roleId = filter_var(
        $data["role_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1 || !$roleId || $roleId < 1) {
        respond(false, "Некоректний ID або роль.", 400);
    }

    if ($id === $currentAdminId) {
        respond(false, "Ви не можете змінювати власну роль.", 403);
    }

    $pdo->beginTransaction();

    $adminIds = $pdo->query("
        SELECT u.user_id
        FROM users AS u
        INNER JOIN roles AS r
            ON u.role_id = r.role_id
        WHERE r.name = 'Admin'
        ORDER BY u.user_id
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_COLUMN);

    $adminIds = array_map("intval", $adminIds);

    if (!in_array($currentAdminId, $adminIds, true)) {
        $pdo->rollBack();

        respond(false, "Доступ заборонено.", 403);
    }

    $stmt = $pdo->prepare("
        SELECT
            u.role_id,
            r.name AS role
        FROM users AS u
        INNER JOIN roles AS r
            ON u.role_id = r.role_id
        WHERE u.user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        $pdo->rollBack();

        respond(false, "Користувача не знайдено.", 404);
    }

    $stmt = $pdo->prepare("
        SELECT name
        FROM roles
        WHERE role_id = ?
            AND name IN ('User', 'Admin')
    ");

    $stmt->execute([$roleId]);
    $newRole = $stmt->fetchColumn();

    if (!$newRole) {
        $pdo->rollBack();

        respond(false, "Роль не знайдено.", 404);
    }

    if ((int) $user["role_id"] === $roleId) {
        $pdo->rollBack();

        respond(true, "Роль не змінилася.");
    }

    if (
        $user["role"] === "Admin" &&
        $newRole === "User" &&
        count($adminIds) <= 1
    ) {
        $pdo->rollBack();

        respond(
            false,
            "Неможливо позбавити прав останнього адміністратора.",
            409
        );
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET role_id = ?
        WHERE user_id = ?
    ");

    $stmt->execute([$roleId, $id]);

    $pdo->commit();

    respond(true, "Роль користувача успішно змінено.", 200, [
        "id" => $id,
        "role_id" => $roleId,
        "old_role" => $user["role"],
        "role" => $newRole
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    respond(false, "Помилка під час роботи з користувачами.", 500);
}