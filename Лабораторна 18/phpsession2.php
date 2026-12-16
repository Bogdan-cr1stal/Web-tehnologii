<?php

ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.use_strict_mode', '1');

if (isset($_POST['PHPSESSID'])) {
    session_id($_POST['PHPSESSID']);
}

session_start();

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Зчитування даних сеансу</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Зчитування даних сеансу</h2>

    <?php if (isset($_SESSION['temperature'])): ?>

        <p>
            Значення температури складає
            <?= htmlspecialchars($_SESSION['temperature']) ?>
        </p>

    <?php else: ?>

        <p>Дані сеансу відсутні.</p>

    <?php endif; ?>

</section>

</body>
</html>