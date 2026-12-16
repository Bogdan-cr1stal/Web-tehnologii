<?php

$db = mysqli_connect("127.0.0.1", "root", "", "avto", 3307);
if (!$db) {
    die("Помилка підключення до бази даних!");
}

mysqli_set_charset($db, "utf8mb4");

$message = "";

if (isset($_POST['add'])) {

    $result = mysqli_query($db,
        "INSERT IGNORE INTO auto
        (`key`, marka, year, color, cost)
        VALUES ('A7', 'BMW', '2007-01-11', 'Grey', 30000)"
    );

    if ($result && mysqli_affected_rows($db) > 0) {
        $message = "Автомобіль успішно додано!";
    }
    elseif ($result) {
        $message = "Автомобіль вже існує!";
    }
    else {
        $message = "Помилка додавання!";
    }
}

function table($query, $db)
{
    $result = mysqli_query($db, $query);

    echo "<table>";
    echo "<tr>";

    foreach (mysqli_fetch_fields($result) as $field) {
        echo "<th>" . htmlspecialchars($field->name) . "</th>";
    }

    echo "</tr>";

    while ($row = mysqli_fetch_assoc($result)) {

        echo "<tr>";

        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value ?? "") . "</td>";
        }

        echo "</tr>";
    }

    echo "</table>";
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>База даних Avto</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Лабораторна робота №16–17</h1>

    <nav>
        <a href="index.php">Завдання 1</a>
        <a href="avto.php">Завдання 2</a>
    </nav>
</header>

<section>

    <h2>Інформація про автомобілі</h2>

    <?php table("SELECT * FROM auto", $db); ?>

    <form method="post">

        <p>
            <input type="submit" name="add" value="Додати BMW">
        </p>

    </form>

    <p><?= htmlspecialchars($message) ?></p>

    <h2>Постачальники</h2>

    <?php table("SELECT * FROM supplier", $db); ?>

    <h2>Автомобільні запчастини</h2>

    <?php table("SELECT * FROM auto_parts", $db); ?>

    <h2>Поставки</h2>

    <?php table("SELECT * FROM supply", $db); ?>

</section>

</body>
</html>

<?php mysqli_close($db); ?>