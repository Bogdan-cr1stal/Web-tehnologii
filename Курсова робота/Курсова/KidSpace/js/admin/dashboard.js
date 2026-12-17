document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";

    const $ = id => document.getElementById(id);

    const formatNumber = value =>
        Number(value || 0).toLocaleString("uk-UA");

    const formatPrice = value =>
        formatNumber(value) + " грн";

    const escapeHtml = value =>
        String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");

    function formatDate(value) {
        const date = new Date(String(value).replace(" ", "T"));

        return Number.isNaN(date.getTime())
            ? String(value ?? "")
            : date.toLocaleString("uk-UA");
    }

    function renderStatistics(stats) {
        const values = {
            statProducts: stats.products,
            statCategories: stats.categories,
            statUsers: stats.users,
            statOrders: stats.orders,
            statNewOrders: stats.new_orders
        };

        Object.entries(values).forEach(([id, value]) => {
            $(id).textContent = formatNumber(value);
        });

        $("statTotalAmount").textContent =
            formatPrice(stats.total_amount);
    }

    function renderRecentOrders(orders) {
        const statuses = {
            "Нове": "new",
            "Підтверджено": "processing",
            "Відправлено": "shipped",
            "Виконано": "completed",
            "Скасовано": "cancelled"
        };

        $("recentOrdersBody").innerHTML = orders.length
            ? orders.map(order => `
                <tr>
                    <td>
                        <strong>
                            KS-${String(Number(order.order_id)).padStart(6, "0")}
                        </strong>
                    </td>
                    <td>${escapeHtml(order.full_name)}</td>
                    <td>${escapeHtml(order.city)}</td>
                    <td class="admin-price">
                        ${formatPrice(order.total)}
                    </td>
                    <td>
                        <span class="admin-status ${statuses[order.status] || ""}">
                            ${escapeHtml(order.status)}
                        </span>
                    </td>
                    <td>${escapeHtml(formatDate(order.created_at))}</td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="6" class="admin-table-empty">
                        Замовлень поки немає.
                    </td>
                </tr>
            `;
    }

    function renderLowStock(products) {
        $("lowStockBody").innerHTML = products.length
            ? products.map(product => `
                <tr>
                    <td>${Number(product.product_id)}</td>
                    <td>${escapeHtml(product.name)}</td>
                    <td>${escapeHtml(product.category)}</td>
                    <td><strong>${Number(product.stock)}</strong></td>
                    <td>
                        <span class="admin-status ${
                            Number(product.stock) === 0
                                ? "cancelled"
                                : "processing"
                        }">
                            ${
                                Number(product.stock) === 0
                                    ? "Відсутній"
                                    : "Малий залишок"
                            }
                        </span>
                    </td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="5" class="admin-table-empty">
                        Усі активні товари мають достатній залишок.
                    </td>
                </tr>
            `;
    }

    async function loadDashboard() {
        $("dashboardLoading").hidden = false;
        $("dashboardError").hidden = true;
        $("dashboardContent").hidden = true;

        try {
            const response = await fetch(
                BASE_URL + "/api/admin/dashboard.php",
                { cache: "no-store" }
            );

            if (response.status === 401) {
                location.href = BASE_URL + "/login.php";
                return;
            }

            if (response.status === 403) {
                location.href = BASE_URL + "/index.php";
                return;
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Помилка завантаження."
                );
            }

            renderStatistics(result.data.statistics);
            renderRecentOrders(result.data.recent_orders);
            renderLowStock(result.data.low_stock_products);

            $("dashboardContent").hidden = false;

        } catch (error) {
            $("dashboardError").hidden = false;
            $("dashboardErrorMessage").textContent = error.message;

        } finally {
            $("dashboardLoading").hidden = true;
        }
    }

    $("retryDashboard").addEventListener("click", loadDashboard);

    loadDashboard();
});