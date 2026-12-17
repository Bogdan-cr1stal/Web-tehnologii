<?php

require_once __DIR__ . "/../includes/auth.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    respond([
        "success" => false,
        "message" => "Недопустимий метод запиту."
    ], 405);
}

if (!isLoggedIn()) {
    respond([
        "success" => false,
        "message" => "Необхідно авторизуватися."
    ], 401);
}

try {
    $categories = $pdo->query("
        SELECT
            c.category_id,
            c.name,
            c.description,
            c.emoji,
            COUNT(p.product_id) AS products_count
        FROM categories AS c
        LEFT JOIN products AS p
            ON c.category_id = p.category_id
            AND p.is_active = 1
        GROUP BY
            c.category_id,
            c.name,
            c.description,
            c.emoji
        ORDER BY c.category_id
    ")->fetchAll();

    respond([
        "success" => true,
        "count" => count($categories),
        "categories" => $categories
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond([
        "success" => false,
        "message" => "Помилка завантаження категорій."
    ], 500);
}