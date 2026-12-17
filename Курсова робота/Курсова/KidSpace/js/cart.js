document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const CART_KEY = "kidspaceCart_" + document.body.dataset.userId;
    const $ = id => document.getElementById(id);
    const content = $("cartContent");

    const formatPrice = value =>
        Number(value).toLocaleString("uk-UA", {
            maximumFractionDigits: 2
        }) + " грн";

    const escapeHtml = value => String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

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

    function saveCart(cart) {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
        updateCartCount();
    }

    function showMessage(message, error = false) {
        $("cartMessage").textContent = message;
        $("cartMessage").classList.toggle("error", error);
    }

    function synchronizeCart(products) {
        const oldCart = getCart();
        const cart = [];

        let changed = false;

        oldCart.forEach(item => {
            const product = products.find(product =>
                Number(product.id) === Number(item.id)
            );

            if (!product || Number(product.stock) <= 0) {
                changed = true;
                return;
            }

            const stock = Number(product.stock);
            const price = Number(product.price);
            const oldQuantity = Number(item.quantity);

            const quantity = Math.min(
                stock,
                Math.max(1, Math.floor(oldQuantity) || 1)
            );

            const existing = cart.find(item =>
                Number(item.id) === Number(product.id)
            );

            if (existing) {
                existing.quantity = Math.min(
                    existing.quantity + quantity, stock
                );

                changed = true;
                return;
            }

            if (quantity !== oldQuantity || price !== Number(item.price)) {
                changed = true;
            }

            cart.push({
                id: Number(product.id),
                name: product.name,
                category: product.category,
                price,
                image: product.image,
                emoji: product.emoji,
                stock,
                quantity
            });
        });

        saveCart(cart);

        if (changed) {
            showMessage("Кошик оновлено відповідно до актуальних цін та залишків.");
        }
    }

    async function loadCart() {
        $("cartLoading").hidden = false;
        $("cartError").hidden = true;
        $("cartWrapper").hidden = true;

        try {
            const response = await fetch(`${BASE_URL}/api/products.php`, {
                cache: "no-store"
            });

            if (response.status === 401) {
                location.href = `${BASE_URL}/login.php`;
                return;
            }

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Помилка отримання товарів.");
            }

            synchronizeCart(data.products);
            renderCart();

            $("cartWrapper").hidden = false;

        } catch (error) {
            $("cartError").hidden = false;
            $("cartErrorMessage").textContent = error.message;
        } finally {
            $("cartLoading").hidden = true;
        }
    }

    function renderCart() {
        const cart = getCart();

        updateCartCount();

        if (!cart.length) {
            content.innerHTML = `
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h2>Ваш кошик поки порожній</h2>
                    <p>Саме час знайти щось цікаве!</p>
                    <a href="${BASE_URL}/catalog.php">Перейти до каталогу</a>
                </div>
            `;

            return;
        }

        let total = 0;
        let totalQuantity = 0;

        const rows = cart.map(item => {
            const id = Number(item.id);
            const quantity = Number(item.quantity);
            const itemTotal = Math.round(item.price * 100) * quantity;

            total += itemTotal;
            totalQuantity += quantity;

            return `
                <tr>
                    <td>
                        <div class="cart-product">
                            <a href="${BASE_URL}/product.php?id=${id}"
                               class="cart-product-picture">

                                ${item.image ? `
                                    <img class="cart-product-image"
                                         src="${escapeHtml(item.image)}"
                                         alt="${escapeHtml(item.name)}">
                                ` : ""}

                                <span class="cart-emoji"
                                      ${item.image ? "hidden" : ""}>
                                    ${escapeHtml(item.emoji || "🎁")}
                                </span>
                            </a>

                            <div class="cart-product-info">
                                <a href="${BASE_URL}/product.php?id=${id}">
                                    ${escapeHtml(item.name)}
                                </a>

                                <small>${escapeHtml(item.category)}</small>

                                <small class="cart-stock">
                                    На складі: ${Number(item.stock)} шт.
                                </small>
                            </div>
                        </div>
                    </td>

                    <td>${formatPrice(item.price)}</td>

                    <td>
                        <div class="quantity-controls">
                            <button type="button" data-action="decrease"
                                    data-id="${id}"
                                    aria-label="Зменшити кількість"
                                    ${quantity <= 1 ? "disabled" : ""}>
                                −
                            </button>

                            <span>${quantity}</span>

                            <button type="button" data-action="increase"
                                    data-id="${id}"
                                    aria-label="Збільшити кількість"
                                    ${quantity >= item.stock ? "disabled" : ""}>
                                +
                            </button>
                        </div>
                    </td>

                    <td class="cart-item-total">
                        ${formatPrice(itemTotal / 100)}
                    </td>

                    <td>
                        <button type="button" class="remove-button"
                                data-action="remove" data-id="${id}"
                                aria-label="Видалити товар">
                            ✕
                        </button>
                    </td>
                </tr>
            `;
        }).join("");

        content.innerHTML = `
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th>Ціна</th>
                        <th>Кількість</th>
                        <th>Сума</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>${rows}</tbody>
            </table>

            <div class="cart-summary">
                <div>
                    <span>Товарів у кошику:</span>
                    <strong>${totalQuantity}</strong>
                </div>

                <div class="cart-total">
                    <span>Разом:</span>
                    <span>${formatPrice(total / 100)}</span>
                </div>

                <button type="button" class="checkout-button" id="checkoutButton">
                    Оформити замовлення
                </button>

                <button type="button" class="clear-cart-button" id="clearCartButton">
                    Очистити кошик
                </button>
            </div>
        `;

        content.querySelectorAll(".cart-product-image").forEach(img => {
            const fallback = () => {
                img.hidden = true;
                img.parentElement.querySelector(".cart-emoji").hidden = false;
            };

            img.addEventListener("error", fallback);

            if (img.complete && !img.naturalWidth) fallback();
        });
    }

    content.addEventListener("click", event => {
        const button = event.target.closest("button");

        if (!button || button.disabled) return;

        const cart = getCart();

        if (button.id === "checkoutButton") {
            if (cart.length) location.href = `${BASE_URL}/checkout.php`;
            return;
        }

        try {
            if (button.id === "clearCartButton") {
                if (confirm("Очистити весь кошик?")) {
                    saveCart([]);
                    renderCart();
                    showMessage("Кошик очищено.");
                }

                return;
            }

            const index = cart.findIndex(item =>
                Number(item.id) === Number(button.dataset.id)
            );

            if (index < 0) return;

            const item = cart[index];

            switch (button.dataset.action) {
                case "increase":
                    if (item.quantity >= item.stock) {
                        showMessage("Недостатньо товару на складі.", true);
                        return;
                    }

                    item.quantity++;
                    break;

                case "decrease":
                    if (item.quantity > 1) item.quantity--;
                    break;

                case "remove":
                    cart.splice(index, 1);
                    showMessage("Товар видалено з кошика.");
                    break;

                default:
                    return;
            }

            saveCart(cart);
            renderCart();

        } catch {
            showMessage("Не вдалося зберегти зміни кошика.", true);
        }
    });

    $("retryCart").onclick = loadCart;

    window.addEventListener("storage", event => {
        if (event.key === CART_KEY || event.key === null) {
            updateCartCount();
            loadCart();
        }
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

    updateCartCount();
    loadCart();
});