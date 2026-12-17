<?php

$pageTitle = "Управління товарами";
$activePage = "products";
$pageScript = "products.js";

require_once __DIR__ . "/includes/header.php";

$cards = [
    ["📦", "blue", "Усього товарів", "totalProducts"],
    ["✓", "green", "Активні товари", "activeProducts"],
    ["⛔", "red", "Неактивні товари", "inactiveProducts"]
];

$filters = [
    "categoryFilter" => [
        "all" => "Усі категорії"
    ],
    "brandFilter" => [
        "all" => "Усі бренди",
        "none" => "Без бренду"
    ],
    "statusFilter" => [
        "all" => "Усі статуси",
        "1" => "Активні",
        "0" => "Неактивні"
    ],
    "stockFilter" => [
        "all" => "Усі залишки",
        "available" => "Є в наявності",
        "low" => "Малий залишок",
        "empty" => "Немає в наявності"
    ]
];

$columns = [
    "ID", "Товар", "Категорія", "Бренд",
    "Ціна", "Залишок", "Статус", "Дії"
];

?>

<section class="admin-stats-grid admin-products-stats">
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

<div class="admin-message" id="productsMessage"
     role="status" aria-live="polite" hidden></div>

<section class="admin-loading" id="productsLoading">
    <div class="admin-spinner"></div>
    <h3>Завантаження товарів...</h3>
</section>

<div class="admin-message error" id="productsError" hidden>
    <p id="productsErrorMessage"></p>
    <button type="button" class="admin-button small" id="retryProducts">
        Повторити спробу
    </button>
</div>

<section class="admin-card" id="productsContent" hidden>

    <div class="admin-card-header">
        <div>
            <h2>Перелік товарів</h2>
            <p>Управління асортиментом магазину KidSpace</p>
        </div>
        <button type="button" class="admin-button" id="addProductButton">
            + Додати товар
        </button>
    </div>

    <div class="admin-toolbar">
        <div class="admin-filters">

            <div class="admin-search">
                <input type="search" id="productSearch"
                       placeholder="Пошук товару..."
                       aria-label="Пошук товару">
            </div>

            <?php foreach ($filters as $id => $options): ?>
                <select class="admin-filter" id="<?= e($id) ?>"
                        aria-label="<?= e($options["all"]) ?>">
                    <?php foreach ($options as $value => $label): ?>
                        <option value="<?= e($value) ?>">
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endforeach; ?>

        </div>

        <button type="button" class="admin-button outline"
                id="resetProductFilters">
            Скинути фільтри
        </button>
    </div>

    <p class="admin-results-count" id="productsResultsCount">
        Знайдено товарів: 0
    </p>

    <div class="admin-table-wrapper">
        <table class="admin-table admin-products-table">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= e($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody id="productsTableBody"></tbody>
        </table>
    </div>

</section>

<div class="admin-modal" id="productModal"
     role="dialog" aria-modal="true"
     aria-labelledby="productModalTitle" hidden>

    <div class="admin-modal-dialog">

        <div class="admin-modal-header">
            <h2 id="productModalTitle">Додати товар</h2>
            <button type="button" class="admin-modal-close"
                    id="closeProductModal" aria-label="Закрити вікно">
                ×
            </button>
        </div>

        <form class="admin-form" id="productForm">

            <input type="hidden" id="productId" name="id">

            <div class="admin-form-grid">

                <div class="admin-form-group full-width">
                    <label for="productName">Назва товару *</label>
                    <input type="text" id="productName" name="name"
                           minlength="2" maxlength="150"
                           placeholder="Введіть назву товару" required>
                </div>

                <div class="admin-form-group">
                    <label for="productCategory">Категорія *</label>
                    <select id="productCategory" name="category_id" required>
                        <option value="">Оберіть категорію</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="productBrand">Бренд</label>
                    <select id="productBrand" name="brand_id">
                        <option value="">Без бренду</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="productPrice">Ціна, грн *</label>
                    <input type="number" id="productPrice" name="price"
                           min="0.01" max="999999.99" step="0.01"
                           placeholder="0.00" required>
                </div>

                <div class="admin-form-group">
                    <label for="productStock">Кількість на складі *</label>
                    <input type="number" id="productStock" name="stock"
                           min="0" max="1000000" step="1"
                           value="0" required>
                </div>

                <div class="admin-form-group full-width">
                    <label for="productDescription">Опис товару</label>
                    <textarea id="productDescription" name="description"
                              maxlength="10000" rows="5"
                              placeholder="Введіть опис товару"></textarea>
                </div>

                <div class="admin-form-group full-width">

                    <label for="productImageFile">Фотографія товару</label>

                    <div class="admin-upload-zone" id="productUploadZone">

                        <input type="file" id="productImageFile"
                               accept="image/jpeg,image/png,image/webp" hidden>

                        <div class="admin-upload-icon">📷</div>

                        <strong>Перетягніть фотографію сюди</strong>

                        <button type="button" class="admin-button"
                                id="chooseProductImage">
                            Обрати фотографію
                        </button>

                        <small>JPG, PNG, WEBP · до 5 МБ</small>

                        <span id="selectedFileName" class="admin-selected-file">
                            Файл не обрано
                        </span>

                    </div>

                    <div class="admin-photo-panel">

                        <div class="admin-image-preview" id="productImagePreview">
                            <span id="productImagePlaceholder">Немає фото</span>
                            <img id="productPreviewImg"
                                 alt="Попередній перегляд товару" hidden>
                        </div>

                        <div class="admin-photo-info">
                            <strong>Попередній перегляд</strong>

                            <div class="admin-photo-actions">
                                <button type="button"
                                        class="admin-button secondary small"
                                        id="uploadProductImage">
                                    Завантажити фото
                                </button>

                                <button type="button"
                                        class="admin-button danger small"
                                        id="removeProductImage">
                                    Прибрати
                                </button>
                            </div>
                        </div>

                    </div>

                </div>

                <div class="admin-form-group full-width">
                    <label for="productImage">Шлях до зображення</label>
                    <input type="text" id="productImage" name="image"
                           maxlength="255"
                           placeholder="/images/catalog_images/11.jpg">
                    <small>Заповнюється автоматично після завантаження.</small>
                </div>

                <div class="admin-form-group">
                    <label for="productEmoji">Резервний символ</label>
                    <input type="text" id="productEmoji" name="emoji"
                           maxlength="20" value="🎁">
                </div>

                <div class="admin-form-group">
                    <label for="productIsActive">Статус товару</label>

                    <label class="admin-switch-control">
                        <input type="checkbox" id="productIsActive"
                               name="is_active" checked>
                        <span class="admin-switch-track"></span>
                        <span>Активний товар</span>
                    </label>
                </div>

            </div>

            <div class="admin-message" id="productFormMessage"
                 role="status" aria-live="polite" hidden></div>

            <div class="admin-form-actions">
                <button type="button" class="admin-button outline"
                        id="cancelProductButton">
                    Скасувати
                </button>

                <button type="submit" class="admin-button"
                        id="saveProductButton">
                    Зберегти товар
                </button>
            </div>

        </form>

    </div>

</div>

<div class="admin-modal" id="deleteProductModal"
     role="dialog" aria-modal="true"
     aria-labelledby="deleteProductTitle" hidden>

    <div class="admin-modal-dialog admin-confirm-dialog">

        <div class="admin-modal-header">
            <h2 id="deleteProductTitle">Підтвердження дії</h2>

            <button type="button" class="admin-modal-close"
                    id="closeDeleteProductModal" aria-label="Закрити вікно">
                ×
            </button>
        </div>

        <div class="admin-confirm-content">

            <div class="admin-confirm-icon" id="deleteProductIcon">
                ⚠️
            </div>

            <p id="deleteProductText"></p>

            <small id="deleteProductWarning"></small>

        </div>

        <div class="admin-form-actions">

            <button type="button" class="admin-button outline"
                    id="cancelDeleteProduct">
                Скасувати
            </button>

            <button type="button" class="admin-button danger"
                    id="confirmDeleteProduct">
                Підтвердити
            </button>

        </div>

    </div>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>