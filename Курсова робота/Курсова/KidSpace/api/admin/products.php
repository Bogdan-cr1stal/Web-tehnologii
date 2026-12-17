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
        $products = $pdo->query("
            SELECT
                p.product_id AS id,
                p.category_id,
                p.brand_id,
                p.name,
                p.description,
                p.price,
                p.stock,
                p.image,
                p.emoji,
                p.is_active,
                p.created_at,
                c.name AS category,
                b.name AS brand
            FROM products AS p
            INNER JOIN categories AS c
                ON p.category_id = c.category_id
            LEFT JOIN brands AS b
                ON p.brand_id = b.brand_id
            ORDER BY p.product_id DESC
        ")->fetchAll();

        $statistics = [
            "total" => count($products),
            "active" => 0,
            "inactive" => 0
        ];

        foreach ($products as &$product) {
            foreach (["id", "category_id", "stock", "is_active"] as $field) {
                $product[$field] = (int) $product[$field];
            }

            $product["brand_id"] = $product["brand_id"] !== null
                ? (int) $product["brand_id"]
                : null;

            $product["price"] = (float) $product["price"];

            $product["image_url"] = $product["image"]
                ? url($product["image"])
                : null;

            $statistics[$product["is_active"] ? "active" : "inactive"]++;
        }

        unset($product);

        $categories = $pdo->query("
            SELECT category_id, name, emoji
            FROM categories
            ORDER BY name
        ")->fetchAll();

        $brands = $pdo->query("
            SELECT brand_id, name
            FROM brands
            ORDER BY name
        ")->fetchAll();

        respond(true, "Товари успішно отримано.", 200, [
            "products" => $products,
            "categories" => $categories,
            "brands" => $brands,
            "statistics" => $statistics
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond(false, "Некоректні дані.", 400);
    }

    $id = null;

    if (in_array($method, ["PUT", "DELETE"], true)) {
        $id = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            respond(false, "Некоректний ID товару.", 400);
        }

        $stmt = $pdo->prepare("
            SELECT product_id
            FROM products
            WHERE product_id = ?
        ");

        $stmt->execute([$id]);

        if (!$stmt->fetchColumn()) {
            respond(false, "Товар не знайдено.", 404);
        }
    }

    if ($method === "DELETE") {
        if (($data["permanent"] ?? false) === true) {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT product_id
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                $pdo->rollBack();
                respond(false, "Товар не знайдено.", 404);
            }

            $stmt = $pdo->prepare("
                SELECT order_item_id
                FROM order_items
                WHERE product_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            if ($stmt->fetchColumn()) {
                $pdo->rollBack();

                respond(
                    false,
                    "Товар входить до замовлень. Доступна лише деактивація.",
                    409
                );
            }

            $stmt = $pdo->prepare("
                DELETE FROM products
                WHERE product_id = ?
            ");

            $stmt->execute([$id]);

            $pdo->commit();

            respond(true, "Товар повністю видалено.");
        }

        $stmt = $pdo->prepare("
            UPDATE products
            SET is_active = 0
            WHERE product_id = ?
        ");

        $stmt->execute([$id]);

        respond(true, "Товар деактивовано.");
    }

    $textFields = [];

    foreach (["name", "description", "image", "emoji"] as $field) {
        $textFields[$field] = is_string($data[$field] ?? null)
            ? trim($data[$field])
            : "";
    }

    $name = $textFields["name"];
    $description = $textFields["description"];
    $image = $textFields["image"];
    $emoji = $textFields["emoji"] ?: "🎁";

    $price = filter_var(
        $data["price"] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    $stock = filter_var(
        $data["stock"] ?? null,
        FILTER_VALIDATE_INT
    );

    $categoryId = filter_var(
        $data["category_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $isActive = filter_var(
        $data["is_active"] ?? 1,
        FILTER_VALIDATE_INT
    );

    $brandId = null;

    if (isset($data["brand_id"]) && $data["brand_id"] !== "") {
        $brandId = filter_var(
            $data["brand_id"],
            FILTER_VALIDATE_INT
        );

        if (!$brandId || $brandId < 1) {
            respond(false, "Некоректний бренд.", 400);
        }
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
        respond(false, "Некоректна назва товару.", 400);
    }

    if (mb_strlen($description) > 10000) {
        respond(false, "Опис товару занадто довгий.", 400);
    }

    if (
        $price === false ||
        !is_finite($price) ||
        $price < 0.01 ||
        $price > 999999.99
    ) {
        respond(false, "Введіть коректну ціну.", 400);
    }

    if ($stock === false || $stock < 0 || $stock > 1000000) {
        respond(false, "Введіть коректний залишок.", 400);
    }

    if (!$categoryId || $categoryId < 1) {
        respond(false, "Оберіть категорію.", 400);
    }

    if (!in_array($isActive, [0, 1], true)) {
        respond(false, "Некоректний статус товару.", 400);
    }

    if (mb_strlen($emoji) > 20) {
        respond(false, "Некоректний символ товару.", 400);
    }

    if ($image !== "") {
        if (
            mb_strlen($image) > 255 ||
            !preg_match(
                '~^/images/catalog_images/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
                $image
            )
        ) {
            respond(false, "Некоректний шлях до зображення.", 400);
        }

        if (!is_file(__DIR__ . "/../.." . $image)) {
            respond(false, "Файл зображення не знайдено.", 400);
        }
    }

    $stmt = $pdo->prepare("
        SELECT category_id
        FROM categories
        WHERE category_id = ?
    ");

    $stmt->execute([$categoryId]);

    if (!$stmt->fetchColumn()) {
        respond(false, "Категорію не знайдено.", 400);
    }

    if ($brandId !== null) {
        $stmt = $pdo->prepare("
            SELECT brand_id
            FROM brands
            WHERE brand_id = ?
        ");

        $stmt->execute([$brandId]);

        if (!$stmt->fetchColumn()) {
            respond(false, "Бренд не знайдено.", 400);
        }
    }

    $values = [
        $categoryId,
        $brandId,
        $name,
        $description,
        number_format($price, 2, ".", ""),
        $stock,
        $image !== "" ? $image : null,
        $emoji,
        $isActive
    ];

    if ($method === "POST") {
        $stmt = $pdo->prepare("
            INSERT INTO products (
                category_id,
                brand_id,
                name,
                description,
                price,
                stock,
                image,
                emoji,
                is_active
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute($values);

        respond(true, "Товар успішно додано.", 201, [
            "id" => (int) $pdo->lastInsertId()
        ]);
    }

    $stmt = $pdo->prepare("
        UPDATE products
        SET
            category_id = ?,
            brand_id = ?,
            name = ?,
            description = ?,
            price = ?,
            stock = ?,
            image = ?,
            emoji = ?,
            is_active = ?
        WHERE product_id = ?
    ");

    $values[] = $id;

    $stmt->execute($values);

    respond(true, "Товар успішно оновлено.");

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (
        $method === "DELETE" &&
        $e instanceof PDOException &&
        (int) ($e->errorInfo[1] ?? 0) === 1451
    ) {
        respond(
            false,
            "Товар пов'язаний із замовленнями. Видалення неможливе.",
            409
        );
    }

    error_log($e->getMessage());

    respond(false, "Помилка під час роботи з товарами.", 500);
}