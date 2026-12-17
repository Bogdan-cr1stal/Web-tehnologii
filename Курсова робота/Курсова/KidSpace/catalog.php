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

$sortOptions = [
    "default" => "За замовчуванням",
    "low" => "Спочатку дешевші",
    "high" => "Спочатку дорожчі",
    "name" => "За назвою"
];

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Каталог дитячих іграшок та товарів KidSpace.">

    <title>Каталог — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url("css/catalog.css")) ?>">
    <script src="<?= e(url("js/catalog.js")) ?>?v=<?= filemtime(__DIR__ . "/js/catalog.js") ?>" defer></script>
</head>

<body class="catalog-body" data-base-url="<?= e(BASE_URL) ?>"
      data-user-id="<?= getUserId() ?>">

    <header class="header">
        <div class="container header-content">

            <a href="<?= e(url("index.php")) ?>" class="logo">
                Kid<span>Space</span>
            </a>

            <nav class="navigation"
                 id="navigation"
                 aria-label="Головна навігація">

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

    <main>

        <section class="catalog-search-bar">
            <div class="container catalog-search-inner">

                <div class="search-box">
                    <span class="search-icon" aria-hidden="true">⌕</span>

                    <input type="search"
                           id="searchInput"
                           placeholder="Пошук товарів у каталозі..."
                           aria-label="Пошук товарів у каталозі"
                           autocomplete="off">

                    <button type="button"
                            class="search-clear"
                            id="searchClear"
                            aria-label="Очистити пошук"
                            hidden>
                        ✕
                    </button>
                </div>

                <div class="products-count" id="productsCount">
                    Завантаження...
                </div>

            </div>
        </section>

        <section class="catalog-section">
            <div class="container">

                <div class="catalog-header-row">

                    <div class="catalog-title">
                        <span class="section-label">НАШ АСОРТИМЕНТ</span>
                        <h1>Знайдіть щось особливе</h1>
                        <p>Іграшки, які дарують радість щодня</p>
                    </div>

                    <div class="sort-control"
                         id="sortControl"
                         data-value="default">

                        <button type="button"
                                class="sort-trigger"
                                id="sortTrigger"
                                aria-haspopup="listbox"
                                aria-expanded="false">

                            <span class="sort-label">Сортування:</span>

                            <span class="sort-current" id="sortCurrent">
                                За замовчуванням
                            </span>

                            <span class="sort-chevron" aria-hidden="true">⌄</span>

                        </button>

                        <ul class="sort-menu"
                            id="sortMenu"
                            role="listbox"
                            aria-label="Сортування товарів"
                            hidden>

                            <?php foreach ($sortOptions as $value => $name): ?>

                                <?php $selected = $value === "default"; ?>

                                <li class="sort-option<?= $selected ? " is-selected" : "" ?>"
                                    role="option"
                                    aria-selected="<?= $selected ? "true" : "false" ?>"
                                    tabindex="0"
                                    data-value="<?= e($value) ?>">
                                    <?= e($name) ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>
                </div>

                <div class="catalog-layout">

                    <aside class="catalog-filter" aria-label="Фільтри товарів">

                        <div class="filter-heading">
                            <span aria-hidden="true">☷</span>
                            <h2>Категорії</h2>
                        </div>

                        <div class="filter-options" id="categoryFilters">
                            <label class="filter-option">
                                <input type="radio"
                                       name="category"
                                       value="all"
                                       checked>
                                <span>Усі товари</span>
                            </label>
                        </div>

                        <div class="brand-filter-section">

                            <div class="filter-heading">
                                <span aria-hidden="true">◇</span>
                                <h2>Бренди</h2>
                            </div>

                            <div class="filter-options" id="brandFilters">
                                <label class="filter-option">
                                    <input type="radio"
                                           name="brand"
                                           value="all"
                                           checked>
                                    <span>Усі бренди</span>
                                </label>
                            </div>

                        </div>

                        <div class="filter-info">
                            <span aria-hidden="true">💡</span>
                            <p>Обирайте іграшки, які розвивають уяву та творчість!</p>
                        </div>

                    </aside>

                    <section class="product-area" aria-label="Список товарів">

                        <div class="catalog-loading" id="catalogLoading">
                            <div class="loading-spinner"></div>
                            <h3>Завантаження товарів...</h3>
                            <p>Отримуємо інформацію з бази даних.</p>
                        </div>

                        <div class="catalog-error" id="catalogError" hidden>
                            <h3>Не вдалося завантажити каталог</h3>
                            <p id="catalogErrorMessage"></p>

                            <button type="button" id="retryCatalog">
                                Повторити спробу
                            </button>
                        </div>

                        <div class="product-grid" id="productGrid" hidden></div>

                        <div class="no-products" id="noProducts" hidden>
                            <span aria-hidden="true">🔎</span>
                            <h3>Товарів не знайдено</h3>
                            <p>Спробуйте змінити пошуковий запит або фільтри.</p>

                            <button type="button" id="resetFilters">
                                Скинути фільтри
                            </button>
                        </div>

                    </section>

                </div>
            </div>
        </section>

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