document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const API_URL = `${BASE_URL}/api/admin/products.php`;
    const UPLOAD_URL = `${BASE_URL}/api/admin/upload.php`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const $ = id => document.getElementById(id);

    const form = $("productForm");
    const table = $("productsTableBody");
    const modal = $("productModal");
    const deleteModal = $("deleteProductModal");
    const fileInput = $("productImageFile");

    let products = [];
    let selectedFile = null;
    let previewUrl = null;
    let selectedDeleteId = null;
    let permanentDelete = false;

    let isSaving = false;
    let isUploading = false;
    let isDeleting = false;

    const filters = [
        "categoryFilter",
        "brandFilter",
        "statusFilter",
        "stockFilter"
    ];

    const fields = {
        productName: "name",
        productCategory: "category_id",
        productBrand: "brand_id",
        productPrice: "price",
        productStock: "stock",
        productDescription: "description",
        productImage: "image",
        productEmoji: "emoji"
    };

    const escapeHtml = value => String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

    const formatPrice = value =>
        Number(value || 0).toLocaleString("uk-UA", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " грн";

    function showMessage(id, text, error = false) {
        const element = $(id);

        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle("error", error);
    }

    async function readResponse(response) {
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

        return readResponse(await fetch(API_URL, options));
    }

    function renderStatistics(stats) {
        const values = {
            totalProducts: stats.total,
            activeProducts: stats.active,
            inactiveProducts: stats.inactive
        };

        Object.entries(values).forEach(([id, value]) => {
            $(id).textContent = value;
        });
    }

    function fillSelect(id, items, key, firstOptions) {
        const select = $(id);
        const previous = select.value;

        select.replaceChildren();

        firstOptions.forEach(([value, label]) => {
            select.add(new Option(label, value));
        });

        items.forEach(item => {
            select.add(new Option(item.name, item[key]));
        });

        if ([...select.options].some(option => option.value === previous)) {
            select.value = previous;
        }

        select.dispatchEvent(new Event("change", { bubbles: true }));
    }

    function populateSelects(categories, brands) {
        fillSelect("categoryFilter", categories, "category_id", [
            ["all", "Усі категорії"]
        ]);

        fillSelect("brandFilter", brands, "brand_id", [
            ["all", "Усі бренди"],
            ["none", "Без бренду"]
        ]);

        fillSelect("productCategory", categories, "category_id", [
            ["", "Оберіть категорію"]
        ]);

        fillSelect("productBrand", brands, "brand_id", [
            ["", "Без бренду"]
        ]);
    }

    async function loadProducts() {
        $("productsLoading").hidden = false;
        $("productsError").hidden = true;
        $("productsContent").hidden = true;

        try {
            const { data } = await request();

            products = data.products;

            renderStatistics(data.statistics);
            populateSelects(data.categories, data.brands);
            renderProducts();

            $("productsContent").hidden = false;

        } catch (error) {
            $("productsError").hidden = false;
            $("productsErrorMessage").textContent = error.message;
        } finally {
            $("productsLoading").hidden = true;
        }
    }

    function getFilteredProducts() {
        const search = $("productSearch").value.trim().toLowerCase();
        const category = $("categoryFilter").value;
        const brand = $("brandFilter").value;
        const status = $("statusFilter").value;
        const stock = $("stockFilter").value;

        return products.filter(product => {
            const quantity = Number(product.stock);

            const text = [
                product.id,
                product.name,
                product.category,
                product.brand
            ].join(" ").toLowerCase();

            return text.includes(search) &&

                (category === "all" ||
                    String(product.category_id) === category) &&

                (brand === "all" ||
                    (brand === "none" && !product.brand_id) ||
                    String(product.brand_id) === brand) &&

                (status === "all" ||
                    String(product.is_active) === status) &&

                (stock === "all" ||
                    (stock === "available" && quantity > 0) ||
                    (stock === "low" && quantity > 0 && quantity <= 5) ||
                    (stock === "empty" && quantity === 0));
        });
    }

    function renderProducts() {
        const items = getFilteredProducts();

        $("productsResultsCount").textContent =
            `Знайдено товарів: ${items.length}`;

        table.innerHTML = items.length
            ? items.map(product => {
                const id = Number(product.id);
                const active = Number(product.is_active) === 1;
                const stock = Number(product.stock);

                const stockClass = stock === 0
                    ? "stock-empty"
                    : stock <= 5 ? "stock-low" : "stock-good";

                return `
                    <tr>
                        <td>${id}</td>

                        <td>
                            <div class="admin-table-product">

                                <div class="admin-product-image">

                                    ${product.image_url ? `
                                        <img src="${escapeHtml(product.image_url)}"
                                             alt="${escapeHtml(product.name)}">
                                    ` : ""}

                                    <span ${product.image_url ? "hidden" : ""}>
                                        ${escapeHtml(product.emoji || "🎁")}
                                    </span>

                                </div>

                                <strong>${escapeHtml(product.name)}</strong>

                            </div>
                        </td>

                        <td>${escapeHtml(product.category)}</td>

                        <td>
                            ${escapeHtml(product.brand || "Без бренду")}
                        </td>

                        <td class="admin-price">
                            ${formatPrice(product.price)}
                        </td>

                        <td>
                            <span class="${stockClass}">
                                ${stock} шт.
                            </span>
                        </td>

                        <td>
                            <span class="admin-status ${active ? "active" : "inactive"}">
                                ${active ? "Активний" : "Неактивний"}
                            </span>
                        </td>

                        <td>
                            <div class="admin-actions">

                                <button type="button"
                                        class="admin-button secondary small"
                                        data-action="edit"
                                        data-id="${id}">
                                    Редагувати
                                </button>

                                <button type="button"
                                        class="admin-button ${active ? "outline" : "success"} small"
                                        data-action="${active ? "deactivate" : "activate"}"
                                        data-id="${id}">
                                    ${active ? "Деактивувати" : "Активувати"}
                                </button>

                                <button type="button"
                                        class="admin-button danger small"
                                        data-action="delete"
                                        data-id="${id}">
                                    Видалити
                                </button>

                            </div>
                        </td>
                    </tr>
                `;
            }).join("")
            : `
                <tr>
                    <td colspan="8" class="admin-table-empty">
                        Товарів не знайдено.
                    </td>
                </tr>
            `;

        table.querySelectorAll("img").forEach(img => {
            const fallback = () => {
                img.hidden = true;
                img.parentElement.querySelector("span").hidden = false;
            };

            img.onerror = fallback;

            if (img.complete && !img.naturalWidth) fallback();
        });
    }

    function toggleModal(element, open) {
        element.hidden = !open;

        document.body.classList.toggle(
            "modal-open",
            !modal.hidden || !deleteModal.hidden
        );
    }

    function releasePreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
    }

    function updatePreview(src = "") {
        const image = $("productPreviewImg");
        const placeholder = $("productImagePlaceholder");

        image.hidden = true;
        placeholder.hidden = false;

        image.onload = () => {
            image.hidden = false;
            placeholder.hidden = true;
        };

        image.onerror = () => {
            image.hidden = true;
            placeholder.hidden = false;
        };

        if (src) image.src = src;
        else image.removeAttribute("src");
    }

    function updateImagePreview() {
        const path = $("productImage").value.trim();

        const validPath =
            /^\/images\/catalog_images\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i;

        updatePreview(validPath.test(path) ? BASE_URL + path : "");
    }

    function clearSelectedFile() {
        selectedFile = null;
        fileInput.value = "";

        $("selectedFileName").textContent = "Файл не обрано";

        releasePreview();
    }

    function openProduct(product = null) {
        if (isSaving || isUploading || isDeleting) return;

        form.reset();
        clearSelectedFile();

        showMessage("productFormMessage", "");

        $("productId").value = product?.id || "";

        $("productModalTitle").textContent =
            product ? "Редагувати товар" : "Додати товар";

        const defaults = {
            stock: 0,
            emoji: "🎁"
        };

        Object.entries(fields).forEach(([id, key]) => {
            $(id).value = product?.[key] ?? defaults[key] ?? "";
        });

        $("productIsActive").checked =
            !product || Number(product.is_active) === 1;

        updateImagePreview();
        toggleModal(modal, true);

        ["productCategory", "productBrand"].forEach(id => {
            $(id).dispatchEvent(new Event("change", { bubbles: true }));
        });

        $("productName").focus();
    }

    function closeProduct() {
        if (isSaving || isUploading) return;

        clearSelectedFile();
        toggleModal(modal, false);
    }

    function selectFile(file) {
        if (isUploading || isSaving) return;

        const allowed = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!file || !allowed.includes(file.type)) {
            clearSelectedFile();
            updateImagePreview();

            showMessage(
                "productFormMessage",
                "Дозволено лише JPG, PNG та WEBP.",
                true
            );

            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            clearSelectedFile();
            updateImagePreview();

            showMessage(
                "productFormMessage",
                "Максимальний розмір фотографії — 5 МБ.",
                true
            );

            return;
        }

        selectedFile = file;

        $("selectedFileName").textContent = file.name;

        releasePreview();

        previewUrl = URL.createObjectURL(file);

        updatePreview(previewUrl);

        showMessage("productFormMessage", "");
    }

    async function uploadImage() {
        if (!selectedFile) {
            throw new Error("Спочатку оберіть фотографію.");
        }

        if (isUploading) return;

        isUploading = true;

        $("uploadProductImage").disabled = true;
        $("saveProductButton").disabled = true;

        try {
            const data = new FormData();

            data.append("image", selectedFile);

            const response = await fetch(UPLOAD_URL, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "X-CSRF-Token": csrfToken
                },
                body: data
            });

            const result = await readResponse(response);
            const path = result.data?.path ?? result.path;

            if (!path) {
                throw new Error("Сервер не повернув шлях до фотографії.");
            }

            $("productImage").value = path;

            clearSelectedFile();
            updateImagePreview();

            showMessage(
                "productFormMessage",
                "Фотографію завантажено."
            );

        } finally {
            isUploading = false;

            $("uploadProductImage").disabled = false;
            $("saveProductButton").disabled = isSaving;
        }
    }

    $("chooseProductImage").onclick = () => {
        if (!isSaving && !isUploading) fileInput.click();
    };

    fileInput.onchange = () => {
        if (fileInput.files[0]) {
            selectFile(fileInput.files[0]);
        }
    };

    const uploadZone = $("productUploadZone");

    ["dragover", "dragleave", "drop"].forEach(type => {
        uploadZone.addEventListener(type, event => {
            event.preventDefault();

            uploadZone.classList.toggle(
                "drag-over",
                type === "dragover"
            );

            if (type === "drop" && event.dataTransfer.files[0]) {
                selectFile(event.dataTransfer.files[0]);
            }
        });
    });

    $("uploadProductImage").onclick = async () => {
        if (isSaving || isUploading) return;

        try {
            await uploadImage();
        } catch (error) {
            showMessage("productFormMessage", error.message, true);
        }
    };

    $("removeProductImage").onclick = () => {
        if (isUploading || isSaving) return;

        clearSelectedFile();

        $("productImage").value = "";

        updateImagePreview();
    };

    $("productImage").oninput = () => {
        if (isUploading || isSaving) return;

        clearSelectedFile();
        updateImagePreview();
    };

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (isSaving || isUploading) return;

        if (!form.reportValidity()) return;

        isSaving = true;

        $("saveProductButton").disabled = true;

        showMessage("productFormMessage", "");

        try {
            if (selectedFile) await uploadImage();

            const id = Number($("productId").value);

            const data = Object.fromEntries(
                Object.entries(fields).map(([id, key]) => [
                    key,
                    $(id).value.trim()
                ])
            );

            data.category_id = Number(data.category_id);

            data.brand_id = data.brand_id
                ? Number(data.brand_id)
                : null;

            data.price = Number(data.price);
            data.stock = Number(data.stock);
            data.is_active = Number($("productIsActive").checked);

            if (id) data.id = id;

            const result = await request(id ? "PUT" : "POST", data);

            toggleModal(modal, false);

            showMessage(
                "productsMessage",
                result.message || "Товар збережено."
            );

            await loadProducts();

        } catch (error) {
            showMessage("productFormMessage", error.message, true);
        } finally {
            isSaving = false;

            $("saveProductButton").disabled = false;
        }
    });

    function openDelete(product, permanent = false) {
        if (isDeleting || isSaving || isUploading) return;

        selectedDeleteId = Number(product.id);
        permanentDelete = permanent;

        $("deleteProductTitle").textContent = permanent
            ? "Видалення товару"
            : "Деактивація товару";

        $("deleteProductIcon").textContent = permanent ? "🗑️" : "⚠️";

        $("deleteProductText").textContent = permanent
            ? `Повністю видалити товар «${product.name}»?`
            : `Деактивувати товар «${product.name}»?`;

        $("deleteProductWarning").textContent = permanent
            ? "Товар буде видалено з бази даних. Видалення можливе лише за відсутності пов'язаних замовлень."
            : "Товар буде приховано з каталогу, але збережено в базі даних.";

        $("confirmDeleteProduct").textContent = permanent
            ? "Видалити"
            : "Деактивувати";

        toggleModal(deleteModal, true);
    }

    function closeDelete() {
        if (isDeleting) return;

        selectedDeleteId = null;
        permanentDelete = false;

        toggleModal(deleteModal, false);
    }

    $("confirmDeleteProduct").onclick = async () => {
        if (!selectedDeleteId || isDeleting) return;

        isDeleting = true;

        $("confirmDeleteProduct").disabled = true;

        try {
            const result = await request("DELETE", {
                id: selectedDeleteId,
                permanent: permanentDelete
            });

            toggleModal(deleteModal, false);

            showMessage("productsMessage", result.message);

            await loadProducts();

        } catch (error) {
            toggleModal(deleteModal, false);

            showMessage("productsMessage", error.message, true);

        } finally {
            isDeleting = false;
            selectedDeleteId = null;
            permanentDelete = false;

            $("confirmDeleteProduct").disabled = false;
        }
    };

    async function activateProduct(product, button) {
        if (isSaving || isUploading || isDeleting) return;

        isSaving = true;
        button.disabled = true;

        try {
            const data = Object.fromEntries(
                Object.values(fields).map(key => [
                    key,
                    product[key]
                ])
            );

            data.id = Number(product.id);
            data.is_active = 1;

            const result = await request("PUT", data);

            showMessage("productsMessage", result.message);

            await loadProducts();

        } catch (error) {
            showMessage("productsMessage", error.message, true);
        } finally {
            isSaving = false;
            button.disabled = false;
        }
    }

    table.addEventListener("click", async event => {
        const button = event.target.closest("button[data-action]");

        if (!button || button.disabled) return;

        if (isSaving || isUploading || isDeleting) return;

        const product = products.find(item =>
            Number(item.id) === Number(button.dataset.id)
        );

        if (!product) return;

        switch (button.dataset.action) {
            case "edit":
                openProduct(product);
                break;

            case "deactivate":
                openDelete(product);
                break;

            case "delete":
                openDelete(product, true);
                break;

            case "activate":
                await activateProduct(product, button);
                break;
        }
    });

    $("addProductButton").onclick = () => openProduct();

    ["closeProductModal", "cancelProductButton"].forEach(id => {
        $(id).onclick = closeProduct;
    });

    ["closeDeleteProductModal", "cancelDeleteProduct"].forEach(id => {
        $(id).onclick = closeDelete;
    });

    modal.onclick = event => {
        if (event.target === modal) closeProduct();
    };

    deleteModal.onclick = event => {
        if (event.target === deleteModal) closeDelete();
    };

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") return;

        if (!deleteModal.hidden) closeDelete();
        else if (!modal.hidden) closeProduct();
    });

    $("productSearch").oninput = renderProducts;

    filters.forEach(id => {
        $(id).onchange = renderProducts;
    });

    $("resetProductFilters").onclick = () => {
        $("productSearch").value = "";

        filters.forEach(id => {
            $(id).value = "all";

            $(id).dispatchEvent(new Event("change", {
                bubbles: true
            }));
        });

        renderProducts();
    };

    $("retryProducts").onclick = loadProducts;

    loadProducts();
});