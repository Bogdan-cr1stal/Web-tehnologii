<?php

require_once __DIR__ . "/../../includes/auth.php";

// Перевірка прав адміністратора
requireAdmin();

// Створення CSRF-токена
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Назва поточної сторінки
$pageTitle = $pageTitle ?? "Адміністративна панель";
$activePage = $activePage ?? "dashboard";

?>

<!DOCTYPE html>
<html lang="uk">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="<?= e($_SESSION["csrf_token"]) ?>">

    <title><?= e($pageTitle) ?> — KidSpace Admin</title>

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(url("css/admin.css")) ?>?v=<?= filemtime(__DIR__ . "/../../css/admin.css") ?>">

</head>

<body class="admin-body"
      data-base-url="<?= e(BASE_URL) ?>">

    <div class="admin-layout">

        <?php require __DIR__ . "/sidebar.php"; ?>

        <div class="admin-main">

            <header class="admin-header">

                <div class="admin-header-left">

                    <button type="button"
                            class="admin-menu-toggle"
                            id="adminMenuToggle"
                            aria-label="Відкрити меню"
                            aria-controls="adminSidebar"
                            aria-expanded="false">

                        ☰

                    </button>

                    <div>

                        <h1><?= e($pageTitle) ?></h1>

                        <p>Панель управління магазином KidSpace</p>

                    </div>

                </div>

                <div class="admin-profile">

                    <div class="admin-avatar">

                        <?= e(mb_strtoupper(
                            mb_substr(getUserName(), 0, 1)
                        )) ?>

                    </div>

                    <div class="admin-profile-info">

                        <strong>
                            <?= e(getUserName()) ?>
                        </strong>

                        <small>Адміністратор</small>

                    </div>

                </div>

            </header>

            <main class="admin-content">