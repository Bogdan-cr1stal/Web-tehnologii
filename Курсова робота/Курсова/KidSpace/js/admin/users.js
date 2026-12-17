document.addEventListener("DOMContentLoaded", () => {
    const BASE_URL = document.body.dataset.baseUrl || "/KidSpace";
    const API_URL = `${BASE_URL}/api/admin/users.php`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const $ = id => document.getElementById(id);

    const modal = $("userModal");
    const confirmModal = $("confirmUserRoleModal");

    let users = [];
    let roles = [];
    let currentAdminId = null;
    let currentUser = null;
    let pendingRole = null;
    let busy = false;
    let detailRequest = 0;

    const statuses = {
        "Нове": "new",
        "Підтверджено": "processing",
        "Відправлено": "shipped",
        "Виконано": "completed",
        "Скасовано": "cancelled"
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

    const roleName = role =>
        role === "Admin" ? "Адміністратор" : "Покупець";

    const avatar = name =>
        String(name || "U").trim().charAt(0).toUpperCase();

    const isCurrentUser = user =>
        Number(user.id) === Number(currentAdminId) ||
        user.is_current === true;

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
            totalUsers: stats.total,
            totalCustomers: stats.customers,
            totalAdmins: stats.admins,
            newUsers: stats.new_users
        };

        Object.entries(fields).forEach(([id, value]) => {
            $(id).textContent = value ?? 0;
        });
    }

    function getFilteredUsers() {
        const search = $("userSearch").value.trim().toLowerCase();
        const role = $("userRoleFilter").value;
        const orders = $("userOrdersFilter").value;
        const sort = $("userSort").value;

        const items = users.filter(user => {
            const count = Number(user.orders_count || 0);

            const text = [
                user.id,
                user.name,
                user.email
            ].join(" ").toLowerCase();

            return text.includes(search) &&
                (role === "all" || user.role === role) &&
                (
                    orders === "all" ||
                    (orders === "with_orders" && count > 0) ||
                    (orders === "without_orders" && count === 0)
                );
        });

        const sorts = {
            newest: (a, b) => b.id - a.id,
            oldest: (a, b) => a.id - b.id,
            name: (a, b) => a.name.localeCompare(b.name, "uk"),
            orders_desc: (a, b) => b.orders_count - a.orders_count,
            amount_desc: (a, b) => b.total_amount - a.total_amount
        };

        return items.sort(sorts[sort] || sorts.newest);
    }

    function renderUsers() {
        const items = getFilteredUsers();

        $("usersResultsCount").textContent =
            `Знайдено користувачів: ${items.length}`;

        $("usersTableBody").innerHTML = items.length
            ? items.map(user => `
                <tr>
                    <td>${Number(user.id)}</td>

                    <td>
                        <div class="admin-table-user">
                            <div class="admin-user-avatar">
                                ${escapeHtml(avatar(user.name))}
                            </div>

                            <div>
                                <strong>${escapeHtml(user.name)}</strong>

                                ${isCurrentUser(user)
                                    ? '<small class="admin-current-user">Ви</small>'
                                    : ""}

                                <div>${escapeHtml(user.email)}</div>
                            </div>
                        </div>
                    </td>

                    <td>
                        <span class="admin-status ${
                            user.role === "Admin" ? "admin" : "customer"
                        }">
                            ${roleName(user.role)}
                        </span>
                    </td>

                    <td>${escapeHtml(formatDate(user.created_at))}</td>
                    <td>${Number(user.orders_count || 0)}</td>
                    <td class="admin-price">${formatPrice(user.total_amount)}</td>

                    <td>
                        <button type="button"
                                class="admin-button secondary small"
                                data-id="${Number(user.id)}">
                            Переглянути
                        </button>
                    </td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="7" class="admin-table-empty">
                        Користувачів не знайдено.
                    </td>
                </tr>
            `;
    }

    async function loadUsers() {
        $("usersLoading").hidden = false;
        $("usersError").hidden = true;
        $("usersContent").hidden = true;

        try {
            const { data } = await request();

            users = data.users;
            roles = data.roles;
            currentAdminId = Number(data.current_admin_id);

            renderStatistics(data.statistics);
            renderUsers();

            $("usersContent").hidden = false;

        } catch (error) {
            $("usersError").hidden = false;
            $("usersErrorMessage").textContent = error.message;
        } finally {
            $("usersLoading").hidden = true;
        }
    }

    function toggleModal(element, open) {
        element.hidden = !open;

        document.body.classList.toggle(
            "modal-open",
            !modal.hidden || !confirmModal.hidden
        );
    }

    function renderOrders(orders) {
        $("userOrdersBody").innerHTML = orders.length
            ? orders.map(order => `
                <tr>
                    <td>
                        <strong>
                            ${escapeHtml(
                                order.number ||
                                `KS-${String(order.id).padStart(6, "0")}`
                            )}
                        </strong>
                    </td>

                    <td>${escapeHtml(formatDate(order.created_at))}</td>

                    <td>
                        ${escapeHtml(order.delivery_service)}
                        <div>${escapeHtml(order.city)}</div>
                    </td>

                    <td class="admin-price">
                        ${formatPrice(order.total)}
                    </td>

                    <td>
                        <span class="admin-status ${statuses[order.status] || ""}">
                            ${escapeHtml(order.status)}
                        </span>
                    </td>
                </tr>
            `).join("")
            : `
                <tr>
                    <td colspan="5" class="admin-table-empty">
                        Користувач ще не оформлював замовлень.
                    </td>
                </tr>
            `;
    }

    function renderRoleOptions(user) {
        const select = $("newUserRole");
        const current = isCurrentUser(user);

        select.replaceChildren();

        roles.forEach(role => {
            select.add(new Option(
                roleName(role.name),
                role.role_id
            ));
        });

        select.value = String(user.role_id);
        select.disabled = current;

        $("saveUserRole").disabled = true;
        $("currentUserNotice").hidden = !current;

        $("userRoleDescription").textContent = current
            ? "Зміна власної ролі недоступна."
            : "Оберіть нову роль користувача.";

        select.dispatchEvent(new Event("change", { bubbles: true }));

        showMessage("userRoleMessage", "");
    }

    function renderDetails(user) {
        const stats = user.statistics || {};

        const fields = {
            detailUserAvatar: avatar(user.name),
            detailUserName: user.name,
            detailUserEmail: user.email,
            detailUserRole: roleName(user.role),
            detailUserId: user.id,
            detailUserCreated: formatDate(user.created_at),
            detailUserFullName: user.name,
            detailUserEmailFull: user.email,
            detailUserOrdersCount: stats.orders_count ?? 0,
            detailUserCompletedOrders: stats.completed_orders ?? 0,
            detailUserCancelledOrders: stats.cancelled_orders ?? 0,
            detailUserTotalAmount: formatPrice(stats.total_amount)
        };

        Object.entries(fields).forEach(([id, value]) => {
            $(id).textContent = value ?? "—";
        });

        $("detailUserRole").classList.toggle(
            "admin", user.role === "Admin"
        );

        $("detailUserRole").classList.toggle(
            "customer", user.role !== "Admin"
        );

        renderOrders(user.orders || []);
        renderRoleOptions(user);
    }

    async function openUser(id) {
        if (busy) return;

        const requestId = ++detailRequest;

        currentUser = null;

        $("userDetailsLoading").hidden = false;
        $("userDetailsContent").hidden = true;

        showMessage("userDetailsError", "");

        toggleModal(modal, true);

        try {
            const { data } = await request("GET", null, id);

            if (requestId !== detailRequest) return;

            currentUser = data.user;

            renderDetails(currentUser);

            $("userDetailsContent").hidden = false;

        } catch (error) {
            if (requestId === detailRequest) {
                showMessage("userDetailsError", error.message, true);
            }
        } finally {
            if (requestId === detailRequest) {
                $("userDetailsLoading").hidden = true;
            }
        }
    }

    function closeUser() {
        if (busy) return;

        detailRequest++;
        currentUser = null;

        toggleModal(modal, false);
    }

    function closeConfirmation() {
        if (busy) return;

        pendingRole = null;

        toggleModal(confirmModal, false);
    }

    $("newUserRole").onchange = () => {
        const roleId = Number($("newUserRole").value);

        $("saveUserRole").disabled =
            !currentUser ||
            busy ||
            isCurrentUser(currentUser) ||
            !roleId ||
            roleId === Number(currentUser.role_id);
    };

    $("userRoleForm").addEventListener("submit", event => {
        event.preventDefault();

        if (busy || !currentUser || isCurrentUser(currentUser)) return;

        const roleId = Number($("newUserRole").value);

        pendingRole = roles.find(role =>
            Number(role.role_id) === roleId
        );

        if (!pendingRole || roleId === Number(currentUser.role_id)) {
            return;
        }

        $("confirmUserRoleText").textContent =
            `Змінити роль користувача ${currentUser.name} на «${
                roleName(pendingRole.name)
            }»?`;

        $("confirmUserRoleWarning").textContent =
            pendingRole.name === "Admin"
                ? "Користувач отримає доступ до адміністративної панелі."
                : "Користувач втратить права адміністратора.";

        toggleModal(confirmModal, true);
    });

    $("confirmUserRole").onclick = async () => {
        if (
            busy ||
            !currentUser ||
            !pendingRole ||
            isCurrentUser(currentUser)
        ) return;

        const id = Number(currentUser.id);

        busy = true;
        $("confirmUserRole").disabled = true;

        let updated = false;

        try {
            const result = await request("PUT", {
                id,
                role_id: Number(pendingRole.role_id)
            });

            updated = true;

            toggleModal(confirmModal, false);

            showMessage("usersMessage", result.message);

            await loadUsers();

        } catch (error) {
            toggleModal(confirmModal, false);
            showMessage("userRoleMessage", error.message, true);
        } finally {
            busy = false;
            pendingRole = null;

            $("confirmUserRole").disabled = false;
        }

        if (updated) await openUser(id);
    };

    $("usersTableBody").onclick = event => {
        const button = event.target.closest("button[data-id]");

        if (button) openUser(Number(button.dataset.id));
    };

    ["closeUserModal", "closeUserDetails"].forEach(id => {
        $(id).onclick = closeUser;
    });

    ["closeConfirmUserRole", "cancelUserRole"].forEach(id => {
        $(id).onclick = closeConfirmation;
    });

    modal.onclick = event => {
        if (event.target === modal) closeUser();
    };

    confirmModal.onclick = event => {
        if (event.target === confirmModal) closeConfirmation();
    };

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") return;

        if (!confirmModal.hidden) closeConfirmation();
        else if (!modal.hidden) closeUser();
    });

    $("userSearch").oninput = renderUsers;

    const filters = {
        userRoleFilter: "all",
        userOrdersFilter: "all",
        userSort: "newest"
    };

    Object.keys(filters).forEach(id => {
        $(id).onchange = renderUsers;
    });

    $("resetUserFilters").onclick = () => {
        $("userSearch").value = "";

        Object.entries(filters).forEach(([id, value]) => {
            $(id).value = value;
            $(id).dispatchEvent(new Event("change", { bubbles: true }));
        });

        renderUsers();
    };

    $("refreshUsers").onclick = loadUsers;
    $("retryUsers").onclick = loadUsers;

    loadUsers();
});