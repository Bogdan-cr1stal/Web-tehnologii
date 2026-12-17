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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Недопустимий метод запиту.", 405);
}

$token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    respond(false, "Оновіть сторінку.", 403);
}

$file = $_FILES["image"] ?? $_FILES["file"] ?? null;

if (!$file || $file["error"] !== UPLOAD_ERR_OK) {
    respond(false, "Не вдалося завантажити файл.", 400);
}

if (!is_uploaded_file($file["tmp_name"])) {
    respond(false, "Некоректний файл.", 400);
}

if ($file["size"] > 5 * 1024 * 1024) {
    respond(false, "Максимальний розмір файлу — 5 МБ.", 400);
}

$formats = [
    "image/jpeg" => "jpg",
    "image/png" => "png",
    "image/webp" => "webp"
];

try {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    if (!isset($formats[$mime])) {
        respond(false, "Дозволені формати: JPG, PNG, WEBP.", 400);
    }

    $info = @getimagesize($file["tmp_name"]);

    if (
        !$info ||
        $info["mime"] !== $mime ||
        $info[0] > 8000 ||
        $info[1] > 8000 ||
        $info[0] * $info[1] > 20000000
    ) {
        respond(false, "Некоректні розміри зображення.", 400);
    }

    $image = match ($mime) {
        "image/jpeg" => @imagecreatefromjpeg($file["tmp_name"]),
        "image/png" => @imagecreatefrompng($file["tmp_name"]),
        "image/webp" => @imagecreatefromwebp($file["tmp_name"]),
        default => false
    };

    if (!$image) {
        respond(false, "Не вдалося обробити зображення.", 400);
    }

    $directory = __DIR__ . "/../../images/catalog_images/";

    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        respond(false, "Не вдалося створити папку.", 500);
    }

    $extension = $formats[$mime];

    $filename = "product_" .
        bin2hex(random_bytes(8)) .
        "." . $extension;

    $destination = $directory . $filename;

    if ($mime !== "image/jpeg") {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    $saved = match ($mime) {
        "image/jpeg" => imagejpeg($image, $destination, 90),
        "image/png" => imagepng($image, $destination, 6),
        "image/webp" => imagewebp($image, $destination, 90),
        default => false
    };

    imagedestroy($image);

    if (!$saved || !is_file($destination) || filesize($destination) === 0) {
        if (is_file($destination)) {
            unlink($destination);
        }

        respond(false, "Не вдалося зберегти фотографію.", 500);
    }

    $path = "/images/catalog_images/" . $filename;

    respond(true, "Фотографію успішно завантажено.", 200, [
        "path" => $path,
        "url" => url($path)
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(false, "Помилка завантаження фотографії.", 500);
}