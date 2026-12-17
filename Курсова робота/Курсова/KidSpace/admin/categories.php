<?php

$pageTitle = "Управління категоріями";
$activePage = "categories";
$pageScript = "categories.js";

require_once __DIR__ . "/includes/header.php";

$cards = [
    ["📁", "blue", "Усього категорій", "totalCategories"],
    ["✓", "green", "Заповнені категорії", "filledCategories"],
    ["📂", "orange", "Порожні категорії", "emptyCategories"]
];

$filters = [
    "categoryStatusFilter" => [
        "all" => "Усі категорії",
        "filled" => "Заповнені",
        "empty" => "Порожні"
    ],
    "categorySort" => [
        "default" => "За ідентифікатором",
        "name" => "За назвою",
        "products_desc" => "Більше товарів",
        "products_asc" => "Менше товарів"
    ]
];

$columns = [
    "ID",
    "Категорія",
    "Опис",
    "Усього товарів",
    "Активних товарів",
    "Стан",
    "Дії"
];

$emojis = [
    "📁", "🧸", "🧩", "🚗",
    "🎨", "🎲", "🧠", "🎀",
    "⚽", "🚂", "👶", "🦸",
    "🎭", "🎁", "🚀", "🐻",
    "🎮", "🎵", "📚", "🏀",
    "🦖", "🪁", "🤖", "⭐"
];

?>

<section class="admin-stats-grid admin-categories-stats">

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

<div class="admin-message"
     id="categoriesMessage"
     role="status"
     aria-live="polite"
     hidden></div>

<section class="admin-loading" id="categoriesLoading">

    <div class="admin-spinner"></div>
    <h3>Завантаження категорій...</h3>

</section>

<div class="admin-message error" id="categoriesError" hidden>

    <p id="categoriesErrorMessage"></p>

    <button type="button" class="admin-button small" id="retryCategories">
        Повторити спробу
    </button>

</div>

<section class="admin-card" id="categoriesContent" hidden>

    <div class="admin-card-header">

        <div>
            <h2>Перелік категорій</h2>
            <p>Управління категоріями магазину KidSpace</p>
        </div>

        <button type="button" class="admin-button" id="addCategoryButton">
            + Додати категорію
        </button>

    </div>

    <div class="admin-toolbar">

        <div class="admin-filters">

            <div class="admin-search">

                <input type="search"
                       id="categorySearch"
                       placeholder="Пошук категорії..."
                       aria-label="Пошук категорії">

            </div>

            <?php foreach ($filters as $id => $options): ?>

                <select class="admin-filter"
                        id="<?= e($id) ?>"
                        aria-label="<?= $id === "categorySort" ? "Сортування" : "Фільтр категорій" ?>">

                    <?php foreach ($options as $value => $label): ?>

                        <option value="<?= e($value) ?>">
                            <?= e($label) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            <?php endforeach; ?>

        </div>

        <button type="button"
                class="admin-button outline"
                id="resetCategoryFilters">
            Скинути фільтри
        </button>

    </div>

    <p class="admin-results-count" id="categoriesResultsCount">
        Знайдено категорій: 0
    </p>

    <div class="admin-table-wrapper">

        <table class="admin-table admin-categories-table">

            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= e($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody id="categoriesTableBody"></tbody>

        </table>

    </div>

</section>

<div class="admin-modal"
     id="categoryModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="categoryModalTitle"
     hidden>

    <div class="admin-modal-dialog admin-category-dialog">

        <div class="admin-modal-header">

            <h2 id="categoryModalTitle">Додати категорію</h2>

            <button type="button"
                    class="admin-modal-close"
                    id="closeCategoryModal"
                    aria-label="Закрити вікно">
                ×
            </button>

        </div>

        <form class="admin-form" id="categoryForm">

            <input type="hidden" id="categoryId" name="id">

            <div class="admin-category-preview">

                <div class="admin-category-preview-icon"
                     id="categoryPreviewEmoji">
                    📁
                </div>

                <div class="admin-category-preview-info">

                    <small>Попередній перегляд</small>

                    <strong id="categoryPreviewName">
                        Назва категорії
                    </strong>

                    <span id="categoryPreviewDescription">
                        Опис категорії
                    </span>

                </div>

            </div>

            <div class="admin-form-grid">

                <div class="admin-form-group full-width">

                    <label for="categoryName">Назва категорії *</label>

                    <input type="text"
                           id="categoryName"
                           name="name"
                           minlength="2"
                           maxlength="100"
                           placeholder="Введіть назву категорії"
                           required>

                </div>

                <div class="admin-form-group full-width">

                    <label for="categoryDescription">Опис категорії</label>

                    <textarea id="categoryDescription"
                              name="description"
                              maxlength="5000"
                              rows="4"
                              placeholder="Введіть опис категорії"></textarea>

                </div>

                <div class="admin-form-group full-width">

                    <label for="categoryEmoji">Іконка категорії</label>

                    <input type="text"
                           id="categoryEmoji"
                           name="emoji"
                           maxlength="20"
                           value="📁"
                           placeholder="Оберіть або введіть символ">

                    <div class="admin-emoji-picker" id="categoryEmojiPicker">

                        <?php foreach ($emojis as $emoji): ?>

                            <button type="button"
                                    class="admin-emoji-button"
                                    data-emoji="<?= e($emoji) ?>"
                                    aria-label="<?= e("Обрати " . $emoji) ?>">
                                <?= e($emoji) ?>
                            </button>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

            <div class="admin-message"
                 id="categoryFormMessage"
                 role="status"
                 aria-live="polite"
                 hidden></div>

            <div class="admin-form-actions">

                <button type="button"
                        class="admin-button outline"
                        id="cancelCategoryButton">
                    Скасувати
                </button>

                <button type="submit"
                        class="admin-button"
                        id="saveCategoryButton">
                    Зберегти категорію
                </button>

            </div>

        </form>

    </div>

</div>

<div class="admin-modal"
     id="deleteCategoryModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="deleteCategoryTitle"
     hidden>

    <div class="admin-modal-dialog admin-confirm-dialog">

        <div class="admin-modal-header">

            <h2 id="deleteCategoryTitle">Видалення категорії</h2>

            <button type="button"
                    class="admin-modal-close"
                    id="closeDeleteCategoryModal"
                    aria-label="Закрити вікно">
                ×
            </button>

        </div>

        <div class="admin-confirm-content">

            <div class="admin-confirm-icon">⚠️</div>

            <p>
                Видалити категорію
                <strong id="deleteCategoryName"></strong>?
            </p>

            <small>
                Видалення доступне лише для категорій без товарів.
            </small>

        </div>

        <div class="admin-form-actions">

            <button type="button"
                    class="admin-button outline"
                    id="cancelDeleteCategory">
                Скасувати
            </button>

            <button type="button"
                    class="admin-button danger"
                    id="confirmDeleteCategory">
                Видалити
            </button>

        </div>

    </div>

</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>