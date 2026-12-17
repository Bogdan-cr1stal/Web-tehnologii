<?php

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond(
    bool $success,
    string $message,
    int $status = 200
): void {
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Недопустимий метод запиту.", 405);
}

$token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    respond(false, "Оновіть сторінку та повторіть спробу.", 403);
}

$data = json_decode(file_get_contents("php://input"), true);

foreach (["name", "email", "password", "confirmPassword"] as $field) {
    if (!isset($data[$field]) || !is_string($data[$field])) {
        respond(false, "Некоректні дані форми.", 400);
    }
}

$name = trim($data["name"]);
$email = trim($data["email"]);
$password = $data["password"];
$confirmPassword = $data["confirmPassword"];

if (
    $name === "" ||
    $email === "" ||
    $password === "" ||
    $confirmPassword === ""
) {
    respond(false, "Заповніть усі поля.", 400);
}

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    respond(false, "Ім’я повинно містити від 2 до 100 символів.", 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    respond(false, "Некоректна електронна пошта.", 400);
}

if (
    mb_strlen($password) < 8 ||
    strlen($password) > 72 ||
    strpos($password, "\0") !== false
) {
    respond(false, "Некоректна довжина або формат пароля.", 400);
}

if ($password !== $confirmPassword) {
    respond(false, "Паролі не збігаються.", 400);
}

try {
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("
        INSERT INTO users (
            role_id,
            name,
            email,
            password_hash
        )
        VALUES (1, ?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $email,
        $passwordHash
    ]);

    respond(true, "Реєстрація пройшла успішно!", 201);

} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) == 1062) {
        respond(false, "Користувач із такою поштою вже існує.", 409);
    }

    error_log($e->getMessage());

    respond(false, "Помилка під час реєстрації.", 500);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(false, "Внутрішня помилка сервера.", 500);
}