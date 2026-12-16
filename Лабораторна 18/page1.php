<?php

session_start();

$_SESSION['test'] = 'Hello world!';

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Створення сеансу</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Сторінка 1. Створення сеансу</h2>

    <p>Значення змінної сеансу:</p>

    <p><?= $_SESSION['test'] ?></p>

    <a class="button" href="page2.php">
        Перейти на сторінку 2
    </a>

</section>

</body>
</html>