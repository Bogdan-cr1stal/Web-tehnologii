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
    $stmt = $pdo->query("
        SELECT
            p.product_id AS id,
            p.name,
            p.description,
            p.price,
            p.stock,
            p.image,
            p.emoji,
            p.category_id,
            c.name AS category,
            p.brand_id,
            b.name AS brand
        FROM products AS p
        INNER JOIN categories AS c
            ON p.category_id = c.category_id
        LEFT JOIN brands AS b
            ON p.brand_id = b.brand_id
        WHERE p.is_active = 1
        ORDER BY p.product_id
    ");

    $products = $stmt->fetchAll();

    foreach ($products as &$product) {
        $product["id"] = (int) $product["id"];
        $product["price"] = (float) $product["price"];
        $product["stock"] = (int) $product["stock"];
        $product["category_id"] = (int) $product["category_id"];

        $product["brand_id"] = $product["brand_id"] !== null
            ? (int) $product["brand_id"]
            : null;

        $product["image"] = $product["image"]
            ? url($product["image"])
            : "";

        $product["description"] = $product["description"] ?? "";
        $product["emoji"] = $product["emoji"] ?: "🧸";
        $product["brand"] = $product["brand"] ?? "Не зазначено";
    }

    unset($product);

    respond([
        "success" => true,
        "count" => count($products),
        "products" => $products
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond([
        "success" => false,
        "message" => "Не вдалося завантажити товари."
    ], 500);
}