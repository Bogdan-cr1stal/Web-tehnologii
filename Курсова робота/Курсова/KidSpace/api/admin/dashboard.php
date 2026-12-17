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

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    respond(false, "Недопустимий метод запиту.", 405);
}

try {
    $statistics = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM products) AS products,
            (SELECT COUNT(*) FROM categories) AS categories,
            (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM orders
             WHERE status = 'Нове') AS new_orders,
            (SELECT COALESCE(SUM(total), 0)
             FROM orders
             WHERE status <> 'Скасовано') AS total_amount
    ")->fetch();

    $recentOrders = $pdo->query("
        SELECT
            order_id,
            full_name,
            city,
            total,
            status,
            created_at
        FROM orders
        ORDER BY order_id DESC
        LIMIT 5
    ")->fetchAll();

    $lowStockProducts = $pdo->query("
        SELECT
            p.product_id,
            p.name,
            p.stock,
            c.name AS category
        FROM products AS p
        INNER JOIN categories AS c
            ON p.category_id = c.category_id
        WHERE p.is_active = 1
            AND p.stock <= 5
        ORDER BY p.stock, p.name
        LIMIT 10
    ")->fetchAll();

    respond(true, "Статистику отримано.", 200, [
        "statistics" => $statistics,
        "recent_orders" => $recentOrders,
        "low_stock_products" => $lowStockProducts
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(false, "Не вдалося отримати статистику.", 500);
}