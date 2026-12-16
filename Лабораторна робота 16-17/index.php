<?php

function getRandomFileName($name)
{
    $name = preg_replace('/[^\p{L}\p{N}_-]/u', '_', $name);

    return $name . "_" . date("Y-m-d_H-i-s")
           . "_" . bin2hex(random_bytes(3));
}

$message = "";
$path = "";

if (isset($_POST['add'])) {

    $file = $_FILES['image'];
    $tmp = $file['tmp_name'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = "Помилка завантаження файлу!";
    }
    elseif (filesize($tmp) > 5 * 1024 * 1024) {
        $message = "Розмір файлу перевищує 5 Мбайт!";
    }
    else {
        $image = @getimagesize($tmp);

        $formats = [
            IMAGETYPE_JPEG => ".jpg",
            IMAGETYPE_PNG => ".png",
            IMAGETYPE_GIF => ".gif",
            IMAGETYPE_WEBP => ".webp"
        ];

        if (!$image || !isset($formats[$image[2]])) {
            $message = "Можна завантажувати лише зображення!";
        }
        else {
            if (!is_dir(__DIR__ . "/upload")) {
                mkdir(__DIR__ . "/upload", 0777, true);
            }

            $name = getRandomFileName($_POST['name']);
            $path = "upload/" . $name . $formats[$image[2]];

            if (move_uploaded_file($tmp, __DIR__ . "/" . $path)) {
                $message = "Зображення успішно завантажене!";
            }
            else {
                $message = "Помилка запису файлу!";
                $path = "";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Завантаження зображень</title>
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

    <h2>Завантаження зображення товару</h2>

    <form method="post" enctype="multipart/form-data">

        <label>Назва товару:</label>
        <input type="text" name="name" required>

        <label>Ціна товару:</label>
        <input type="number" name="price"
               min="0" step="0.01" required>

        <label>Зображення:</label>
        <input type="file" name="image"
               accept="image/*" required>

        <div>
            <input type="submit" name="add" value="Додати">
            <input type="reset" value="Очистити">
        </div>

    </form>

    <p><?= htmlspecialchars($message) ?></p>

    <?php if ($path !== ""): ?>

        <h3>Інформація про товар</h3>

        <p>Назва: <?= htmlspecialchars($_POST['name']) ?></p>

        <p>Ціна: <?= htmlspecialchars($_POST['price']) ?> грн</p>

        <p>Файл: <?= htmlspecialchars(basename($path)) ?></p>

        <img src="<?= htmlspecialchars($path) ?>" width="200">

    <?php endif; ?>

</section>

</body>
</html>
