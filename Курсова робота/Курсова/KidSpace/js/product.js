document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const PRODUCT_ID = Number(document.body.dataset.productId);
    const CART_KEY = "kidspaceCart_" + document.body.dataset.userId;
    const $ = id => document.getElementById(id);

    const button = $("addToCartButton");
    const input = $("quantityInput");

    let product = null;
    let quantity = 1;

    const formatPrice = value =>
        Number(value).toLocaleString("uk-UA", {
            maximumFractionDigits: 2
        }) + " грн";

    function setText(id, value) {
        if ($(id)) $(id).textContent = value;
    }

    function getCart() {
        try {
            const cart = JSON.parse(localStorage.getItem(CART_KEY));
            return Array.isArray(cart) ? cart : [];
        } catch {
            return [];
        }
    }

    function updateCartCount() {
        setText("cartCount", getCart().reduce(
            (sum, item) => sum + (Number(item.quantity) || 0), 0
        ));
    }

    function availableQuantity() {
        if (!product) return 0;

        const item = getCart().find(item =>
            Number(item.id) === Number(product.id)
        );

        return Math.max(0, product.stock - (Number(item?.quantity) || 0));
    }

    function showMessage(text, error = false) {
        setText("productMessage", text);
        $("productMessage").classList.toggle("error", error);
    }

    function updateQuantity() {
        const available = availableQuantity();

        quantity = available
            ? Math.max(1, Math.min(quantity, available))
            : 0;

        input.min = available ? 1 : 0;
        input.max = available;
        input.value = quantity;

        $("quantityMinus").disabled = quantity <= 1;
        $("quantityPlus").disabled = quantity >= available;

        button.disabled = available <= 0;

        button.textContent = available > 0
            ? "🛒 Додати до кошика"
            : product.stock > 0
                ? "Увесь запас у кошику"
                : "Немає в наявності";
    }

    function renderImage() {
        const image = $("productImage");
        const emoji = $("productEmoji");

        emoji.textContent = product.emoji || "🎁";

        const fallback = () => {
            image.hidden = true;
            emoji.hidden = false;
        };

        if (!product.image) {
            fallback();
            return;
        }

        image.alt = product.name;
        image.onerror = fallback;

        image.onload = () => {
            image.hidden = false;
            emoji.hidden = true;
        };

        image.src = product.image;
    }

    function renderProduct() {
        const available = product.stock > 0;
        const code = String(product.id).padStart(3, "0");
        const brand = product.brand || "Не зазначено";
        const price = formatPrice(product.price);
        const stockText = available
            ? "Є в наявності"
            : "Немає в наявності";

        const fields = {
            breadcrumbProduct: product.name,
            productName: product.name,
            productCategory: product.category,
            productCode: code,
            productBrand: brand,
            productPrice: price,
            productDescription: product.description ||
                "Докладний опис товару поки не додано.",
            productStock: available ? "✓ " + stockText : stockText,
            characteristicName: product.name,
            characteristicCode: code,
            characteristicCategory: product.category,
            characteristicBrand: brand,
            characteristicPrice: price,
            characteristicStock: product.stock + " шт.",
            characteristicAvailable: stockText
        };

        Object.entries(fields).forEach(([id, value]) => setText(id, value));

        $("productStock").classList.toggle("in-stock", available);
        $("productStock").classList.toggle("out-of-stock", !available);

        document.title = product.name + " — KidSpace";

        renderImage();

        quantity = 1;
        updateQuantity();
    }

    async function loadProduct() {
        $("productLoading").hidden = false;
        $("productContent").hidden = true;
        $("productError").hidden = true;

        try {
            const response = await fetch(
                `${BASE_URL}/api/product.php?id=${PRODUCT_ID}`,
                { cache: "no-store" }
            );

            if (response.status === 401) {
                location.href = `${BASE_URL}/login.php`;
                return;
            }

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Товар не знайдено.");
            }

            product = data.product;
            product.stock = Number(product.stock);
            product.price = Number(product.price);

            renderProduct();

            $("productContent").hidden = false;

        } catch (error) {
            $("productError").hidden = false;
            setText("productErrorMessage", error.message);
        } finally {
            $("productLoading").hidden = true;
        }
    }

    $("quantityMinus").onclick = () => {
        if (quantity > 1) {
            quantity--;
            updateQuantity();
        }
    };

    $("quantityPlus").onclick = () => {
        if (quantity < availableQuantity()) {
            quantity++;
            updateQuantity();
        }
    };

    input.addEventListener("change", () => {
        if (!product) return;

        quantity = Math.floor(Number(input.value)) || 1;
        updateQuantity();
    });

    button.onclick = () => {
        if (!product || quantity <= 0) return;

        const cart = getCart();

        const item = cart.find(item =>
            Number(item.id) === Number(product.id)
        );

        const oldQuantity = Number(item?.quantity) || 0;

        if (oldQuantity + quantity > product.stock) {
            showMessage("Недостатня кількість товару на складі.", true);
            updateQuantity();
            return;
        }

        const data = {
            id: product.id,
            name: product.name,
            category: product.category,
            price: product.price,
            image: product.image,
            emoji: product.emoji,
            stock: product.stock,
            quantity: oldQuantity + quantity
        };

        if (item) Object.assign(item, data);
        else cart.push(data);

        try {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
            updateCartCount();
        } catch {
            showMessage("Не вдалося зберегти товар у кошику.", true);
            return;
        }

        showMessage(`Товар успішно додано до кошика: ${quantity} шт.`);

        button.classList.add("is-added");
        button.textContent = "✓ Додано";
        button.disabled = true;

        setTimeout(() => {
            button.classList.remove("is-added");
            quantity = 1;
            updateQuantity();
        }, 1000);
    };

    window.addEventListener("storage", event => {
        if (event.key === CART_KEY || event.key === null) {
            updateCartCount();
            if (product) updateQuantity();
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
    loadProduct();
});