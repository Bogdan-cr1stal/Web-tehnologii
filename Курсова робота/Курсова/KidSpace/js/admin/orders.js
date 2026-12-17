document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const API_URL = `${BASE_URL}/api/admin/orders.php`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const $ = id => document.getElementById(id);

    const modal = $("orderModal");
    const confirmModal = $("confirmOrderStatusModal");

    let orders = [];
    let currentOrder = null;
    let pendingStatus = "";
    let busy = false;
    let detailRequest = 0;

    const statuses = {
        "Нове": "new",
        "Підтверджено": "processing",
        "Відправлено": "shipped",
        "Виконано": "completed",
        "Скасовано": "cancelled"
    };

    const transitions = {
        "Нове": ["Підтверджено", "Скасовано"],
        "Підтверджено": ["Відправлено", "Скасовано"],
        "Відправлено": ["Виконано"],
        "Виконано": [],
        "Скасовано": []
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

    const formatDate = value => {
        const date = new Date(String(value).replace(" ", "T"));

        return Number.isNaN(date.getTime())
            ? "—"
            : date.toLocaleString("uk-UA");
    };

    const orderNumber = order =>
        order.number || `KS-${String(order.id ?? order.order_id).padStart(6, "0")}`;

    const statusBadge = status => `
        <span class="admin-status ${statuses[status] || ""}">
            ${escapeHtml(status)}
        </span>
    `;

    function showMessage(id, text, error = false) {
        const element = $(id);

        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle("error", error);
    }

    async function request(method = "GET", data = null, id = null) {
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

        const response = await fetch(
            id ? `${API_URL}?id=${Number(id)}` : API_URL,
            options
        );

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
        const fields = {
            totalOrders: stats.total,
            newOrders: stats.new_orders,
            confirmedOrders: stats.confirmed,
            shippedOrders: stats.shipped,
            completedOrders: stats.completed,
            cancelledOrders: stats.cancelled,
            ordersTotalAmount: formatPrice(stats.total_amount)
        };

        Object.entries(fields).forEach(([id, value]) => {
            $(id).textContent = value ?? 0;
        });
    }

    function getFilteredOrders() {
        const search = $("orderSearch").value.trim().toLowerCase();
        const status = $("orderStatusFilter").value;
        const delivery = $("orderDeliveryFilter").value;
        const sort = $("orderSort").value;

        const items = orders.filter(order => {
            const text = [
                orderNumber(order),
                order.full_name,
                order.phone,
                order.email,
                order.city
            ].join(" ").toLowerCase();

            return text.includes(search) &&
                (status === "all" || order.status === status) &&
                (delivery === "all" || order.delivery_service === delivery);
        });

        const sorts = {
            newest: (a, b) => b.id - a.id,
            oldest: (a, b) => a.id - b.id,
            price_desc: (a, b) => b.total - a.total,
            price_asc: (a, b) => a.total - b.total
        };

        return items.sort(sorts[sort] || sorts.newest);
    }

    function renderOrders() {
        const items = getFilteredOrders();

        $("ordersResultsCount").textContent =
            `Знайдено замовлень: ${items.length}`;

        $("ordersTableBody").innerHTML = items.length
            ? items.map(order => `
                <tr>
                    <td><strong>${escapeHtml(orderNumber(order))}</strong></td>

                    <td>
                        <strong>${escapeHtml(order.full_name)}</strong>
                        <div>${escapeHtml(order.phone)}</div>
                    </td>

                    <td>${escapeHtml(formatDate(order.created_at))}</td>

                    <td>
                        ${escapeHtml(order.delivery_service)}
                        <div>${escapeHtml(order.city)}</div>
                    </td>

                    <td>${Number(order.total_quantity || 0)} шт.</td>
                    <td class="admin-price">${formatPrice(order.total)}</td>
                    <td>${statusBadge(order.status)}</td>

                    <td>
                        <button type="button"
                                class="admin-button secondary small"
                                data-id="${Number(order.id)}">
                            Переглянути
                        </button>
                    </td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="8" class="admin-table-empty">
                        Замовлень не знайдено.
                    </td>
                </tr>
            `;
    }

    async function loadOrders() {
        $("ordersLoading").hidden = false;
        $("ordersError").hidden = true;
        $("ordersContent").hidden = true;

        try {
            const { data } = await request();

            orders = data.orders;

            renderStatistics(data.statistics);
            renderOrders();

            $("ordersContent").hidden = false;

        } catch (error) {
            $("ordersError").hidden = false;
            $("ordersErrorMessage").textContent = error.message;
        } finally {
            $("ordersLoading").hidden = true;
        }
    }

    function toggleModal(element, open) {
        element.hidden = !open;

        document.body.classList.toggle(
            "modal-open",
            !modal.hidden || !confirmModal.hidden
        );
    }

    function renderTimeline(status) {
        const steps = [
            "Нове",
            "Підтверджено",
            "Відправлено",
            "Виконано"
        ];

        if (status === "Скасовано") {
            $("orderTimeline").innerHTML = statusBadge(status);
            return;
        }

        const current = steps.indexOf(status);

        $("orderTimeline").innerHTML = steps.map((step, index) => `
            <div class="admin-order-step
                        ${index < current ? "completed" : ""}
                        ${index === current ? "active" : ""}">
                <span>${index < current ? "✓" : index + 1}</span>
                <strong>${step}</strong>
            </div>
        `).join("");
    }

    function renderItems(items) {
        $("orderItemsBody").innerHTML = items.length
            ? items.map(item => `
                <tr>
                    <td>
                        <div class="admin-table-product">
                            <div class="admin-product-image">

                                ${item.image_url ? `
                                    <img src="${escapeHtml(item.image_url)}"
                                         alt="${escapeHtml(item.name)}">
                                ` : ""}

                                <span ${item.image_url ? "hidden" : ""}>
                                    ${escapeHtml(item.emoji || "🎁")}
                                </span>
                            </div>

                            <strong>${escapeHtml(item.name)}</strong>
                        </div>
                    </td>

                    <td>${formatPrice(item.price)}</td>
                    <td>${Number(item.quantity)} шт.</td>

                    <td class="admin-price">
                        ${formatPrice(item.subtotal ?? item.price * item.quantity)}
                    </td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="4" class="admin-table-empty">
                        Товари відсутні.
                    </td>
                </tr>
            `;

        $("orderItemsBody").querySelectorAll("img").forEach(img => {
            const fallback = () => {
                img.hidden = true;
                img.parentElement.querySelector("span").hidden = false;
            };

            img.onerror = fallback;

            if (img.complete && !img.naturalWidth) fallback();
        });
    }

    function renderStatusOptions(status) {
        const select = $("newOrderStatus");
        const allowed = transitions[status] || [];

        select.replaceChildren(new Option("Оберіть статус", ""));

        allowed.forEach(value => {
            select.add(new Option(value, value));
        });

        select.disabled = !allowed.length;
        $("saveOrderStatus").disabled = !allowed.length;

        $("orderStatusDescription").textContent = allowed.length
            ? "Оберіть наступний статус замовлення."
            : "Замовлення завершене. Зміна статусу недоступна.";

        select.dispatchEvent(new Event("change", { bubbles: true }));

        showMessage("orderStatusMessage", "");
    }

    function renderDetails(order) {
        const fields = {
            detailOrderNumber: orderNumber(order),
            detailOrderDate: formatDate(order.created_at),
            detailFullName: order.full_name,
            detailPhone: order.phone,
            detailEmail: order.email,
            detailUserId: order.user_id,
            detailCity: order.city,
            detailDeliveryService: order.delivery_service,
            detailBranch: order.branch,
            detailDeliveryPrice: Number(order.total) >= 1500
                ? "Безкоштовна"
                : "За тарифами перевізника",
            detailComment: order.comment || "Коментар відсутній.",
            detailOrderTotal: formatPrice(order.total)
        };

        Object.entries(fields).forEach(([id, value]) => {
            $(id).textContent = value ?? "—";
        });

        $("detailOrderStatus").innerHTML = statusBadge(order.status);

        renderTimeline(order.status);
        renderItems(order.items || []);
        renderStatusOptions(order.status);
    }

    async function openOrder(id) {
        if (busy) return;

        const requestId = ++detailRequest;

        currentOrder = null;

        $("orderDetailsLoading").hidden = false;
        $("orderDetailsContent").hidden = true;

        showMessage("orderDetailsError", "");

        toggleModal(modal, true);

        try {
            const { data } = await request("GET", null, id);

            if (requestId !== detailRequest) return;

            currentOrder = data.order;

            renderDetails(currentOrder);

            $("orderDetailsContent").hidden = false;

        } catch (error) {
            if (requestId === detailRequest) {
                showMessage("orderDetailsError", error.message, true);
            }
        } finally {
            if (requestId === detailRequest) {
                $("orderDetailsLoading").hidden = true;
            }
        }
    }

    function closeOrder() {
        if (busy) return;

        detailRequest++;
        currentOrder = null;

        toggleModal(modal, false);
    }

    function closeConfirmation() {
        if (busy) return;

        pendingStatus = "";

        toggleModal(confirmModal, false);
    }

    $("orderStatusForm").addEventListener("submit", event => {
        event.preventDefault();

        if (busy || !currentOrder) return;

        const status = $("newOrderStatus").value;

        if (!(transitions[currentOrder.status] || []).includes(status)) {
            showMessage("orderStatusMessage", "Оберіть допустимий статус.", true);
            return;
        }

        pendingStatus = status;

        $("confirmOrderStatusText").textContent =
            `Змінити статус на «${status}»?`;

        $("confirmOrderStatusWarning").textContent =
            status === "Скасовано"
                ? "Товари замовлення будуть повернуті на склад."
                : "Статус замовлення буде оновлено.";

        toggleModal(confirmModal, true);
    });

    $("confirmOrderStatus").onclick = async () => {
        if (busy || !currentOrder || !pendingStatus) return;

        const id = Number(currentOrder.id ?? currentOrder.order_id);

        busy = true;
        $("confirmOrderStatus").disabled = true;

        let updated = false;

        try {
            const result = await request("PUT", {
                id,
                status: pendingStatus
            });

            updated = true;

            toggleModal(confirmModal, false);

            showMessage("ordersMessage", result.message);

            await loadOrders();

        } catch (error) {
            toggleModal(confirmModal, false);
            showMessage("orderStatusMessage", error.message, true);
        } finally {
            busy = false;
            pendingStatus = "";

            $("confirmOrderStatus").disabled = false;
        }

        if (updated) await openOrder(id);
    };

    $("ordersTableBody").onclick = event => {
        const button = event.target.closest("button[data-id]");

        if (button) openOrder(Number(button.dataset.id));
    };

    ["closeOrderModal", "closeOrderDetails"].forEach(id => {
        $(id).onclick = closeOrder;
    });

    ["closeConfirmOrderStatus", "cancelOrderStatus"].forEach(id => {
        $(id).onclick = closeConfirmation;
    });

    modal.onclick = event => {
        if (event.target === modal) closeOrder();
    };

    confirmModal.onclick = event => {
        if (event.target === confirmModal) closeConfirmation();
    };

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") return;

        if (!confirmModal.hidden) closeConfirmation();
        else if (!modal.hidden) closeOrder();
    });

    $("orderSearch").oninput = renderOrders;

    const filters = {
        orderStatusFilter: "all",
        orderDeliveryFilter: "all",
        orderSort: "newest"
    };

    Object.keys(filters).forEach(id => {
        $(id).onchange = renderOrders;
    });

    $("resetOrderFilters").onclick = () => {
        $("orderSearch").value = "";

        Object.entries(filters).forEach(([id, value]) => {
            $(id).value = value;
            $(id).dispatchEvent(new Event("change", { bubbles: true }));
        });

        renderOrders();
    };

    $("refreshOrders").onclick = loadOrders;
    $("retryOrders").onclick = loadOrders;

    loadOrders();
});