document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const CART_KEY = "kidspaceCart_" + document.body.dataset.userId;
    const FREE_SHIPPING = 1500;
    const $ = id => document.getElementById(id);

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const form = $("checkoutForm");
    const submit = $("checkoutSubmit");

    let cart = [];
    let isSubmitting = false;
    let orderCompleted = false;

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

    function setText(id, value) {
        if ($(id)) $(id).textContent = value;
    }

    function getCart() {
        try {
            const data = JSON.parse(localStorage.getItem(CART_KEY));
            return Array.isArray(data) ? data : [];
        } catch {
            return [];
        }
    }

    function updateCartCount() {
        setText("cartCount", getCart().reduce(
            (sum, item) => sum + (Number(item.quantity) || 0), 0
        ));
    }

    function saveCart() {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
        updateCartCount();
    }

    function showMessage(message, error = false) {
        setText("checkoutFormMessage", message);
        $("checkoutFormMessage").classList.toggle("error", error);
    }

    function showSection(id) {
        [
            "checkoutLoading",
            "checkoutError",
            "checkoutEmpty",
            "checkoutForm",
            "checkoutSuccess"
        ].forEach(section => {
            $(section).hidden = section !== id;
        });
    }

    function synchronizeCart(products) {
        const updated = [];
        let changed = false;

        cart.forEach(item => {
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

            const existing = updated.find(item =>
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

            updated.push({
                id: Number(product.id),
                name: product.name,
                category: product.category,
                image: product.image,
                emoji: product.emoji,
                price,
                stock,
                quantity
            });
        });

        cart = updated;
        saveCart();

        if (changed) {
            showMessage(
                "Ціни або залишки товарів оновлено. Перевірте замовлення."
            );
        }
    }

    async function loadCheckout() {
        if (orderCompleted || isSubmitting) return;

        cart = getCart();

        if (!cart.length) {
            showSection("checkoutEmpty");
            return;
        }

        showSection("checkoutLoading");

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

            if (!cart.length) {
                showSection("checkoutEmpty");
                return;
            }

            renderCheckout();
            showSection("checkoutForm");

        } catch (error) {
            setText("checkoutErrorMessage", error.message);
            showSection("checkoutError");
        }
    }

    function renderCheckout() {
        let total = 0;
        let quantity = 0;

        $("checkoutProducts").innerHTML = cart.map(item => {
            const itemTotal = Math.round(item.price * 100) * item.quantity;

            total += itemTotal;
            quantity += item.quantity;

            return `
                <div class="checkout-product">
                    <div class="checkout-product-picture">

                        ${item.image ? `
                            <img src="${escapeHtml(item.image)}"
                                 alt="${escapeHtml(item.name)}">
                        ` : ""}

                        <span class="checkout-product-emoji"
                              ${item.image ? "hidden" : ""}>
                            ${escapeHtml(item.emoji || "🎁")}
                        </span>
                    </div>

                    <div class="checkout-product-info">
                        <strong>${escapeHtml(item.name)}</strong>

                        <small>
                            ${item.quantity} шт. × ${formatPrice(item.price)}
                        </small>
                    </div>

                    <strong class="checkout-product-price">
                        ${formatPrice(itemTotal / 100)}
                    </strong>
                </div>
            `;
        }).join("");

        $("checkoutProducts").querySelectorAll("img").forEach(img => {
            const fallback = () => {
                img.hidden = true;
                img.parentElement.querySelector(
                    ".checkout-product-emoji"
                ).hidden = false;
            };

            img.addEventListener("error", fallback);

            if (img.complete && !img.naturalWidth) fallback();
        });

        const subtotal = total / 100;
        const freeShipping = subtotal >= FREE_SHIPPING;

        setText("checkoutQuantity", quantity + " шт.");
        setText("checkoutSubtotal", formatPrice(subtotal));
        setText("checkoutTotal", formatPrice(subtotal));

        setText(
            "checkoutShipping",
            freeShipping ? "Безкоштовна" : "За тарифами перевізника"
        );

        $("checkoutShipping").classList.toggle("free-shipping", freeShipping);

        setText(
            "shippingMessage",
            freeShipping
                ? "Ваше замовлення має безкоштовну доставку!"
                : `До безкоштовної доставки залишилося ${
                    formatPrice(FREE_SHIPPING - subtotal)
                }. Доставка оплачується окремо.`
        );
    }

    function getFormData() {
        const fields = new FormData(form);

        const data = Object.fromEntries(
            [
                "fullName",
                "phone",
                "email",
                "city",
                "deliveryService",
                "branch",
                "comment"
            ].map(name => [
                name,
                String(fields.get(name) || "").trim()
            ])
        );

        data.items = cart.map(item => ({
            id: item.id,
            quantity: item.quantity
        }));

        return data;
    }

    function validateForm(data) {
        const phone = data.phone.replace(/\D/g, "");

        const rules = [
            [data.fullName.length >= 3, "Введіть коректне ПІБ."],

            [
                /^(380\d{9}|0\d{9})$/.test(phone),
                "Введіть коректний номер телефону."
            ],

            [
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email),
                "Введіть коректну електронну пошту."
            ],

            [data.city, "Введіть населений пункт."],
            [data.deliveryService, "Оберіть службу доставки."],
            [data.branch, "Введіть номер або адресу відділення."],
            [data.items.length, "Ваш кошик порожній."]
        ];

        const invalid = rules.find(([valid]) => !valid);

        if (invalid) {
            showMessage(invalid[1], true);
            return false;
        }

        return true;
    }

    function showSuccess(order) {
        orderCompleted = true;

        const fields = {
            successOrderNumber: order.number,
            successCustomer: order.fullName,
            successCity: order.city,
            successDelivery: order.deliveryService,
            successBranch: order.branch,
            successTotal: formatPrice(order.total),
            successStatus: order.status
        };

        Object.entries(fields).forEach(([id, value]) => setText(id, value));

        cart = [];

        try {
            localStorage.removeItem(CART_KEY);
        } catch {
            alert("Замовлення створено, але не вдалося очистити кошик.");
        }

        setText("cartCount", "0");

        showSection("checkoutSuccess");

        $("checkoutBack").hidden = true;

        document.title = `Замовлення ${order.number} — KidSpace`;

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    }

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (isSubmitting || orderCompleted) return;

        showMessage("");

        const data = getFormData();

        if (!validateForm(data)) return;

        isSubmitting = true;
        submit.disabled = true;
        submit.textContent = "Оформлення замовлення...";

        try {
            const response = await fetch(`${BASE_URL}/api/orders.php`, {
                method: "POST",

                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },

                body: JSON.stringify(data)
            });

            if (response.status === 401) {
                location.href = `${BASE_URL}/login.php`;
                return;
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Не вдалося оформити замовлення."
                );
            }

            showSuccess(result.order);

        } catch (error) {
            showMessage(error.message, true);
        } finally {
            isSubmitting = false;

            if (!orderCompleted) {
                submit.disabled = false;
                submit.textContent = "Підтвердити замовлення";
            }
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
    loadCheckout();
});