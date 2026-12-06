
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>KidSpace — Реєстрація</title>
</head>
<body>

    <h1>KidSpace</h1>
    <h2>Реєстрація користувача</h2>

    <form method="post">
        Ім'я:<br>
        <input type="text" name="username" required><br><br>

        Прізвище:<br>
        <input type="text" name="surname" required><br><br>

        Електронна пошта:<br>
        <input type="email" name="email" required><br><br>

        Пароль:<br>
        <input type="password" name="password" required><br><br>

        <input type="submit" value="Зареєструватися">
    </form>

    <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {

            $user = [
                "Ім'я" => $_POST["username"],
                "Прізвище" => $_POST["surname"],
                "Електронна пошта" => $_POST["email"],
                "Пароль" => password_hash(
                    $_POST["password"], PASSWORD_DEFAULT
                )
            ];

            echo "<h2>Результат реєстрації</h2>";

            foreach ($user as $key => $value) {
                if ($key == "Пароль") {
                    $value = "********";
                }

                echo htmlspecialchars($key) . ": " .
                     htmlspecialchars($value) . "<br>";
            }
        }
    ?>

</body>
</html>
