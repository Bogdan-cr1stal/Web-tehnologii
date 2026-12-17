<?php

require_once __DIR__ . "/includes/auth.php";

if (isLoggedIn()) {
    redirect(isAdmin() ? "admin/index.php" : "catalog.php");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$passwordFields = [
    ["password", "Пароль", "Мінімум 8 символів"],
    ["confirmPassword", "Повторіть пароль", "Повторіть пароль"]
];

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($_SESSION["csrf_token"]) ?>">

    <title>Реєстрація — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(url("css/register.css")) ?>?v=<?= filemtime(__DIR__ . "/css/register.css") ?>">

    <script src="<?= e(url("js/register.js")) ?>?v=<?= filemtime(__DIR__ . "/js/register.js") ?>"
            defer></script>
</head>

<body class="register-body">

    <main class="register-page">

        <div class="register-card">

            <div class="register-logo">
                Kid<span>Space</span>
            </div>

            <h1>Створити акаунт</h1>
            <p>Приєднуйтеся до нашого магазину!</p>

            <form id="registerForm"
                  action="<?= e(url("api/register.php")) ?>"
                  data-api="<?= e(url("api/register.php")) ?>"
                  data-login="<?= e(url("login.php")) ?>"
                  method="post"
                  novalidate>

                <div class="register-field">

                    <label for="name">Ім'я</label>

                    <input type="text"
                           id="name"
                           name="name"
                           placeholder="Ваше ім'я"
                           autocomplete="name"
                           maxlength="100"
                           required>

                </div>

                <div class="register-field">

                    <label for="email">Електронна пошта</label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="example@gmail.com"
                           autocomplete="email"
                           maxlength="255"
                           required>

                </div>

                <?php foreach ($passwordFields as [$id, $label, $placeholder]): ?>

                    <div class="register-field">

                        <label for="<?= e($id) ?>">
                            <?= e($label) ?>
                        </label>

                        <div class="register-password-box">

                            <input type="password"
                                   id="<?= e($id) ?>"
                                   name="<?= e($id) ?>"
                                   placeholder="<?= e($placeholder) ?>"
                                   autocomplete="new-password"
                                   minlength="8"
                                   required>

                            <button type="button"
                                    class="register-eye-btn"
                                    data-target="<?= e($id) ?>"
                                    aria-label="Показати пароль"
                                    aria-pressed="false">

                                <span class="register-eye-icon"
                                      aria-hidden="true"></span>

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

                <p class="register-message"
                   id="formMessage"
                   role="alert"
                   aria-live="polite"></p>

                <button type="submit"
                        class="register-submit"
                        id="registerSubmit">
                    Зареєструватися
                </button>

            </form>

            <div class="register-bottom-link">

                Уже маєте акаунт?

                <a href="<?= e(url("login.php")) ?>">
                    Увійти
                </a>

            </div>

        </div>

        <a href="<?= e(url("index.php")) ?>"
           class="register-back-home">
            ← Повернутися на головну
        </a>

    </main>

</body>

</html>