document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);
    const form = $("registerForm");
    const message = $("formMessage");
    const submit = $("registerSubmit");

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    let isSubmitting = false;

    function showMessage(text, success = false) {
        message.textContent = text;
        message.classList.toggle("success", success);
        message.classList.toggle("error", !success);
        message.style.display = text ? "block" : "none";
    }

    document.querySelectorAll(".register-eye-btn").forEach(button => {
        button.onclick = () => {
            const input = $(button.dataset.target);
            const visible = input.type === "password";

            input.type = visible ? "text" : "password";
            button.classList.toggle("is-shown", visible);
            button.classList.toggle("active", visible);
            button.setAttribute("aria-pressed", String(visible));
            button.setAttribute(
                "aria-label",
                visible ? "Приховати пароль" : "Показати пароль"
            );
        };
    });

    form.addEventListener("input", () => showMessage(""));

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (isSubmitting) return;

        const data = {
            name: $("name").value.trim(),
            email: $("email").value.trim(),
            password: $("password").value,
            confirmPassword: $("confirmPassword").value
        };

        const rules = [
            [
                data.name.length >= 2 && data.name.length <= 100,
                "Введіть коректне ім'я."
            ],
            [
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email),
                "Введіть коректну електронну пошту."
            ],
            [
                [...data.password].length >= 8,
                "Пароль повинен містити щонайменше 8 символів."
            ],
            [
                new TextEncoder().encode(data.password).length <= 72,
                "Пароль занадто довгий."
            ],
            [
                data.password === data.confirmPassword,
                "Паролі не збігаються."
            ]
        ];

        const invalid = rules.find(([valid]) => !valid);

        if (invalid) {
            showMessage(invalid[1]);
            return;
        }

        isSubmitting = true;
        submit.disabled = true;
        submit.textContent = "Реєстрація...";

        let registered = false;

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

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Помилка реєстрації.");
            }

            registered = true;

            showMessage(
                result.message || "Реєстрація успішна!",
                true
            );

            setTimeout(() => {
                location.href = form.dataset.login || "login.php";
            }, 1000);

        } catch (error) {
            showMessage(error.message);
        } finally {
            if (!registered) {
                isSubmitting = false;
                submit.disabled = false;
                submit.textContent = "Зареєструватися";
            }
        }
    });
});