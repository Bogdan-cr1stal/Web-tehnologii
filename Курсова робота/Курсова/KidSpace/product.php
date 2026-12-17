<?php

require_once __DIR__ . "/includes/auth.php";

requireLogin();

$productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    redirect("catalog.php");
}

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

$benefits = [
    ["🚚", "Швидка доставка", "Відправлення по Україні"],
    ["🛡️", "Якісні товари", "Ретельно підібраний асортимент"],
    ["💳", "Зручна оплата", "Просте оформлення покупки"]
];

$characteristics = [
    "characteristicName" => "Назва товару",
    "characteristicCode" => "Код товару",
    "characteristicCategory" => "Категорія",
    "characteristicBrand" => "Бренд",
    "characteristicPrice" => "Ціна",
    "characteristicStock" => "Кількість на складі",
    "characteristicAvailable" => "Наявність"
];

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Товар — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url("css/catalog.css")) ?>">
    <link rel="stylesheet" href="<?= e(url("css/product.css")) ?>">

    <script src="<?= e(url("js/product.js")) ?>?v=<?= filemtime(__DIR__ . "/js/product.js") ?>" defer></script>
</head>

<body class="catalog-body product-body" data-base-url="<?= e(BASE_URL) ?>" data-product-id="<?= e($productId) ?>" data-user-id="<?= getUserId() ?>">

    <header class="header">
        <div class="container header-content">

            <a href="<?= e(url("index.php")) ?>" class="logo">
                Kid<span>Space</span>
            </a>

            <nav class="navigation" id="navigation">

                <?php foreach ($navigation as $path => $name): ?>
                    <a href="<?= e(url($path)) ?>"
                       class="<?= $path === "catalog.php" ? "active" : "" ?>">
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

    <main class="product-page">
        <div class="container">

            <div class="product-breadcrumb">
                <a href="<?= e(url("index.php")) ?>">Головна</a>
                <span>/</span>
                <a href="<?= e(url("catalog.php")) ?>">Каталог</a>
                <span>/</span>
                <span id="breadcrumbProduct">Товар</span>
            </div>

            <section class="product-loading" id="productLoading">
                <div class="loading-spinner"></div>
                <h2>Завантаження товару...</h2>
                <p>Отримуємо інформацію з бази даних.</p>
            </section>

            <section class="product-error" id="productError" hidden>

                <div class="product-error-icon">🔎</div>
                <h2>Товар недоступний</h2>

                <p id="productErrorMessage">
                    Не вдалося отримати інформацію про товар.
                </p>

                <a href="<?= e(url("catalog.php")) ?>"
                   class="product-back-button">
                    Повернутися до каталогу
                </a>

            </section>

            <div id="productContent" hidden>

                <section class="product-detail-card">

                    <div class="product-detail-picture">

                        <img id="productImage" alt="" hidden>

                        <span id="productEmoji"
                              class="product-detail-emoji"
                              aria-hidden="true"
                              hidden>
                            🎁
                        </span>

                    </div>

                    <div class="product-detail-info">

                        <span class="product-detail-category"
                              id="productCategory"></span>

                        <h1 id="productName"></h1>

                        <div class="product-detail-meta">

                            <span>
                                Код товару:
                                <strong id="productCode"></strong>
                            </span>

                            <span>
                                Бренд:
                                <strong id="productBrand"></strong>
                            </span>

                        </div>

                        <div class="product-detail-stock"
                             id="productStock"
                             role="status"></div>

                        <div class="product-detail-price" id="productPrice">
                            0 грн
                        </div>

                        <div class="product-purchase" id="productPurchase">

                            <div class="product-quantity">

                                <label for="quantityInput">Кількість</label>

                                <div class="product-quantity-controls">

                                    <button type="button"
                                            id="quantityMinus"
                                            aria-label="Зменшити кількість">
                                        −
                                    </button>

                                    <input type="number"
                                           id="quantityInput"
                                           value="1"
                                           min="1"
                                           max="1"
                                           readonly>

                                    <button type="button"
                                            id="quantityPlus"
                                            aria-label="Збільшити кількість">
                                        +
                                    </button>

                                </div>
                            </div>

                            <button type="button"
                                    class="product-buy-button"
                                    id="addToCartButton">
                                🛒 Додати до кошика
                            </button>

                        </div>

                        <p class="product-message"
                           id="productMessage"
                           role="status"
                           aria-live="polite"></p>

                        <div class="product-benefits">

                            <?php foreach ($benefits as [$icon, $title, $description]): ?>

                                <div class="product-benefit">

                                    <span><?= e($icon) ?></span>

                                    <div>
                                        <strong><?= e($title) ?></strong>
                                        <small><?= e($description) ?></small>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </section>

                <section class="product-description-card">
                    <h2>Опис товару</h2>
                    <p id="productDescription"></p>
                </section>

                <section class="product-characteristics-card">

                    <h2>Характеристики товару</h2>

                    <table class="product-characteristics">
                        <tbody>

                            <?php foreach ($characteristics as $id => $name): ?>

                                <tr>
                                    <th scope="row"><?= e($name) ?></th>
                                    <td id="<?= e($id) ?>"></td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </section>

                <div class="product-back">
                    <a href="<?= e(url("catalog.php")) ?>">
                        ← Повернутися до каталогу
                    </a>
                </div>

            </div>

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