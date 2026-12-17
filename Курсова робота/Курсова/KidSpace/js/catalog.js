document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const CART_KEY = "kidspaceCart_" + document.body.dataset.userId;
    const $ = id => document.getElementById(id);

    const grid = $("productGrid");
    const search = $("searchInput");
    const sortOptions = [...document.querySelectorAll(".sort-option")];

    let products = [];
    let currentSort = "default";

    const normalize = value => String(value || "")
        .replace(/[’ʼ`´]/g, "'")
        .replace(/\s+/g, " ")
        .trim()
        .toLowerCase();

    const escapeHtml = value => String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

    const formatPrice = value =>
        Number(value).toLocaleString("uk-UA", {
            maximumFractionDigits: 2
        }) + " грн";

    function getCart() {
        try {
            const cart = JSON.parse(localStorage.getItem(CART_KEY));
            return Array.isArray(cart) ? cart : [];
        } catch {
            return [];
        }
    }

    function updateCartCount() {
        $("cartCount").textContent = getCart().reduce(
            (sum, item) => sum + (Number(item.quantity) || 0), 0
        );
    }

    function addToCart(product) {
        const cart = getCart();
        const item = cart.find(item => Number(item.id) === Number(product.id));
        const quantity = Number(item?.quantity) || 0;

        if (quantity >= product.stock) return false;

        const data = {
            id: product.id,
            name: product.name,
            category: product.category,
            price: product.price,
            image: product.image,
            emoji: product.emoji,
            stock: product.stock,
            quantity: quantity + 1
        };

        if (item) Object.assign(item, data);
        else cart.push(data);

        localStorage.setItem(CART_KEY, JSON.stringify(cart));
        updateCartCount();

        return true;
    }

    async function fetchData(endpoint) {
        const response = await fetch(`${BASE_URL}/api/${endpoint}`, {
            cache: "no-store"
        });

        if (response.status === 401) {
            location.href = `${BASE_URL}/login.php`;
            throw new Error("Необхідно авторизуватися.");
        }

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Помилка завантаження.");
        }

        return data;
    }

    function renderFilters(id, name, title, items) {
        $(id).innerHTML = `
            <label class="filter-option">
                <input type="radio" name="${name}" value="all" checked>
                <span>${title}</span>
            </label>

            ${items.map(item => `
                <label class="filter-option">
                    <input type="radio" name="${name}"
                           value="${escapeHtml(item)}">
                    <span>${escapeHtml(item)}</span>
                </label>
            `).join("")}
        `;
    }

    async function loadCatalog() {
        $("catalogLoading").hidden = false;
        $("catalogError").hidden = true;
        $("noProducts").hidden = true;
        grid.hidden = true;

        $("productsCount").textContent = "Завантаження...";

        try {
            const [productData, categoryData] = await Promise.all([
                fetchData("products.php"),
                fetchData("categories.php")
            ]);

            products = productData.products;

            const categories = categoryData.categories.map(item => item.name);

            const brands = [...new Set(
                products.map(item => item.brand).filter(Boolean)
            )].sort((a, b) => a.localeCompare(b, "uk"));

            renderFilters("categoryFilters", "category", "Усі товари", categories);
            renderFilters("brandFilters", "brand", "Усі бренди", brands);

            const category = new URLSearchParams(location.search).get("category");

            document.querySelectorAll('input[name="category"]').forEach(input => {
                if (category && normalize(input.value) === normalize(category)) {
                    input.checked = true;
                }
            });

            filterProducts();

        } catch (error) {
            $("catalogError").hidden = false;
            $("catalogErrorMessage").textContent = error.message;
            $("productsCount").textContent = "Помилка";
        } finally {
            $("catalogLoading").hidden = true;
        }
    }

    function createProductCard(product) {
        const available = product.stock > 0;
        const id = Number(product.id);

        const colors = [
            "blue", "pink", "purple", "blue", "pink",
            "green", "blue", "pink", "green", "yellow",
            "purple", "blue", "orange"
        ];

        const color = colors[product.category_id] || "blue";

        return `
            <article class="product-card" data-id="${id}">
                <a href="${BASE_URL}/product.php?id=${id}"
                   class="product-picture picture-${color}">

                    ${product.image ? `
                        <img class="product-image"
                             src="${escapeHtml(product.image)}"
                             alt="${escapeHtml(product.name)}"
                             loading="lazy">
                    ` : ""}

                    <span class="product-emoji" ${product.image ? "hidden" : ""}>
                        ${escapeHtml(product.emoji || "🎁")}
                    </span>

                    ${available ? "" :
                        '<small class="product-badge">Немає в наявності</small>'}
                </a>

                <div class="product-info">
                    <span class="product-category">
                        ${escapeHtml(product.category)}
                    </span>

                    <h3>
                        <a class="product-title-link"
                           href="${BASE_URL}/product.php?id=${id}">
                            ${escapeHtml(product.name)}
                        </a>
                    </h3>

                    ${product.brand ? `
                        <span class="product-brand">
                            ${escapeHtml(product.brand)}
                        </span>
                    ` : ""}

                    <span class="product-stock ${available ? "in-stock" : "out-of-stock"}">
                        ${available ? "Є в наявності" : "Немає в наявності"}
                    </span>

                    <div class="product-bottom">
                        <strong>${formatPrice(product.price)}</strong>

                        <button class="product-add" type="button"
                                data-id="${id}" ${available ? "" : "disabled"}>
                            ${available ? "До кошика" : "Недоступно"}
                        </button>
                    </div>
                </div>
            </article>
        `;
    }

    function renderProducts(items) {
        const count = items.length;
        const last = count % 10;
        const tens = count % 100;

        const word = tens >= 11 && tens <= 14
            ? "товарів"
            : last === 1 ? "товар"
            : last >= 2 && last <= 4 ? "товари" : "товарів";

        $("productsCount").textContent = `${count} ${word}`;

        grid.innerHTML = items.map(createProductCard).join("");
        grid.hidden = !count;
        $("noProducts").hidden = !!count;

        grid.querySelectorAll(".product-image").forEach(img => {
            const fallback = () => {
                img.hidden = true;
                img.parentElement.querySelector(".product-emoji").hidden = false;
            };

            img.addEventListener("error", fallback);

            if (img.complete && !img.naturalWidth) fallback();
        });
    }

    function filterProducts() {
        const text = normalize(search.value);

        const selected = name => normalize(
            document.querySelector(`input[name="${name}"]:checked`)?.value || "all"
        );

        const category = selected("category");
        const brand = selected("brand");

        const items = products.filter(product =>
            normalize(product.name).includes(text) &&
            (category === "all" || normalize(product.category) === category) &&
            (brand === "all" || normalize(product.brand) === brand)
        );

        const sorts = {
            low: (a, b) => a.price - b.price,
            high: (a, b) => b.price - a.price,
            name: (a, b) => a.name.localeCompare(b.name, "uk"),
            default: (a, b) => a.id - b.id
        };

        items.sort(sorts[currentSort] || sorts.default);

        $("searchClear").hidden = !search.value;

        renderProducts(items);
    }

    function toggleSort(open) {
        $("sortControl").classList.toggle("is-open", open);
        $("sortMenu").hidden = !open;
        $("sortTrigger").setAttribute("aria-expanded", String(open));
    }

    function selectSort(option) {
        currentSort = option.dataset.value;

        $("sortControl").dataset.value = currentSort;
        $("sortCurrent").textContent = option.textContent.trim();

        sortOptions.forEach(item => {
            const selected = item === option;

            item.classList.toggle("is-selected", selected);
            item.setAttribute("aria-selected", String(selected));
        });

        toggleSort(false);
        filterProducts();
    }

    search.addEventListener("input", filterProducts);

    $("searchClear").onclick = () => {
        search.value = "";
        filterProducts();
        search.focus();
    };

    $("categoryFilters").onchange = filterProducts;
    $("brandFilters").onchange = filterProducts;

    $("sortTrigger").onclick = () =>
        toggleSort($("sortMenu").hidden);

    sortOptions.forEach(option => {
        option.onclick = () => selectSort(option);

        option.onkeydown = event => {
            if (["Enter", " "].includes(event.key)) {
                event.preventDefault();
                selectSort(option);
            }
        };
    });

    document.addEventListener("click", event => {
        if (!$("sortControl").contains(event.target)) toggleSort(false);
    });

    $("resetFilters").onclick = () => {
        search.value = "";

        ["category", "brand"].forEach(name => {
            const input = document.querySelector(
                `input[name="${name}"][value="all"]`
            );

            if (input) input.checked = true;
        });

        const option = sortOptions.find(item => item.dataset.value === "default");

        if (option) selectSort(option);
        else {
            currentSort = "default";
            filterProducts();
        }
    };

    grid.addEventListener("click", event => {
        const button = event.target.closest(".product-add");

        if (!button || button.disabled) return;

        const product = products.find(item =>
            Number(item.id) === Number(button.dataset.id)
        );

        if (!product) return;

        let added = false;

        try {
            added = addToCart(product);
            button.textContent = added ? "✓ Додано" : "Ліміт";
        } catch {
            button.textContent = "Помилка";
        }

        button.classList.toggle("is-added", added);
        button.disabled = true;

        setTimeout(() => {
            button.textContent = "До кошика";
            button.classList.remove("is-added");
            button.disabled = false;
        }, 1000);
    });

    $("menuToggle").onclick = () => {
        const open = $("navigation").classList.toggle("show");

        $("menuToggle").setAttribute("aria-expanded", String(open));
    };

    $("navigation").querySelectorAll("a").forEach(link => {
        link.onclick = () => {
            $("navigation").classList.remove("show");
            $("menuToggle").setAttribute("aria-expanded", "false");
        };
    });

    $("retryCatalog").onclick = loadCatalog;

    updateCartCount();
    loadCatalog();
});