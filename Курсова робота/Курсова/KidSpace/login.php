<?php

require_once __DIR__ . "/includes/auth.php";

if (isLoggedIn()) {
    redirect(isAdmin() ? "admin/index.php" : "catalog.php");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($_SESSION["csrf_token"]) ?>">

    <title>Вхід — KidSpace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(url("css/login.css")) ?>?v=<?= filemtime(__DIR__ . "/css/login.css") ?>">

    <script src="<?= e(url("js/login.js")) ?>?v=<?= filemtime(__DIR__ . "/js/login.js") ?>"
            defer></script>
</head>

<body class="login-body">

    <main class="login-page">

        <div class="login-card">

            <div class="login-logo">
                Kid<span>Space</span>
            </div>

            <h1>Увійти в акаунт</h1>
            <p>З поверненням до KidSpace!</p>

            <form id="loginForm"
                  action="<?= e(url("api/login.php")) ?>"
                  data-api="<?= e(url("api/login.php")) ?>"
                  method="post"
                  novalidate>

                <div class="login-field">

                    <label for="email">Електронна пошта</label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="example@gmail.com"
                           autocomplete="email"
                           maxlength="255"
                           required>

                </div>

                <div class="login-field">

                    <label for="password">Пароль</label>

                    <div class="login-password-box">

                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Введіть пароль"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="login-eye-btn"
                                data-target="password"
                                aria-label="Показати пароль"
                                aria-pressed="false">

                            <span class="login-eye-icon"
                                  aria-hidden="true"></span>

                        </button>

                    </div>

                </div>

                <p class="login-message"
                   id="formMessage"
                   role="alert"
                   aria-live="polite"></p>

                <button type="submit"
                        class="login-submit"
                        id="loginSubmit">
                    Увійти
                </button>

            </form>

            <div class="login-bottom-link">
                Немає акаунту?

                <a href="<?= e(url("register.php")) ?>">
                    Зареєструватися
                </a>
            </div>

        </div>

        <a href="<?= e(url("index.php")) ?>" class="login-back-home">
            ← Повернутися на головну
        </a>

    </main>

</body>

</html>