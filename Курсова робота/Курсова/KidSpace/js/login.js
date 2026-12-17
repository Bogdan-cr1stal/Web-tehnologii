document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);
    const form = $("loginForm");
    const email = $("email");
    const password = $("password");
    const message = $("formMessage");
    const submit = $("loginSubmit");

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    let isSubmitting = false;

    function showMessage(text, type = "error") {
        message.textContent = text;
        message.classList.remove("error", "success");
        message.classList.add(type);
        message.style.display = "block";
    }

    function clearMessage() {
        message.textContent = "";
        message.style.display = "none";
        message.classList.remove("error", "success");

        [email, password].forEach(input => {
            input.classList.remove("invalid");
        });
    }

    document.querySelectorAll(".login-eye-btn").forEach(button => {
        button.onclick = () => {
            const input = $(button.dataset.target);
            const visible = input.type === "password";

            input.type = visible ? "text" : "password";
            button.classList.toggle("active", visible);
            button.classList.toggle("is-shown", visible);
            button.setAttribute("aria-pressed", String(visible));
            button.setAttribute(
                "aria-label",
                visible ? "Приховати пароль" : "Показати пароль"
            );
        };
    });

    [email, password].forEach(input => {
        input.addEventListener("input", clearMessage);
    });

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (isSubmitting) return;

        clearMessage();

        const data = {
            email: email.value.trim(),
            password: password.value
        };

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
            email.classList.add("invalid");
            showMessage("Введіть коректну електронну пошту.");
            email.focus();
            return;
        }

        if (!data.password) {
            password.classList.add("invalid");
            showMessage("Введіть пароль.");
            password.focus();
            return;
        }

        isSubmitting = true;
        submit.disabled = true;
        submit.textContent = "Вхід...";

        try {
            const response = await fetch(form.dataset.api, {
                method: "POST",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (response.status === 401) {
                email.classList.add("invalid");
                password.classList.add("invalid");
                password.value = "";
                password.focus();

                throw new Error("Неправильна електронна пошта або пароль.");
            }

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Помилка авторизації.");
            }

            showMessage(result.message || "Вхід виконано!", "success");

            const target = new URL(
                result.redirect || "catalog.php",
                location.href
            );

            location.href = target.origin === location.origin
                ? target.href
                : "catalog.php";

        } catch (error) {
            showMessage(error.message);
        } finally {
            isSubmitting = false;
            submit.disabled = false;
            submit.textContent = "Увійти";
        }
    });
});