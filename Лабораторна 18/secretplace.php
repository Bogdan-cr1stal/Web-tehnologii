<?php

session_start();

if (!isset($_SESSION['logged_user'])) {
    header("Location: index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Закрита сторінка</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Авторизація успішна!</h2>

    <p>
        Вітаємо,
        <?= htmlspecialchars($_SESSION['logged_user']) ?>!
    </p>

    <p>Ви перейшли на закриту сторінку сайту.</p>

    <form action="logout.php" method="post">

        <input type="submit" value="Logout">

    </form>

</section>

</body>
</html>