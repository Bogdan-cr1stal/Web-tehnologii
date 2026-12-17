<?php

$pageTitle = "Огляд магазину";
$activePage = "dashboard";
$pageScript = "dashboard.js";

require_once __DIR__ . "/includes/header.php";

$cards = [
    ["📦", "blue", "Товари", "statProducts", "admin/products.php"],
    ["📁", "purple", "Категорії", "statCategories", "admin/categories.php"],
    ["👥", "green", "Користувачі", "statUsers", "admin/users.php"],
    ["🛍️", "blue", "Замовлення", "statOrders", "admin/orders.php"],
    ["📋", "orange", "Нові замовлення", "statNewOrders", "admin/orders.php"],
    ["💰", "green", "Вартість замовлень", "statTotalAmount", null]
];

?>

<section class="admin-welcome">
    <div>
        <h2>Вітаємо, <?= e(getUserName()) ?>!</h2>
        <p>Керуйте інтернет-магазином KidSpace в одному місці.</p>
    </div>

    <div class="admin-welcome-icon">📊</div>
</section>

<section class="admin-loading" id="dashboardLoading">
    <div class="admin-spinner"></div>
    <h3>Завантаження статистики...</h3>
</section>

<div class="admin-message error" id="dashboardError" hidden>
    <p id="dashboardErrorMessage"></p>

    <button type="button" class="admin-button small" id="retryDashboard">
        Повторити спробу
    </button>
</div>

<div id="dashboardContent" hidden>

    <section class="admin-stats-grid">

        <?php foreach ($cards as [$icon, $color, $label, $id, $link]): ?>

            <article class="admin-stat-card">

                <div class="admin-stat-top">
                    <div class="admin-stat-icon <?= e($color) ?>">
                        <?= e($icon) ?>
                    </div>
                </div>

                <div class="admin-stat-label">
                    <?= e($label) ?>
                </div>

                <div class="admin-stat-value" id="<?= e($id) ?>">
                    0
                </div>

                <?php if ($link): ?>
                    <a href="<?= e(url($link)) ?>" class="admin-stat-link">
                        Переглянути →
                    </a>
                <?php else: ?>
                    <div class="admin-stat-description">
                        Без скасованих замовлень
                    </div>
                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </section>

    <section class="admin-card">

        <div class="admin-card-header">
            <div>
                <h2>Останні замовлення</h2>
                <p>П'ять останніх замовлень покупців</p>
            </div>

            <a href="<?= e(url("admin/orders.php")) ?>"
               class="admin-button secondary">
                Усі замовлення →
            </a>
        </div>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Номер</th>
                        <th>Покупець</th>
                        <th>Місто</th>
                        <th>Сума</th>
                        <th>Статус</th>
                        <th>Дата</th>
                    </tr>
                </thead>

                <tbody id="recentOrdersBody"></tbody>
            </table>
        </div>

    </section>

    <section class="admin-card">

        <div class="admin-card-header">
            <div>
                <h2>Контроль залишків товарів</h2>
                <p>Товари із залишком 5 одиниць або менше</p>
            </div>

            <a href="<?= e(url("admin/products.php")) ?>"
               class="admin-button secondary">
                Усі товари →
            </a>
        </div>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Товар</th>
                        <th>Категорія</th>
                        <th>Залишок</th>
                        <th>Стан</th>
                    </tr>
                </thead>

                <tbody id="lowStockBody"></tbody>
            </table>
        </div>

    </section>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>