<?php

session_start();

if (isset($_SESSION['logged_user'])) {
    header("Location: secretplace.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Авторизація</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Авторизація користувача</h2>

    <form action="authorize.php" method="post">

        <label>Логін:</label>
        <input type="text" name="user_name" required>

        <label>Пароль:</label>
        <input type="password" name="user_pass" required>

        <input type="submit" value="Увійти">

    </form>

</section>

<section>

    <h2>Лабораторна робота №18–19</h2>

    <a class="button" href="page1.php">
        Робота із сеансами
    </a>

    <a class="button" href="phpcounter.php">
        Лічильник
    </a>

    <a class="button" href="phpsessionnocookies.php">
        Сеанс без cookies
    </a>

</section>

</body>
</html>
