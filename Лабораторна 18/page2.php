<?php

session_start();

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Зчитування сеансу</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Сторінка 2. Зчитування сеансу</h2>

    <p>Значення змінної з першої сторінки:</p>

    <p><?= $_SESSION['test'] ?? 'Змінна відсутня' ?></p>

    <a class="button" href="page3.php">
        Перейти на сторінку 3
    </a>

</section>

</body>
</html>