<?php

session_start();

if (!isset($_SESSION['count'])) {
    $_SESSION['count'] = 0;
}
else {
    $_SESSION['count']++;
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Лічильник відвідувань</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Лічильник відвідувань</h2>

    <p>Цю сторінку відвідували:</p>

    <h1><?= $_SESSION['count'] ?> разів</h1>

    <a class="button" href="phpcounter.php">
        Оновити сторінку
    </a>

</section>

</body>
</html>