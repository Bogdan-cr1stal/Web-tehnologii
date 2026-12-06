
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>KidSpace — Авторизація</title>
</head>
<body>

    <h1>KidSpace</h1>
    <h2>Авторизація користувача</h2>

    <form method="post">
        Електронна пошта:<br>
        <input type="email" name="email" required><br><br>

        Пароль:<br>
        <input type="password" name="password" required><br><br>

        <input type="submit" value="Увійти">
    </form>

    <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {

            $login = [
                "Електронна пошта" => $_POST["email"],
                "Пароль" => password_hash(
                    $_POST["password"], PASSWORD_DEFAULT
                )
            ];

            echo "<h2>Результат оброблення форми</h2>";

            foreach ($login as $key => $value) {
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
