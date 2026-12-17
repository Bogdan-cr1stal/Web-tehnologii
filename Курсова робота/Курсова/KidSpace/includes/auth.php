<?php

require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/../config/database.php";

function currentUser(): ?array
{
    global $pdo;

    static $checked = false;
    static $user = null;

    if ($checked) {
        return $user;
    }

    $checked = true;

    if (empty($_SESSION["user_id"])) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            u.user_id,
            u.user_id AS id,
            u.name,
            u.email,
            u.role_id,
            r.name AS role
        FROM users AS u
        INNER JOIN roles AS r
            ON u.role_id = r.role_id
        WHERE u.user_id = ?
    ");

    $stmt->execute([$_SESSION["user_id"]]);

    $user = $stmt->fetch() ?: null;

    if (!$user) {
        $_SESSION = [];
        return null;
    }

    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["role_id"] = $user["role_id"];
    $_SESSION["role"] = $user["role"];

    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(): bool
{
    return getUserRole() === "Admin";
}

function isCustomer(): bool
{
    return getUserRole() === "User";
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect("login.php");
    }
}

function requireAdmin(): void
{
    requireLogin();

    if (!isAdmin()) {
        http_response_code(403);
        exit("Доступ заборонено.");
    }
}

function getUserId(): int
{
    return (int) (currentUser()["user_id"] ?? 0);
}

function getUserName(): string
{
    return currentUser()["name"] ?? "";
}

function getUserEmail(): string
{
    return currentUser()["email"] ?? "";
}

function getUserRole(): string
{
    return currentUser()["role"] ?? "";
}