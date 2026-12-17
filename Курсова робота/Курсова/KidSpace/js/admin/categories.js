document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const API_URL = `${BASE_URL}/api/admin/categories.php`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const $ = id => document.getElementById(id);

    const form = $("categoryForm");
    const table = $("categoriesTableBody");
    const modal = $("categoryModal");
    const deleteModal = $("deleteCategoryModal");

    let categories = [];
    let deleteId = null;
    let busy = false;

    const escapeHtml = value => String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

    function showMessage(id, text, error = false) {
        const element = $(id);

        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle("error", error);
    }

    async function request(method = "GET", data = null) {
        const options = {
            method,
            credentials: "same-origin",
            cache: "no-store"
        };

        if (method !== "GET") {
            options.headers = {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken
            };

            options.body = JSON.stringify(data);
        }

        const response = await fetch(API_URL, options);

        if (response.status === 401) {
            location.href = `${BASE_URL}/login.php`;
            throw new Error("Необхідно авторизуватися.");
        }

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Помилка запиту.");
        }

        return result;
    }

    function renderStatistics(stats) {
        $("totalCategories").textContent = stats.total;
        $("filledCategories").textContent =
            stats.with_products ?? stats.filled ?? 0;
        $("emptyCategories").textContent = stats.empty;
    }

    function getFilteredCategories() {
        const search = $("categorySearch").value.trim().toLowerCase();
        const status = $("categoryStatusFilter").value;
        const sort = $("categorySort").value;

        const items = categories.filter(category => {
            const count = Number(category.products_count);

            const text = [
                category.id,
                category.name,
                category.description
            ].join(" ").toLowerCase();

            return text.includes(search) && (
                status === "all" ||
                (status === "filled" && count > 0) ||
                (status === "empty" && count === 0)
            );
        });

        const sorts = {
            default: (a, b) => a.id - b.id,
            name: (a, b) => a.name.localeCompare(b.name, "uk"),
            products_desc: (a, b) => b.products_count - a.products_count,
            products_asc: (a, b) => a.products_count - b.products_count
        };

        return items.sort(sorts[sort] || sorts.default);
    }

    function renderCategories() {
        const items = getFilteredCategories();

        $("categoriesResultsCount").textContent =
            `Знайдено категорій: ${items.length}`;

        table.innerHTML = items.length
            ? items.map(category => {
                const id = Number(category.id);
                const count = Number(category.products_count);
                const active = Number(
                    category.active_products_count ??
                    category.active_products ?? 0
                );

                return `
                    <tr>
                        <td>${id}</td>

                        <td>
                            <div class="admin-table-category">
                                <span class="admin-category-icon">
                                    ${escapeHtml(category.emoji || "📁")}
                                </span>
                                <strong>${escapeHtml(category.name)}</strong>
                            </div>
                        </td>

                        <td>${escapeHtml(category.description || "—")}</td>
                        <td>${count}</td>
                        <td>${active}</td>

                        <td>
                            <span class="admin-status ${count ? "active" : "inactive"}">
                                ${count ? "Заповнена" : "Порожня"}
                            </span>
                        </td>

                        <td>
                            <div class="admin-actions">
                                <button type="button"
                                        class="admin-button secondary small"
                                        data-action="edit" data-id="${id}">
                                    Редагувати
                                </button>

                                <button type="button"
                                        class="admin-button danger small"
                                        data-action="delete" data-id="${id}"
                                        ${count ? "disabled" : ""}>
                                    Видалити
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join("")
            : `
                <tr>
                    <td colspan="7" class="admin-table-empty">
                        Категорій не знайдено.
                    </td>
                </tr>
            `;
    }

    async function loadCategories() {
        $("categoriesLoading").hidden = false;
        $("categoriesError").hidden = true;
        $("categoriesContent").hidden = true;

        try {
            const { data } = await request();

            categories = data.categories;

            renderStatistics(data.statistics);
            renderCategories();

            $("categoriesContent").hidden = false;

        } catch (error) {
            $("categoriesError").hidden = false;
            $("categoriesErrorMessage").textContent = error.message;
        } finally {
            $("categoriesLoading").hidden = true;
        }
    }

    function toggleModal(element, open) {
        element.hidden = !open;

        document.body.classList.toggle(
            "modal-open",
            !modal.hidden || !deleteModal.hidden
        );
    }

    function updatePreview() {
        const emoji = $("categoryEmoji").value.trim() || "📁";

        $("categoryPreviewEmoji").textContent = emoji;

        $("categoryPreviewName").textContent =
            $("categoryName").value.trim() || "Назва категорії";

        $("categoryPreviewDescription").textContent =
            $("categoryDescription").value.trim() || "Опис категорії";

        $("categoryEmojiPicker").querySelectorAll("[data-emoji]").forEach(button => {
            button.classList.toggle(
                "active",
                button.dataset.emoji === emoji
            );
        });
    }

    function openCategory(category = null) {
        if (busy) return;

        form.reset();

        $("categoryId").value = category?.id || "";
        $("categoryName").value = category?.name || "";
        $("categoryDescription").value = category?.description || "";
        $("categoryEmoji").value = category?.emoji || "📁";

        $("categoryModalTitle").textContent =
            category ? "Редагувати категорію" : "Додати категорію";

        showMessage("categoryFormMessage", "");
        updatePreview();
        toggleModal(modal, true);

        $("categoryName").focus();
    }

    function closeCategory() {
        if (!busy) toggleModal(modal, false);
    }

    form.addEventListener("input", updatePreview);

    $("categoryEmojiPicker").onclick = event => {
        const button = event.target.closest("[data-emoji]");

        if (!button) return;

        $("categoryEmoji").value = button.dataset.emoji;
        updatePreview();
    };

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (busy || !form.reportValidity()) return;

        const id = Number($("categoryId").value);

        const data = {
            name: $("categoryName").value.trim(),
            description: $("categoryDescription").value.trim(),
            emoji: $("categoryEmoji").value.trim() || "📁"
        };

        if (data.name.length < 2) {
            showMessage(
                "categoryFormMessage",
                "Назва повинна містити щонайменше 2 символи.",
                true
            );
            return;
        }

        if (id) data.id = id;

        busy = true;
        $("saveCategoryButton").disabled = true;

        try {
            const result = await request(id ? "PUT" : "POST", data);

            toggleModal(modal, false);

            showMessage("categoriesMessage", result.message);

            await loadCategories();

        } catch (error) {
            showMessage("categoryFormMessage", error.message, true);
        } finally {
            busy = false;
            $("saveCategoryButton").disabled = false;
        }
    });

    function openDelete(category) {
        if (busy) return;

        if (Number(category.products_count) > 0) {
            showMessage(
                "categoriesMessage",
                "Неможливо видалити категорію з товарами.",
                true
            );
            return;
        }

        deleteId = Number(category.id);

        $("deleteCategoryName").textContent = category.name;

        toggleModal(deleteModal, true);
    }

    function closeDelete() {
        if (busy) return;

        deleteId = null;
        toggleModal(deleteModal, false);
    }

    $("confirmDeleteCategory").onclick = async () => {
        if (busy || !deleteId) return;

        busy = true;
        $("confirmDeleteCategory").disabled = true;

        try {
            const result = await request("DELETE", { id: deleteId });

            toggleModal(deleteModal, false);

            deleteId = null;

            showMessage("categoriesMessage", result.message);

            await loadCategories();

        } catch (error) {
            toggleModal(deleteModal, false);
            showMessage("categoriesMessage", error.message, true);
        } finally {
            busy = false;
            $("confirmDeleteCategory").disabled = false;
        }
    };

    table.addEventListener("click", event => {
        const button = event.target.closest("button[data-action]");

        if (!button || button.disabled) return;

        const category = categories.find(item =>
            Number(item.id) === Number(button.dataset.id)
        );

        if (!category) return;

        if (button.dataset.action === "edit") openCategory(category);
        else openDelete(category);
    });

    $("addCategoryButton").onclick = () => openCategory();

    ["closeCategoryModal", "cancelCategoryButton"].forEach(id => {
        $(id).onclick = closeCategory;
    });

    ["closeDeleteCategoryModal", "cancelDeleteCategory"].forEach(id => {
        $(id).onclick = closeDelete;
    });

    modal.onclick = event => {
        if (event.target === modal) closeCategory();
    };

    deleteModal.onclick = event => {
        if (event.target === deleteModal) closeDelete();
    };

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") return;

        if (!deleteModal.hidden) closeDelete();
        else if (!modal.hidden) closeCategory();
    });

    $("categorySearch").oninput = renderCategories;
    $("categoryStatusFilter").onchange = renderCategories;
    $("categorySort").onchange = renderCategories;

    $("resetCategoryFilters").onclick = () => {
        $("categorySearch").value = "";
        $("categoryStatusFilter").value = "all";
        $("categorySort").value = "default";

        ["categoryStatusFilter", "categorySort"].forEach(id => {
            $(id).dispatchEvent(new Event("change", { bubbles: true }));
        });

        renderCategories();
    };

    $("retryCategories").onclick = loadCategories;

    loadCategories();
});