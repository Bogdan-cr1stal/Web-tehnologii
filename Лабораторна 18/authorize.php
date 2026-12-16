<?php

session_start();

if (
    ($_POST['user_name'] ?? '') === 'user' &&
    ($_POST['user_pass'] ?? '') === '111'
) {
    session_regenerate_id(true);

    $_SESSION['logged_user'] = $_POST['user_name'];

    header("Location: secretplace.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Помилка авторизації</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Помилка авторизації</h2>

    <p class="error">
        Ви ввели неправильний логін або пароль!
    </p>

    <a class="button" href="index.php">
        Спробувати ще раз
    </a>

</section>

</body>
</html>