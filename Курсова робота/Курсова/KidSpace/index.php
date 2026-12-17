<?php

require_once __DIR__ . "/includes/auth.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$categories = $pdo->query("
    SELECT category_id, name, emoji
    FROM categories
    ORDER BY category_id
")->fetchAll();

$brands = $pdo->query("
    SELECT name, image
    FROM brands
    ORDER BY brand_id
")->fetchAll();

$categoryColors = [
    1 => "icon-blue",
    2 => "icon-purple",
    3 => "icon-yellow",
    4 => "icon-pink",
    5 => "icon-green",
    6 => "icon-blue",
    7 => "icon-pink",
    8 => "icon-green",
    9 => "icon-yellow",
    10 => "icon-purple",
    11 => "icon-blue",
    12 => "icon-orange"
];

$extraColors = [
    "icon-blue",
    "icon-purple",
    "icon-yellow",
    "icon-pink",
    "icon-green",
    "icon-orange"
];

$navigation = [
    "index.php" => "Головна",
    "catalog.php" => "Каталог",
    "#categories" => "Категорії",
    "#brands" => "Бренди",
    "#about" => "Про нас",
    "#contacts" => "Контакти"
];

$benefits = [
    [
        "🚚",
        "Швидка доставка",
        "Оперативна доставка замовлень по Україні."
    ],
    [
        "🛡️",
        "Якісні товари",
        "Ретельно підібраний асортимент для дітей."
    ],
    [
        "💳",
        "Зручна оплата",
        "Зрозумілий процес оформлення замовлення."
    ],
    [
        "💬",
        "Підтримка клієнтів",
        "Допомога з вибором та оформленням покупки."
    ]
];

$artCards = [
    "one" => "🧸",
    "two" => "🚀",
    "three" => "🎨",
    "four" => "🧩"
];

$footerLinks = [
    "Кошик" => "cart.php",
    "Особистий кабінет" => "login.php",
    "Реєстрація" => "register.php"
];

$loggedIn = isLoggedIn();

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="KidSpace — магазин іграшок, конструкторів та творчих наборів для дітей.">

    <title>KidSpace — магазин дитячих товарів</title>

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(url("css/style.css")) ?>">
</head>

<body class="home-page" data-user-id="<?= getUserId() ?>">
    
    <header class="home-header">
        <div class="home-container home-header-inner">

            <a href="<?= e(url("index.php")) ?>"
               class="home-logo">
                Kid<span>Space</span>
            </a>

            <nav class="home-navigation"
                 id="navigation"
                 aria-label="Головна навігація">

                <?php foreach ($navigation as $path => $name): ?>

                    <?php $href = $path[0] === "#" ? $path : url($path); ?>

                    <a href="<?= e($href) ?>"
                       class="<?= $path === "index.php" ? "active" : "" ?>">
                        <?= e($name) ?>
                    </a>

                <?php endforeach; ?>

            </nav>

            <div class="home-header-actions">

                <?php if ($loggedIn): ?>

                    <span class="home-user-name">
                        <?= e(getUserName()) ?>
                    </span>

                    <?php if (isAdmin()): ?>

                        <a href="<?= e(url("admin/index.php")) ?>"
                           class="home-admin-link">
                            Адмін-панель
                        </a>

                    <?php endif; ?>

                    <form action="<?= e(url("logout.php")) ?>"
                          method="post"
                          class="home-logout-form">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($_SESSION["csrf_token"]) ?>">

                        <button type="submit"
                                class="home-logout">
                            Вийти
                        </button>

                    </form>

                <?php else: ?>

                    <a href="<?= e(url("login.php")) ?>"
                       class="home-login">
                        Увійти
                    </a>

                <?php endif; ?>

                <a href="<?= e(url($loggedIn ? "cart.php" : "login.php")) ?>"
                   class="home-cart">

                    Кошик <span id="cartCount">0</span>

                </a>

            </div>

            <button class="home-menu-toggle"
                    id="menuToggle"
                    type="button"
                    aria-label="Відкрити меню"
                    aria-expanded="false"
                    aria-controls="navigation">
                ☰
            </button>

        </div>
    </header>

    <main>

        <section class="home-hero">
            <div class="home-container home-hero-inner">

                <div class="home-hero-content">

                    <span class="home-eyebrow">
                        <span class="home-eyebrow-dot"></span>
                        МАГАЗИН ДИТЯЧИХ ТОВАРІВ
                    </span>

                    <h1>
                        Світ дитинства
                        <span>починається тут!</span>
                    </h1>

                    <p>
                        Іграшки, які надихають, розвивають уяву
                        та дарують незабутні емоції. Знаходьте
                        найкраще для маленьких відкривачів світу.
                    </p>

                    <div class="home-hero-buttons">

                        <a href="<?= e(url("catalog.php")) ?>"
                           class="home-button home-button-primary">
                            Переглянути каталог <span>→</span>
                        </a>

                        <a href="#categories"
                           class="home-button home-button-light">
                            Наші категорії
                        </a>

                    </div>

                    <div class="home-hero-note">
                        <span class="home-note-icon">✦</span>
                        Радість у кожній покупці
                    </div>

                </div>

                <div class="home-hero-art" aria-hidden="true">

                    <div class="home-art-circle"></div>
                    <div class="home-art-circle-small"></div>

                    <?php foreach ($artCards as $position => $emoji): ?>

                        <div class="home-art-card home-art-card-<?= e($position) ?>">
                            <span><?= e($emoji) ?></span>
                        </div>

                    <?php endforeach; ?>

                    <div class="home-art-center">
                        <span>HAPPY</span>
                        <strong>CHILDHOOD</strong>
                        <small>Місце для маленьких мрій</small>
                    </div>

                    <span class="home-art-star home-star-one">✦</span>
                    <span class="home-art-star home-star-two">✧</span>
                    <span class="home-art-star home-star-three">✦</span>

                </div>

            </div>
        </section>

        <section class="home-categories" id="categories">
            <div class="home-container">

                <div class="home-section-heading">

                    <span class="home-section-label">
                        НАШ АСОРТИМЕНТ
                    </span>

                    <h2>Популярні категорії</h2>

                    <p>
                        Оберіть категорію, щоб одразу перейти
                        до підбірки товарів.
                    </p>

                </div>

                <div class="home-category-grid">

                    <?php foreach ($categories as $category): ?>

                        <?php
                        $id = (int) $category["category_id"];

                        $color = $categoryColors[$id]
                            ?? $extraColors[($id - 1) % count($extraColors)];

                        $href = url("catalog.php")
                            . "?category="
                            . rawurlencode($category["name"]);
                        ?>

                        <a href="<?= e($href) ?>"
                           class="home-category-card">

                            <div class="home-category-icon <?= e($color) ?>">
                                <?= e($category["emoji"] ?: "📁") ?>
                            </div>

                            <h3><?= e($category["name"]) ?></h3>

                            <span>
                                Переглянути товари <b>→</b>
                            </span>

                        </a>

                    <?php endforeach; ?>

                    <?php if (!$categories): ?>

                        <p>Категорії товарів поки відсутні.</p>

                    <?php endif; ?>

                </div>

                <div class="home-center-button">

                    <a href="<?= e(url("catalog.php")) ?>"
                       class="home-outline-button">
                        Перейти до всіх товарів <span>→</span>
                    </a>

                </div>

            </div>
        </section>

        <section class="home-brands" id="brands">
            <div class="home-container">

                <div class="home-section-heading">

                    <span class="home-section-label">
                        ЯКІСТЬ ТА ДОВІРА
                    </span>

                    <h2>Популярні бренди</h2>

                    <p>
                        Відомі виробники, які створюють цікаві
                        та якісні іграшки для дітей.
                    </p>

                </div>

                <div class="home-brand-grid">

                    <?php foreach ($brands as $brand): ?>

                        <div class="home-brand-card">

                            <div class="home-brand-logo-slot">

                                <?php if ($brand["image"]): ?>

                                    <img src="<?= e(url($brand["image"])) ?>"
                                         alt="<?= e($brand["name"]) ?>">

                                <?php else: ?>

                                    <span><?= e($brand["name"]) ?></span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>
        </section>

        <section class="home-benefits">
            <div class="home-container">

                <div class="home-section-heading">

                    <span class="home-section-label">
                        ЧОМУ KIDSPACE
                    </span>

                    <h2>Покупки з комфортом</h2>

                    <p>
                        Подбали про важливі деталі, щоб вибір
                        і придбання товарів були простими.
                    </p>

                </div>

                <div class="home-benefit-grid">

                    <?php foreach ($benefits as [$icon, $title, $description]): ?>

                        <div class="home-benefit-card">

                            <div class="home-benefit-icon">
                                <?= e($icon) ?>
                            </div>

                            <div>
                                <h3><?= e($title) ?></h3>
                                <p><?= e($description) ?></p>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>
        </section>

        <section class="home-about" id="about">
            <div class="home-container home-about-inner">

                <div class="home-about-art" aria-hidden="true">

                    <div class="home-about-circle">
                        <span>🌈</span>
                    </div>

                    <div class="home-about-tag">
                        KidSpace
                    </div>

                </div>

                <div class="home-about-content">

                    <span class="home-section-label">
                        ТРОХИ ПРО НАС
                    </span>

                    <h2>Простір для щасливого дитинства</h2>

                    <p>
                        KidSpace — це інтернет-магазин дитячих
                        товарів, де кожна іграшка допомагає
                        відкривати нові можливості, розвивати
                        творчість та дарувати радість.
                    </p>

                    <p>
                        Ми зібрали різноманітні товари
                        для цікавого дозвілля, навчання
                        та розвитку дітей.
                    </p>

                    <a href="<?= e(url("catalog.php")) ?>"
                       class="home-button home-button-primary">
                        Знайти свою іграшку <span>→</span>
                    </a>

                </div>

            </div>
        </section>

    </main>

    <footer class="home-footer" id="contacts">
        <div class="home-container">

            <div class="home-footer-grid">

                <div class="home-footer-about">

                    <a href="<?= e(url("index.php")) ?>"
                       class="home-logo home-footer-logo">
                        Kid<span>Space</span>
                    </a>

                    <p>
                        Простір, де народжуються дитячі мрії.
                        Іграшки, творчість та радість
                        для кожної дитини.
                    </p>

                </div>

                <div class="home-footer-column">

                    <h3>Навігація</h3>

                    <?php foreach ($navigation as $path => $name): ?>

                        <?php
                        if ($path === "#contacts") {
                            continue;
                        }

                        $href = $path[0] === "#" ? $path : url($path);
                        ?>

                        <a href="<?= e($href) ?>">
                            <?= e($name) ?>
                        </a>

                    <?php endforeach; ?>

                </div>

                <div class="home-footer-column">

                    <h3>Покупцям</h3>

                    <?php foreach ($footerLinks as $name => $path): ?>

                        <a href="<?= e(url($path)) ?>">
                            <?= e($name) ?>
                        </a>

                    <?php endforeach; ?>

                </div>

                <div class="home-footer-column">

                    <h3>Контакти</h3>

                    <a href="tel:+380000000000">
                        +380 00 000 00 00
                    </a>

                    <a href="mailto:kidspace@gmail.com">
                        kidspace@gmail.com
                    </a>

                    <span>Україна</span>

                </div>

            </div>

            <div class="home-footer-bottom">

                <span>
                    © <?= date("Y") ?> KidSpace. Усі права захищені.
                </span>

                <span>
                    Створено з турботою про дитинство ♡
                </span>

            </div>

        </div>
    </footer>

    <script src="<?= e(url("js/script.js")) ?>" defer></script>

</body>

</html>