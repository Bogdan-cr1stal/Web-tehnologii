<?php

$pageTitle = "Управління замовленнями";
$activePage = "orders";
$pageScript = "orders.js";

require_once __DIR__ . "/includes/header.php";

$cards = [
    ["🛍️", "blue", "Усього замовлень", "totalOrders"],
    ["📋", "blue", "Нові замовлення", "newOrders"],
    ["✓", "green", "Підтверджені", "confirmedOrders"],
    ["🚚", "orange", "Відправлені", "shippedOrders"],
    ["✅", "green", "Виконані", "completedOrders"],
    ["❌", "red", "Скасовані", "cancelledOrders"],
    ["💰", "green", "Сума замовлень", "ordersTotalAmount"]
];

$filters = [
    "orderStatusFilter" => [
        "all" => "Усі статуси",
        "Нове" => "Нові",
        "Підтверджено" => "Підтверджені",
        "Відправлено" => "Відправлені",
        "Виконано" => "Виконані",
        "Скасовано" => "Скасовані"
    ],
    "orderDeliveryFilter" => [
        "all" => "Усі служби доставки",
        "Нова Пошта" => "Нова Пошта",
        "Укрпошта" => "Укрпошта",
        "Meest ПОШТА" => "Meest ПОШТА"
    ],
    "orderSort" => [
        "newest" => "Спочатку новіші",
        "oldest" => "Спочатку старіші",
        "price_desc" => "Від дорожчих",
        "price_asc" => "Від дешевших"
    ]
];

$columns = [
    "Номер",
    "Покупець",
    "Дата оформлення",
    "Доставка",
    "Кількість товарів",
    "Сума",
    "Статус",
    "Дії"
];

$details = [
    "👤 Інформація про покупця" => [
        "detailFullName" => "ПІБ",
        "detailPhone" => "Телефон",
        "detailEmail" => "Електронна пошта",
        "detailUserId" => "ID користувача"
    ],
    "🚚 Інформація про доставку" => [
        "detailCity" => "Місто",
        "detailDeliveryService" => "Служба доставки",
        "detailBranch" => "Відділення",
        "detailDeliveryPrice" => "Умови доставки"
    ]
];

?>

<section class="admin-stats-grid admin-orders-stats">
    <?php foreach ($cards as [$icon, $color, $label, $id]): ?>
        <article class="admin-stat-card">
            <div class="admin-stat-top">
                <div class="admin-stat-icon <?= e($color) ?>">
                    <?= e($icon) ?>
                </div>
            </div>
            <div class="admin-stat-label"><?= e($label) ?></div>
            <div class="admin-stat-value" id="<?= e($id) ?>">0</div>
        </article>
    <?php endforeach; ?>
</section>

<div class="admin-message" id="ordersMessage"
     role="status" aria-live="polite" hidden></div>

<section class="admin-loading" id="ordersLoading">
    <div class="admin-spinner"></div>
    <h3>Завантаження замовлень...</h3>
    <p>Отримуємо інформацію з бази даних.</p>
</section>

<div class="admin-message error" id="ordersError" hidden>
    <p id="ordersErrorMessage"></p>
    <button type="button" class="admin-button small" id="retryOrders">
        Повторити спробу
    </button>
</div>

<section class="admin-card" id="ordersContent" hidden>

    <div class="admin-card-header">
        <div>
            <h2>Перелік замовлень</h2>
            <p>Перегляд та обробка замовлень покупців</p>
        </div>
        <button type="button" class="admin-button outline" id="refreshOrders">
            ↻ Оновити
        </button>
    </div>

    <div class="admin-toolbar">
        <div class="admin-filters">

            <div class="admin-search">
                <input type="search" id="orderSearch"
                       placeholder="Номер, ім'я, телефон..."
                       aria-label="Пошук замовлення">
            </div>

            <?php foreach ($filters as $id => $options): ?>
                <select class="admin-filter" id="<?= e($id) ?>"
                        aria-label="<?= e(reset($options)) ?>">
                    <?php foreach ($options as $value => $label): ?>
                        <option value="<?= e($value) ?>">
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endforeach; ?>

        </div>

        <button type="button" class="admin-button outline"
                id="resetOrderFilters">
            Скинути фільтри
        </button>
    </div>

    <p class="admin-results-count" id="ordersResultsCount">
        Знайдено замовлень: 0
    </p>

    <div class="admin-table-wrapper">
        <table class="admin-table admin-orders-table">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= e($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody id="ordersTableBody"></tbody>
        </table>
    </div>

</section>

<div class="admin-modal" id="orderModal"
     role="dialog" aria-modal="true"
     aria-labelledby="orderModalTitle" hidden>

    <div class="admin-modal-dialog admin-order-dialog">

        <div class="admin-modal-header">
            <h2 id="orderModalTitle">Інформація про замовлення</h2>
            <button type="button" class="admin-modal-close"
                    id="closeOrderModal" aria-label="Закрити вікно">
                ×
            </button>
        </div>

        <div class="admin-loading" id="orderDetailsLoading">
            <div class="admin-spinner"></div>
            <p>Завантаження інформації...</p>
        </div>

        <div class="admin-message error" id="orderDetailsError" hidden></div>

        <div class="admin-order-details" id="orderDetailsContent" hidden>

            <div class="admin-order-heading">
                <div>
                    <small>Номер замовлення</small>
                    <h2 id="detailOrderNumber">—</h2>
                    <p id="detailOrderDate">—</p>
                </div>
                <span class="admin-order-status" id="detailOrderStatus">—</span>
            </div>

            <div class="admin-order-timeline" id="orderTimeline"></div>

            <div class="admin-order-info-grid">

                <?php foreach ($details as $heading => $fields): ?>
                    <section class="admin-order-info-card">
                        <h3><?= e($heading) ?></h3>

                        <?php foreach ($fields as $id => $label): ?>
                            <div class="admin-order-info-row">
                                <span><?= e($label) ?></span>
                                <strong id="<?= e($id) ?>">—</strong>
                            </div>
                        <?php endforeach; ?>

                    </section>
                <?php endforeach; ?>

            </div>

            <section class="admin-order-info-card">
                <h3>💬 Коментар покупця</h3>
                <p class="admin-order-comment" id="detailComment">
                    Коментар відсутній.
                </p>
            </section>

            <section class="admin-order-info-card">

                <h3>📦 Товари замовлення</h3>

                <div class="admin-table-wrapper">
                    <table class="admin-table admin-order-items-table">
                        <thead>
                            <tr>
                                <th>Товар</th>
                                <th>Ціна</th>
                                <th>Кількість</th>
                                <th>Сума</th>
                            </tr>
                        </thead>
                        <tbody id="orderItemsBody"></tbody>
                    </table>
                </div>

                <div class="admin-order-total">
                    <span>Загальна вартість товарів:</span>
                    <strong id="detailOrderTotal">0,00 ₴</strong>
                </div>

            </section>

            <section class="admin-order-info-card" id="orderStatusSection">

                <h3>⚙️ Управління замовленням</h3>

                <p class="admin-order-status-description"
                   id="orderStatusDescription">
                    Оберіть наступний статус замовлення.
                </p>

                <form id="orderStatusForm">

                    <div class="admin-form-grid">
                        <div class="admin-form-group full-width">
                            <label for="newOrderStatus">Новий статус</label>
                            <select id="newOrderStatus" required>
                                <option value="">Оберіть статус</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-message" id="orderStatusMessage"
                         role="status" hidden></div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-button"
                                id="saveOrderStatus">
                            Оновити статус
                        </button>
                    </div>

                </form>

            </section>

            <div class="admin-form-actions">
                <button type="button" class="admin-button outline"
                        id="closeOrderDetails">
                    Закрити
                </button>
            </div>

        </div>

    </div>

</div>

<div class="admin-modal" id="confirmOrderStatusModal"
     role="dialog" aria-modal="true"
     aria-labelledby="confirmOrderStatusTitle" hidden>

    <div class="admin-modal-dialog admin-confirm-dialog">

        <div class="admin-modal-header">
            <h2 id="confirmOrderStatusTitle">
                Підтвердження зміни статусу
            </h2>
            <button type="button" class="admin-modal-close"
                    id="closeConfirmOrderStatus" aria-label="Закрити вікно">
                ×
            </button>
        </div>

        <div class="admin-confirm-content">
            <div class="admin-confirm-icon" id="confirmOrderStatusIcon">⚠️</div>
            <p id="confirmOrderStatusText"></p>
            <small id="confirmOrderStatusWarning"></small>
        </div>

        <div class="admin-form-actions">
            <button type="button" class="admin-button outline"
                    id="cancelOrderStatus">
                Скасувати
            </button>
            <button type="button" class="admin-button"
                    id="confirmOrderStatus">
                Підтвердити
            </button>
        </div>

    </div>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>