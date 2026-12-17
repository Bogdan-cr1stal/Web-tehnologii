<?php

require_once __DIR__ . "/../includes/auth.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond(
    bool $success,
    string $message,
    int $status = 200,
    ?array $order = null
): void {
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "order" => $order
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Недопустимий метод запиту.", 405);
}

if (!isLoggedIn()) {
    respond(false, "Необхідно авторизуватися.", 401);
}

$token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    respond(false, "Оновіть сторінку.", 403);
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    respond(false, "Некоректні дані.", 400);
}

$fields = [
    "fullName" => 150,
    "phone" => 20,
    "email" => 255,
    "city" => 100,
    "deliveryService" => 50,
    "branch" => 255
];

foreach ($fields as $field => $maxLength) {
    if (
        !isset($data[$field]) ||
        !is_string($data[$field])
    ) {
        respond(false, "Заповніть усі обов’язкові поля.", 400);
    }

    $data[$field] = trim($data[$field]);

    if (
        $data[$field] === "" ||
        mb_strlen($data[$field]) > $maxLength
    ) {
        respond(false, "Некоректні дані форми.", 400);
    }
}

$fullName = $data["fullName"];
$phone = $data["phone"];
$email = $data["email"];
$city = $data["city"];
$deliveryService = $data["deliveryService"];
$branch = $data["branch"];

$comment = is_string($data["comment"] ?? null)
    ? trim($data["comment"])
    : "";

if (mb_strlen($fullName) < 3 || mb_strlen($comment) > 1000) {
    respond(false, "Некоректна довжина введених даних.", 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, "Некоректна електронна пошта.", 400);
}

$phoneDigits = preg_replace("/\D/", "", $phone);

if (!preg_match("/^(380\d{9}|0\d{9})$/", $phoneDigits)) {
    respond(false, "Некоректний номер телефону.", 400);
}

if (!in_array($deliveryService, [
    "Нова Пошта",
    "Укрпошта",
    "Meest ПОШТА"
], true)) {
    respond(false, "Оберіть службу доставки.", 400);
}

$items = $data["items"] ?? [];

if (!is_array($items) || !$items) {
    respond(false, "Ваш кошик порожній.", 400);
}

if (count($items) > 200) {
    respond(false, "Занадто багато позицій у замовленні.", 400);
}

$cart = [];

foreach ($items as $item) {
    if (!is_array($item)) {
        respond(false, "Некоректний товар.", 400);
    }

    $id = filter_var(
        $item["id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $item["quantity"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1 || !$quantity || $quantity < 1 || $quantity > 10000) {
        respond(false, "Некоректна кількість товару.", 400);
    }

    $cart[$id] = ($cart[$id] ?? 0) + $quantity;

    if ($cart[$id] > 10000) {
        respond(false, "Перевищено допустиму кількість товару.", 400);
    }
}

ksort($cart);

try {
    $pdo->beginTransaction();

    $products = [];
    $totalCents = 0;

    $productStmt = $pdo->prepare("
        SELECT name, price, stock
        FROM products
        WHERE product_id = ?
            AND is_active = 1
        FOR UPDATE
    ");

    foreach ($cart as $id => $quantity) {
        $productStmt->execute([$id]);
        $product = $productStmt->fetch();

        if (!$product || $product["stock"] < $quantity) {
            $pdo->rollBack();

            respond(
                false,
                $product
                    ? "Недостатньо товару: " . $product["name"]
                    : "Один із товарів більше недоступний.",
                409
            );
        }

        $totalCents += (int) round($product["price"] * 100) * $quantity;

        $products[$id] = [
            "quantity" => $quantity,
            "price" => $product["price"]
        ];
    }

    if ($totalCents > 999999999999) {
        $pdo->rollBack();

        respond(false, "Перевищено допустиму суму замовлення.", 400);
    }

    $total = number_format($totalCents / 100, 2, ".", "");

    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id,
            full_name,
            phone,
            email,
            city,
            delivery_service,
            branch,
            comment,
            total,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Нове')
    ");

    $stmt->execute([
        getUserId(),
        $fullName,
        $phone,
        $email,
        $city,
        $deliveryService,
        $branch,
        $comment,
        $total
    ]);

    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            quantity,
            price
        )
        VALUES (?, ?, ?, ?)
    ");

    $stockStmt = $pdo->prepare("
        UPDATE products
        SET stock = stock - ?
        WHERE product_id = ?
            AND stock >= ?
    ");

    foreach ($products as $id => $product) {
        $quantity = $product["quantity"];

        $itemStmt->execute([
            $orderId,
            $id,
            $quantity,
            $product["price"]
        ]);

        $stockStmt->execute([
            $quantity,
            $id,
            $quantity
        ]);

        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException("Помилка оновлення залишку.");
        }
    }

    $pdo->commit();

    respond(true, "Замовлення успішно оформлено!", 201, [
        "id" => $orderId,
        "number" => sprintf("KS-%06d", $orderId),
        "fullName" => $fullName,
        "phone" => $phone,
        "email" => $email,
        "city" => $city,
        "deliveryService" => $deliveryService,
        "branch" => $branch,
        "total" => (float) $total,
        "quantity" => array_sum($cart),
        "status" => "Нове",
        "freeShipping" => $totalCents >= 150000
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    respond(false, "Не вдалося оформити замовлення.", 500);
}