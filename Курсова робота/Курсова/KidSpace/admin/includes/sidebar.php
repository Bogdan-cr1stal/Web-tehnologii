<?php

require_once __DIR__ . "/../../includes/auth.php";

// Перевірка прав адміністратора
requireAdmin();

// Поточна активна сторінка
$activePage = $activePage ?? "dashboard";

// Пункти навігаційного меню
$menuItems = [
    [
        "key" => "dashboard",
        "title" => "Головна",
        "icon" => "📊",
        "url" => "admin/index.php"
    ],
    [
        "key" => "products",
        "title" => "Товари",
        "icon" => "📦",
        "url" => "admin/products.php"
    ],
    [
        "key" => "categories",
        "title" => "Категорії",
        "icon" => "📁",
        "url" => "admin/categories.php"
    ],
    [
        "key" => "orders",
        "title" => "Замовлення",
        "icon" => "🛍️",
        "url" => "admin/orders.php"
    ],
    [
        "key" => "users",
        "title" => "Користувачі",
        "icon" => "👥",
        "url" => "admin/users.php"
    ]
];

?>

<aside class="admin-sidebar" id="adminSidebar">

    <!-- ЛОГОТИП -->

    <div class="admin-sidebar-header">

        <a href="<?= e(url("admin/index.php")) ?>"
           class="admin-logo">

            Kid<span>Space</span>

        </a>

        <span class="admin-logo-description">

            Панель адміністратора

        </span>

    </div>

    <!-- ОСНОВНА НАВІГАЦІЯ -->

    <div class="admin-sidebar-label">

        УПРАВЛІННЯ

    </div>

    <nav class="admin-navigation">

        <?php foreach ($menuItems as $item): ?>

            <a href="<?= e(url($item["url"])) ?>"
               class="admin-nav-link <?= $activePage === $item["key"] ? "active" : "" ?>"
               <?= $activePage === $item["key"] ? 'aria-current="page"' : "" ?>>

                <span class="admin-nav-icon">

                    <?= e($item["icon"]) ?>

                </span>

                <span class="admin-nav-text">

                    <?= e($item["title"]) ?>

                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <!-- ДОДАТКОВА НАВІГАЦІЯ -->

    <div class="admin-sidebar-label">

        ДОДАТКОВО

    </div>

    <nav class="admin-navigation">

        <!-- ПЕРЕХІД ДО МАГАЗИНУ -->

        <a href="<?= e(url("index.php")) ?>"
           class="admin-nav-link">

            <span class="admin-nav-icon">

                🏪

            </span>

            <span class="admin-nav-text">

                До магазину

            </span>

        </a>

        <!-- ВИХІД З ОБЛІКОВОГО ЗАПИСУ -->

        <form action="<?= e(url("logout.php")) ?>"
              method="post"
              class="admin-logout-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <button type="submit"
                    class="admin-nav-link admin-logout">

                <span class="admin-nav-icon">

                    🚪

                </span>

                <span class="admin-nav-text">

                    Вийти

                </span>

            </button>

        </form>

    </nav>

    <!-- НИЖНЯ ЧАСТИНА БІЧНОГО МЕНЮ -->

    <div class="admin-sidebar-footer">

        <span>KidSpace Admin</span>

        <small>Версія 1.0</small>

        <small>© 2026 KidSpace</small>

    </div>

</aside>

<!-- ЗАТЕМНЕННЯ ДЛЯ МОБІЛЬНОГО МЕНЮ -->

<div class="admin-sidebar-overlay"
     id="adminSidebarOverlay"
     hidden>
</div>