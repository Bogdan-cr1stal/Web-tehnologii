<?php

$pageTitle = "Управління користувачами";
$activePage = "users";
$pageScript = "users.js";

require_once __DIR__ . "/includes/header.php";

$cards = [
    ["👥", "blue", "Усього користувачів", "totalUsers"],
    ["👤", "green", "Покупці", "totalCustomers"],
    ["🛡️", "orange", "Адміністратори", "totalAdmins"],
    ["📈", "blue", "Нові за 30 днів", "newUsers"]
];

$filters = [
    "userRoleFilter" => [
        "all" => "Усі ролі",
        "User" => "Покупці",
        "Admin" => "Адміністратори"
    ],
    "userOrdersFilter" => [
        "all" => "Усі користувачі",
        "with_orders" => "Із замовленнями",
        "without_orders" => "Без замовлень"
    ],
    "userSort" => [
        "newest" => "Спочатку новіші",
        "oldest" => "Спочатку старіші",
        "name" => "За іменем",
        "orders_desc" => "Більше замовлень",
        "amount_desc" => "За сумою замовлень"
    ]
];

$columns = [
    "ID",
    "Користувач",
    "Роль",
    "Дата реєстрації",
    "Замовлень",
    "Сума замовлень",
    "Дії"
];

$details = [
    "detailUserId" => "ID користувача",
    "detailUserCreated" => "Дата реєстрації",
    "detailUserFullName" => "Ім'я користувача",
    "detailUserEmailFull" => "Електронна пошта"
];

$orderStats = [
    ["Усього замовлень", "detailUserOrdersCount", "", "0"],
    ["Виконані", "detailUserCompletedOrders", "completed", "0"],
    ["Скасовані", "detailUserCancelledOrders", "cancelled", "0"],
    ["Сума замовлень", "detailUserTotalAmount", "", "0,00 ₴"]
];

?>

<section class="admin-stats-grid admin-users-stats">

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

<div class="admin-message" id="usersMessage"
     role="status" aria-live="polite" hidden></div>

<section class="admin-loading" id="usersLoading">
    <div class="admin-spinner"></div>
    <h3>Завантаження користувачів...</h3>
    <p>Отримуємо інформацію з бази даних.</p>
</section>

<div class="admin-message error" id="usersError" hidden>
    <p id="usersErrorMessage"></p>
    <button type="button" class="admin-button small" id="retryUsers">
        Повторити спробу
    </button>
</div>

<section class="admin-card" id="usersContent" hidden>

    <div class="admin-card-header">
        <div>
            <h2>Перелік користувачів</h2>
            <p>Управління обліковими записами магазину KidSpace</p>
        </div>

        <button type="button" class="admin-button outline" id="refreshUsers">
            ↻ Оновити
        </button>
    </div>

    <div class="admin-toolbar">

        <div class="admin-filters">

            <div class="admin-search">
                <input type="search" id="userSearch"
                       placeholder="Ім'я або електронна пошта..."
                       aria-label="Пошук користувача">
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
                id="resetUserFilters">
            Скинути фільтри
        </button>

    </div>

    <p class="admin-results-count" id="usersResultsCount">
        Знайдено користувачів: 0
    </p>

    <div class="admin-table-wrapper">
        <table class="admin-table admin-users-table">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= e($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody id="usersTableBody"></tbody>
        </table>
    </div>

</section>

<div class="admin-modal" id="userModal"
     role="dialog" aria-modal="true"
     aria-labelledby="userModalTitle" hidden>

    <div class="admin-modal-dialog admin-user-dialog">

        <div class="admin-modal-header">
            <h2 id="userModalTitle">Інформація про користувача</h2>

            <button type="button" class="admin-modal-close"
                    id="closeUserModal" aria-label="Закрити вікно">
                ×
            </button>
        </div>

        <div class="admin-loading" id="userDetailsLoading">
            <div class="admin-spinner"></div>
            <p>Завантаження інформації...</p>
        </div>

        <div class="admin-message error" id="userDetailsError" hidden></div>

        <div class="admin-user-details" id="userDetailsContent" hidden>

            <div class="admin-user-profile">

                <div class="admin-user-profile-avatar" id="detailUserAvatar">
                    U
                </div>

                <div class="admin-user-profile-info">
                    <small>Обліковий запис KidSpace</small>
                    <h2 id="detailUserName">—</h2>
                    <p id="detailUserEmail">—</p>
                    <span class="admin-user-role" id="detailUserRole">—</span>
                </div>

            </div>

            <div class="admin-user-current-notice"
                 id="currentUserNotice" hidden>
                🛡️ Це ваш обліковий запис. Зміна власної ролі недоступна.
            </div>

            <section class="admin-order-info-card">

                <h3>👤 Загальна інформація</h3>

                <div class="admin-user-information-grid">

                    <?php foreach ($details as $id => $label): ?>
                        <div class="admin-order-info-row">
                            <span><?= e($label) ?></span>
                            <strong id="<?= e($id) ?>">—</strong>
                        </div>
                    <?php endforeach; ?>

                </div>

            </section>

            <section class="admin-user-statistics">

                <?php foreach ($orderStats as [$label, $id, $class, $value]): ?>

                    <article class="admin-user-stat <?= e($class) ?>">
                        <span><?= e($label) ?></span>
                        <strong id="<?= e($id) ?>"><?= e($value) ?></strong>
                    </article>

                <?php endforeach; ?>

            </section>

            <section class="admin-order-info-card">

                <h3>🛍️ Історія замовлень</h3>

                <div class="admin-table-wrapper">
                    <table class="admin-table admin-user-orders-table">
                        <thead>
                            <tr>
                                <th>Номер</th>
                                <th>Дата</th>
                                <th>Доставка</th>
                                <th>Сума</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody id="userOrdersBody"></tbody>
                    </table>
                </div>

            </section>

            <section class="admin-order-info-card">

                <h3>🛡️ Управління правами доступу</h3>

                <p class="admin-order-status-description"
                   id="userRoleDescription">
                    Оберіть роль користувача.
                </p>

                <form id="userRoleForm">

                    <div class="admin-form-grid">
                        <div class="admin-form-group full-width">

                            <label for="newUserRole">Роль користувача</label>

                            <select id="newUserRole" required>
                                <option value="">Оберіть роль</option>
                            </select>

                        </div>
                    </div>

                    <div class="admin-role-explanation">
                        <div>
                            <strong>👤 Покупець</strong>
                            <p>Перегляд каталогу та оформлення замовлень.</p>
                        </div>

                        <div>
                            <strong>🛡️ Адміністратор</strong>
                            <p>Управління товарами, категоріями, замовленнями та користувачами.</p>
                        </div>
                    </div>

                    <div class="admin-message" id="userRoleMessage"
                         role="status" aria-live="polite" hidden></div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-button"
                                id="saveUserRole">
                            Зберегти роль
                        </button>
                    </div>

                </form>

            </section>

            <div class="admin-form-actions">
                <button type="button" class="admin-button outline"
                        id="closeUserDetails">
                    Закрити
                </button>
            </div>

        </div>

    </div>

</div>

<div class="admin-modal" id="confirmUserRoleModal"
     role="dialog" aria-modal="true"
     aria-labelledby="confirmUserRoleTitle" hidden>

    <div class="admin-modal-dialog admin-confirm-dialog">

        <div class="admin-modal-header">

            <h2 id="confirmUserRoleTitle">
                Підтвердження зміни ролі
            </h2>

            <button type="button" class="admin-modal-close"
                    id="closeConfirmUserRole" aria-label="Закрити вікно">
                ×
            </button>

        </div>

        <div class="admin-confirm-content">
            <div class="admin-confirm-icon">🛡️</div>
            <p id="confirmUserRoleText"></p>
            <small id="confirmUserRoleWarning"></small>
        </div>

        <div class="admin-form-actions">

            <button type="button" class="admin-button outline"
                    id="cancelUserRole">
                Скасувати
            </button>

            <button type="button" class="admin-button"
                    id="confirmUserRole">
                Підтвердити
            </button>

        </div>

    </div>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>