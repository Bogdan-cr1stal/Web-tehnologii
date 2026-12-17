<?php

require_once __DIR__ . "/../config/config.php";

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function url(string $path = ""): string
{
    return BASE_URL . "/" . ltrim($path, "/");
}

function redirect(string $path): void
{
    header("Location: " . url($path));
    exit;
}