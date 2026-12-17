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

$deliveryServices = [
    "Нова Пошта" => "📦",
    "Укрпошта" => "✉️",
    "Meest ПОШТА" => "🚚"
];

$summary = [
    ["Кількість товарів", "checkoutQuantity", "0 шт."],
    ["Вартість товарів", "checkoutSubtotal", "0 грн"],
    ["Доставка", "checkoutShipping", "За тарифами перевізника"]
];

$orderDetails = [
    "successOrderNumber" => "Номер замовлення:",
    "successCustomer" => "Отримувач:",
    "successCity" => "Населений пункт:",
    "successDelivery" => "Служба доставки:",
    "successBranch" => "Відділення:",
    "successTotal" => "Вартість товарів:",
    "successStatus" => "Статус:"
];

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($_SESSION["csrf_token"]) ?>">

    <title>Оформлення замовлення — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(url("css/catalog.css")) ?>">

    <link rel="stylesheet"
          href="<?= e(url("css/checkout.css")) ?>?v=<?= filemtime(__DIR__ . "/css/checkout.css") ?>">

    <script src="<?= e(url("js/checkout.js")) ?>?v=<?= filemtime(__DIR__ . "/js/checkout.js") ?>"
            defer></script>
</head>

<body class="catalog-body checkout-body"
      data-base-url="<?= e(BASE_URL) ?>"
      data-user-id="<?= getUserId() ?>">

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

    <main class="container checkout-page">

        <div class="checkout-breadcrumb">
            <a href="<?= e(url("index.php")) ?>">Головна</a>
            <span>/</span>
            <a href="<?= e(url("cart.php")) ?>">Кошик</a>
            <span>/</span>
            <span>Оформлення замовлення</span>
        </div>

        <div class="checkout-heading">
            <h1>Оформлення замовлення</h1>

            <p>
                Заповніть контактні дані та оберіть
                зручний спосіб доставки.
            </p>
        </div>

        <section class="checkout-loading" id="checkoutLoading">
            <div class="loading-spinner"></div>
            <h3>Завантаження замовлення...</h3>
            <p>Перевіряємо інформацію про товари.</p>
        </section>

        <section class="checkout-error" id="checkoutError" hidden>

            <h2>Не вдалося завантажити замовлення</h2>
            <p id="checkoutErrorMessage"></p>

            <a href="<?= e(url("cart.php")) ?>"
               class="checkout-back-button">
                Повернутися до кошика
            </a>

        </section>

        <section class="checkout-empty" id="checkoutEmpty" hidden>

            <div class="checkout-empty-icon">🛒</div>

            <h2>Ваш кошик порожній</h2>
            <p>Додайте товари перед оформленням замовлення.</p>

            <a href="<?= e(url("catalog.php")) ?>"
               class="checkout-back-button">
                Перейти до каталогу
            </a>

        </section>

        <form id="checkoutForm"
              method="post"
              autocomplete="on"
              hidden>

            <div class="checkout-layout">

                <div class="checkout-main">

                    <section class="checkout-card">

                        <div class="checkout-section-title">
                            <span class="checkout-step">1</span>
                            <h2>Контактні дані</h2>
                        </div>

                        <div class="checkout-fields">

                            <div class="form-group full-width">

                                <label for="fullName">
                                    Прізвище, ім'я та по батькові *
                                </label>

                                <input type="text"
                                       id="fullName"
                                       name="fullName"
                                       value="<?= e(getUserName()) ?>"
                                       placeholder="Введіть ПІБ"
                                       autocomplete="name"
                                       minlength="3"
                                       maxlength="150"
                                       required>

                            </div>

                            <div class="form-group">

                                <label for="phone">
                                    Номер телефону *
                                </label>

                                <input type="tel"
                                       id="phone"
                                       name="phone"
                                       placeholder="+380 XX XXX XX XX"
                                       autocomplete="tel"
                                       maxlength="20"
                                       required>

                            </div>

                            <div class="form-group">

                                <label for="email">
                                    Електронна пошта *
                                </label>

                                <input type="email"
                                       id="email"
                                       name="email"
                                       value="<?= e(getUserEmail()) ?>"
                                       placeholder="example@email.com"
                                       autocomplete="email"
                                       maxlength="255"
                                       required>

                            </div>

                        </div>

                    </section>

                    <section class="checkout-card">

                        <div class="checkout-section-title">
                            <span class="checkout-step">2</span>
                            <h2>Доставка</h2>
                        </div>

                        <div class="checkout-fields">

                            <div class="form-group full-width">

                                <label for="city">
                                    Населений пункт *
                                </label>

                                <input type="text"
                                       id="city"
                                       name="city"
                                       placeholder="Введіть назву міста"
                                       autocomplete="address-level2"
                                       maxlength="100"
                                       required>

                            </div>

                            <div class="form-group full-width">

                                <label>Служба доставки *</label>

                                <div class="delivery-options">

                                    <?php foreach ($deliveryServices as $name => $icon): ?>

                                        <label class="delivery-option">

                                            <input type="radio"
                                                   name="deliveryService"
                                                   value="<?= e($name) ?>"
                                                   <?= $name === "Нова Пошта" ? "checked" : "" ?>
                                                   required>

                                            <span class="delivery-icon">
                                                <?= e($icon) ?>
                                            </span>

                                            <span class="delivery-info">

                                                <strong><?= e($name) ?></strong>

                                                <small>
                                                    Доставка у відділення
                                                </small>

                                            </span>

                                        </label>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                            <div class="form-group full-width">

                                <label for="branch">
                                    Номер або адреса відділення *
                                </label>

                                <input type="text"
                                       id="branch"
                                       name="branch"
                                       placeholder="Наприклад, відділення № 5"
                                       maxlength="255"
                                       required>

                            </div>

                        </div>

                    </section>

                    <section class="checkout-card">

                        <div class="checkout-section-title">
                            <span class="checkout-step">3</span>
                            <h2>Додаткова інформація</h2>
                        </div>

                        <div class="form-group">

                            <label for="comment">
                                Коментар до замовлення
                            </label>

                            <textarea id="comment"
                                      name="comment"
                                      rows="4"
                                      maxlength="1000"
                                      placeholder="За необхідності залиште коментар"></textarea>

                        </div>

                    </section>

                </div>

                <aside class="checkout-summary">

                    <section class="checkout-card">

                        <h2>Ваше замовлення</h2>

                        <div class="checkout-products"
                             id="checkoutProducts"></div>

                        <div class="checkout-summary-details">

                            <?php foreach ($summary as [$label, $id, $value]): ?>

                                <div class="checkout-summary-row">

                                    <span><?= e($label) ?></span>

                                    <strong id="<?= e($id) ?>">
                                        <?= e($value) ?>
                                    </strong>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="checkout-shipping-info"
                             id="shippingMessage">
                            Безкоштовна доставка від 1500 грн
                        </div>

                        <div class="checkout-total">
                            <span>Разом до сплати:</span>
                            <strong id="checkoutTotal">0 грн</strong>
                        </div>

                        <p class="checkout-form-message"
                           id="checkoutFormMessage"
                           role="status"
                           aria-live="polite"></p>

                        <button type="submit"
                                class="checkout-submit"
                                id="checkoutSubmit">
                            Підтвердити замовлення
                        </button>

                        <p class="checkout-secure">
                            🔒 Ваші дані захищені
                        </p>

                    </section>

                </aside>

            </div>

        </form>

        <section class="checkout-success" id="checkoutSuccess" hidden>

            <div class="success-icon">✓</div>

            <h1>Дякуємо за замовлення!</h1>

            <p>
                Ваше замовлення успішно оформлено
                та передано на опрацювання.
            </p>

            <div class="success-order-details">

                <?php foreach ($orderDetails as $id => $label): ?>

                    <div>
                        <span><?= e($label) ?></span>
                        <strong id="<?= e($id) ?>"></strong>
                    </div>

                <?php endforeach; ?>

            </div>

            <a href="<?= e(url("catalog.php")) ?>"
               class="checkout-back-button">
                Продовжити покупки
            </a>

        </section>

        <div class="checkout-back" id="checkoutBack">

            <a href="<?= e(url("cart.php")) ?>">
                ← Повернутися до кошика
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