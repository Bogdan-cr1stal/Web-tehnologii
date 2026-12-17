<?php

require_once __DIR__ . "/includes/auth.php";

requireLogin();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$navigation = [
    "index.php" => "Головна",
    "catalog.php" => "Каталог",
    "index.php#categories" => "Категорії",
    "index.php#brands" => "Бренди",
    "index.php#about" => "Про нас"
];

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Кошик — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url("css/catalog.css")) ?>">

    <link rel="stylesheet"
          href="<?= e(url("css/cart.css")) ?>?v=<?= filemtime(__DIR__ . "/css/cart.css") ?>">

    <script src="<?= e(url("js/cart.js")) ?>?v=<?= filemtime(__DIR__ . "/js/cart.js") ?>"
            defer></script>
</head>

<body class="cart-body catalog-body" data-base-url="<?= e(BASE_URL) ?>" data-user-id="<?= getUserId() ?>">

    <header class="header">
        <div class="container header-content">

            <a href="<?= e(url("index.php")) ?>" class="logo">
                Kid<span>Space</span>
            </a>

            <nav class="navigation" id="navigation">

                <?php foreach ($navigation as $path => $name): ?>
                    <a href="<?= e(url($path)) ?>">
                        <?= e($name) ?>
                    </a>
                <?php endforeach; ?>

            </nav>

            <div class="header-actions">

                <span class="catalog-user-name">
                    <?= e(getUserName()) ?>
                </span>

                <?php if (isAdmin()): ?>
                    <a href="<?= e(url("admin/index.php")) ?>"
                       class="catalog-admin-link">
                        Адмін-панель
                    </a>
                <?php endif; ?>

                <form action="<?= e(url("logout.php")) ?>"
                      method="post"
                      class="catalog-logout-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">

                    <button type="submit" class="catalog-logout">
                        Вийти
                    </button>

                </form>

                <a href="<?= e(url("cart.php")) ?>" class="cart-button">
                    <span class="cart-icon">🛒</span>
                    Кошик
                    <span class="cart-count" id="cartCount">0</span>
                </a>

                <button class="menu-toggle"
                        id="menuToggle"
                        type="button"
                        aria-label="Відкрити меню"
                        aria-expanded="false"
                        aria-controls="navigation">
                    ☰
                </button>

            </div>

        </div>
    </header>

    <main class="container cart-page">

        <div class="cart-heading">

            <span class="cart-breadcrumb">
                <a href="<?= e(url("index.php")) ?>">Головна</a>
                /
                <a href="<?= e(url("catalog.php")) ?>">Каталог</a>
                / Кошик
            </span>

            <h1>Ваш кошик</h1>

            <p>
                Перевірте обрані товари перед оформленням замовлення.
            </p>

        </div>

        <div class="cart-loading" id="cartLoading">

            <div class="loading-spinner"></div>

            <h3>Завантаження кошика...</h3>

            <p>Перевіряємо інформацію про товари.</p>

        </div>

        <div class="cart-error" id="cartError" hidden>

            <h3>Не вдалося завантажити кошик</h3>

            <p id="cartErrorMessage"></p>

            <button type="button"
                    id="retryCart"
                    class="checkout-button">
                Повторити спробу
            </button>

        </div>

        <div class="cart-content-wrapper" id="cartWrapper" hidden>
            <div id="cartContent"></div>
        </div>

        <p class="cart-message"
           id="cartMessage"
           role="status"
           aria-live="polite"></p>

        <div class="cart-back">
            <a href="<?= e(url("catalog.php")) ?>">
                ← Продовжити покупки
            </a>
        </div>

    </main>

    <footer class="footer">
        <div class="container">

            <div class="footer-content">

                <a href="<?= e(url("index.php")) ?>" class="footer-logo">
                    Kid<span>Space</span>
                </a>

                <p>Магазин дитячих товарів та гарного настрою.</p>

            </div>

            <div class="footer-bottom">
                © <?= date("Y") ?> KidSpace. Усі права захищені.
            </div>

        </div>
    </footer>

</body>

</html>