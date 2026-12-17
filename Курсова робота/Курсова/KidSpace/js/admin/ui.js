document.addEventListener("DOMContentLoaded", () => {
    const selects = [];

    const closeAll = except => {
        selects.forEach(item => {
            if (item !== except) item.close();
        });
    };

    function createCustomSelect(select) {
        if (select.dataset.customized === "true") return;

        select.dataset.customized = "true";
        select.classList.add("admin-native-select");
        select.tabIndex = -1;

        const wrapper = document.createElement("div");
        wrapper.className = "admin-custom-select";

        select.before(wrapper);
        wrapper.append(select);

        const trigger = document.createElement("button");
        trigger.type = "button";
        trigger.className = "admin-select-trigger";

        trigger.setAttribute("aria-label",
            select.labels?.[0]?.textContent.trim() ||
            select.getAttribute("aria-label") ||
            "Оберіть значення"
        );

        trigger.innerHTML = `
            <span class="admin-select-current"></span>
            <svg class="admin-select-arrow" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="m6 9 6 6 6-6"/>
            </svg>
        `;

        const current = trigger.querySelector(".admin-select-current");

        const options = document.createElement("div");
        options.className = "admin-select-options";
        options.hidden = true;

        wrapper.append(trigger, options);

        function sync() {
            current.textContent =
                select.selectedOptions[0]?.textContent.trim() ||
                "Оберіть значення";

            trigger.disabled = select.disabled;

            options.querySelectorAll("button").forEach(button => {
                const selected = button.dataset.value === select.value;

                button.classList.toggle("selected", selected);
                button.setAttribute("aria-pressed", String(selected));
            });
        }

        function close() {
            wrapper.classList.remove("open");
            options.hidden = true;
            trigger.setAttribute("aria-expanded", "false");
        }

        function renderOptions() {
            options.replaceChildren();

            [...select.options].forEach(option => {
                const button = document.createElement("button");
                const text = document.createElement("span");
                const check = document.createElement("span");

                button.type = "button";
                button.className = "admin-select-option";
                button.dataset.value = option.value;
                button.disabled = option.disabled;

                text.textContent = option.textContent.trim();
                check.className = "admin-select-check";
                check.textContent = "✓";

                button.append(text, check);

                button.onclick = () => {
                    select.value = option.value;

                    ["input", "change"].forEach(type => {
                        select.dispatchEvent(
                            new Event(type, { bubbles: true })
                        );
                    });

                    sync();
                    close();
                    trigger.focus();
                };

                options.append(button);
            });

            sync();
        }

        const instance = { close, sync };

        selects.push(instance);

        function open() {
            if (select.disabled) return;

            closeAll(instance);
            renderOptions();

            wrapper.classList.add("open");
            options.hidden = false;
            trigger.setAttribute("aria-expanded", "true");
        }

        trigger.onclick = () => options.hidden ? open() : close();

        trigger.onkeydown = event => {
            if (!["ArrowDown", "ArrowUp"].includes(event.key)) return;

            event.preventDefault();
            open();

            const selected = options.querySelector(".selected:not(:disabled)");
            const first = options.querySelector("button:not(:disabled)");

            (selected || first)?.focus();
        };

        options.onkeydown = event => {
            if (event.key === "Escape") {
                event.preventDefault();
                event.stopPropagation();
                close();
                trigger.focus();
                return;
            }

            if (!["ArrowDown", "ArrowUp"].includes(event.key)) return;

            event.preventDefault();

            const buttons = [...options.querySelectorAll("button:not(:disabled)")];
            const index = buttons.indexOf(document.activeElement);
            const direction = event.key === "ArrowDown" ? 1 : -1;

            buttons[
                Math.max(0, Math.min(buttons.length - 1, index + direction))
            ]?.focus();
        };

        select.addEventListener("change", sync);
        select.addEventListener("invalid", () => trigger.focus());

        new MutationObserver(renderOptions).observe(select, {
            childList: true,
            subtree: true,
            attributes: true
        });

        const modal = select.closest(".admin-modal");

        if (modal) {
            new MutationObserver(() => {
                sync();
                if (modal.hidden) close();
            }).observe(modal, {
                attributes: true,
                attributeFilter: ["hidden"]
            });
        }

        select.form?.addEventListener("reset", () => setTimeout(sync, 0));

        close();
        renderOptions();
    }

    document.querySelectorAll(
        ".admin-filter, .admin-form-group select"
    ).forEach(createCustomSelect);

    document.addEventListener("click", event => {
        if (!event.target.closest(".admin-custom-select")) closeAll();

        selects.forEach(item => item.sync());
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeAll();
    });
});