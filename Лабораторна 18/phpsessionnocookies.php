<?php

ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.use_strict_mode', '1');

session_start();

$_SESSION['temperature'] = "36.6";

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Передавання ідентифікатора</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section>

    <h2>Передавання ідентифікатора сеансу без cookies</h2>

    <p>Температура: <?= $_SESSION['temperature'] ?></p>

    <p>Для відображення температури натисніть OK.</p>

    <form action="phpsession2.php" method="post">

        <input type="hidden" name="PHPSESSID"
               value="<?= htmlspecialchars(session_id()) ?>">

        <input type="submit" value="OK">

    </form>

</section>

</body>
</html>