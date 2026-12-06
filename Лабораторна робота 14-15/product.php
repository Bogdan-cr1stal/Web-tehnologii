
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>KidSpace — Додавання товару</title>
</head>
<body>

    <h1>KidSpace</h1>
    <h2>Додавання товару до каталогу</h2>

    <form method="post">
        Назва товару:<br>
        <input type="text" name="name" required><br><br>

        Категорія:<br>
        <select name="category">
            <option>М'які іграшки</option>
            <option>Конструктори</option>
            <option>Машинки</option>
            <option>Творчість</option>
            <option>Настільні ігри</option>
            <option>Розвиваючі іграшки</option>
            <option>Ляльки</option>
            <option>Спортивні товари</option>
            <option>Залізниці та треки</option>
            <option>Для найменших</option>
            <option>Фігурки та герої</option>
            <option>Рольові ігри</option>
        </select><br><br>

        Виробник:<br>
        <input type="text" name="brand" required><br><br>

        Ціна:<br>
        <input type="number" name="price"
               min="0" step="0.01" required><br><br>

        Кількість:<br>
        <input type="number" name="quantity"
               min="0" required><br><br>

        Опис товару:<br>
        <textarea name="description" required></textarea><br><br>

        <input type="submit" value="Додати товар">
    </form>

    <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {

            $product = [
                "Назва товару" => $_POST["name"],
                "Категорія" => $_POST["category"],
                "Виробник" => $_POST["brand"],
                "Ціна" => $_POST["price"],
                "Кількість" => $_POST["quantity"],
                "Опис" => $_POST["description"]
            ];

            echo "<h2>Інформація про товар</h2>";

            echo "<table border='1' cellpadding='8'>";

            foreach ($product as $key => $value) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($key) . "</td>";
                echo "<td>" . htmlspecialchars($value) . "</td>";
                echo "</tr>";
            }

            echo "</table>";
        }
    ?>

</body>
</html>
