<?php

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond(
    bool $success,
    string $message,
    int $status = 200,
    ?string $redirect = null
): void {
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "redirect" => $redirect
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

if (
    !isset($data["email"], $data["password"]) ||
    !is_string($data["email"]) ||
    !is_string($data["password"])
) {
    respond(false, "Некоректні дані.", 400);
}

$email = trim($data["email"]);
$password = $data["password"];

if ($email === "" || $password === "") {
    respond(false, "Заповніть усі поля.", 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    respond(false, "Некоректна електронна пошта.", 400);
}

if (strlen($password) > 72 || strpos($password, "\0") !== false) {
    respond(false, "Неправильна електронна пошта або пароль.", 401);
}

try {
    $stmt = $pdo->prepare("
        SELECT
            u.user_id,
            u.name,
            u.email,
            u.password_hash,
            u.role_id,
            r.name AS role
        FROM users AS u
        INNER JOIN roles AS r
            ON u.role_id = r.role_id
        WHERE u.email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user["password_hash"])) {
        respond(false, "Неправильна електронна пошта або пароль.", 401);
    }

    if (!in_array($user["role"], ["User", "Admin"], true)) {
        respond(false, "Доступ заборонено.", 403);
    }

    $csrfToken = bin2hex(random_bytes(32));

    if (!session_regenerate_id(true)) {
        respond(false, "Не вдалося створити сесію.", 500);
    }

    $_SESSION = [
        "user_id" => (int) $user["user_id"],
        "user_name" => $user["name"],
        "user_email" => $user["email"],
        "role_id" => (int) $user["role_id"],
        "role" => $user["role"],
        "csrf_token" => $csrfToken,
        "login_time" => time()
    ];

    $redirect = $user["role"] === "Admin"
        ? "/admin/index.php"
        : "/catalog.php";

    respond(
        true,
        "Авторизація пройшла успішно!",
        200,
        BASE_URL . $redirect
    );

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(false, "Внутрішня помилка сервера.", 500);
}