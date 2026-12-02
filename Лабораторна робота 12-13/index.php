<html>

<head>

   <title>

   Присвоєння значень змінним

   </title>

</head>

<body>

<center>

<font color= "green"><h1> Присвоєння значення змінним </h1></font>

</center>

<font size="5">

 <?php

echo "Приймаємо кількість яблук - 1.<br>";

$apples = 1;

echo "Кількість яблук: ", $apples, "<br>";

echo "Додаємо 3 яблука.<br>";

$apples+=3;

echo "Тепер кількість яблук: ", $apples, "<br>";

?>

</body>

</html>

<html>

<head>

<title>

Інтерполяція змінних

</title>

</head>

<body>

<H1>

Інтерполяція змінних

</H1>

<?php

echo " Приймаємо кількість яблук - 1.<BR>";

$apples=1;

echo "Кількість яблук: ", $apples, "<BR>";

echo "Додаємо 3 яблука. <BR>";

$apples=$apples+3;

echo "Тепер кількість яблук: $apples<br><br>";

?>

</body>

</html>

<?php

echo "Визначення типів змінних <br>";

$a = 121;

$b = "abc";

$c = TRUE;

echo $a." - ";

echo gettype($a)."<br>";

echo $b." - ";

echo gettype($b)."<br>";

echo $c." - ";

echo gettype($c)."<br>";

?>

<?php

 $str = "15000";    // Значення String

 $new_str = (integer) $str;    // Теперь значення стало Integer

// Перевірка...

$a=10000;

echo $new_str + $a;

?>

<html>

<head>

<title>

Змінні, що містять в собі імена інших змінних

</title>

</head>

<body>

<H1>

Змінні, що містять в собі імена інших змінних

</H1>

<?php

$apples=4;

$oranges=3;

$fruitname="oranges";

echo "Кількість апельсинів: ${$fruitname}.<BR>";

$fruitname="apples";

echo "Кількість яблук: ${$fruitname}.<BR>";

?>

</body>

</html>

<?php

$a=5;

$b=3;

$c=4;

$d=$a+$b-$c;

echo "$d <br><br>";

?>

<?php

$b=$a=5; /* присвоєння однакового значення

змінним $a та $b*/

$c=$a++;/* присвоєння змінній $с початкового значення змінної $а, а потім збільшення на 1 */

$e=$d=++$b; /*спочатку збільшення $b на 1, а потім присвоєння цього значення змінним $e і $d */

$d=2*($d++);/* присвоєння змінній $d подвоєного значення змінної $d, а потім  збільшення на 1 */

$g=2*(++$e); /* присвоєння змінній $g  подвоєного значення змінної $e після її збільшення на 1 */

$h=$g+=10; /* спочатку збільшуємо змінну $g  на 10, а результат заносимо у змінну  $h */

echo "$h<br><br>";

?>

<?php

define("pi", 3.14);

define("adresa", "Sumy, Kirova Street, 10");

echo "Математична константа Пі дорівнює ", pi, "<br>";

echo "Рядкова константа адреса приймає значення ", adresa, "<br>";

?>

<html>
<head>
<title>
</title>Математичні оператори
</head>
<body>
<h1>
Математичні оператори </h1>
<?php
$a=5;
$b=2;
$d=$a+$b;
echo $a,"+",$b,"=",$d, "<br>";
$d=$a-$b;
echo $a,"-",$b,"=",$d, "<br>";
$d=$a*$b;
echo $a,"*",$b,"=",$d, "<br>";
$d=$a/$b;
echo $a,"/",$b,"=",$d, "<br>";
$d=$a%$b;
echo $a,"%",$b,"=",$d, "<br>";
?>
</body>
</html>

<html>
<head>
<title>
</title>
</head>
<body>
<h1>
Керування порядком виконання операторів
</h1>
<?php
$a=4;
$b=2;
$c=9;
$d=$a+$b*$c;
echo $a,"+",$b,"*",$c,"=",$d, "<br>";
$d=($a+$b)*$c;
echo "(",$a,"+",$b,")", "*", $c, "=",$d, "<br>";
$d=$a+($b*$c);
echo $a,"+", "(", $b,"*",$c,")","=",$d, "<br>";
?>
</body>
</html>

<hr>

<h1 style="color: green; text-align: center;">
    Функції обробки рядкових змінних
</h1>

<?php

echo trim("Життя прекрасне"), "<br>";

echo mb_substr("Життя прекрасне", 6, 9, "UTF-8"), "<br>";

$x = "Hello";
echo "Кількість літер у слові Hello=", strlen($x), "<br>";

echo mb_convert_case("життя прекрасне", MB_CASE_TITLE_SIMPLE, "UTF-8"), "<br>";

echo mb_substr("Життя прекрасне", 0, 6, "UTF-8")."чудове<br>";

echo mb_strtoupper("життя прекрасне", "UTF-8"), "<br>";

echo chr(65), chr(67), chr(69), "<br>";

$appl = "яблук";
$kol = 10;

$format = "Вчора я купив %2\$d стиглих %1\$s в магазині неподалік від власного будинку <br>
Сьогодні 5 %1\$s я віддав сестрі. Завтра, скоріш за все, куплю %2\$d апельсинів <br>";

printf($format, $appl, $kol);

$number = 362525200;

echo sprintf("%.2e <br>", $number);

$money = 2.5;

echo $money, "<br>";

$formatted = sprintf("%01.2f <br>", $money);

echo $formatted;

$float = 1.23456;

echo $float, " ";

echo strval($float);

?>

<HTML>

<HEAD>

<TITLE>

Використання оператора if

</TITLE>

</HEAD>

<BODY>

<H1>

Використання оператора if

</H1>

<?php

$minutes = 4;

if ($minutes > 3)

{

echo "Ваш час вичерпано!<BR>";

echo "Будь ласка, покладіть слухавку.";

$hang_up_now = TRUE;

}

?>

</BODY>

</HTML>

<hr>

<h1 style="color: green; text-align: center;">
    Використання оператора if-else
</h1>

<?php

$temperature = 27;

echo "Температура: ", $temperature, " °C<br>";

if ($temperature >= 25 && $temperature <= 30)
{
    echo "Температура комфортна";
}
else
{
    echo "Температура не комфортна";
}

?>

<hr>

<h1 style="color: green; text-align: center;">
    Використання оператора switch
</h1>

<?php

$temperature = 29;

echo "Температура: ", $temperature, " °C<br>";

switch (true)
{
    case ($temperature >= 23 && $temperature <= 26):
        echo "Приємна погода";
        break;

    case ($temperature >= 27 && $temperature <= 30):
        echo "Все ще приємна погода";
        break;

    case ($temperature >= 31 && $temperature <= 33):
        echo "Становится жарковато";
        break;

    default:
        echo "Температура поза заданим діапазоном";
        break;
}

?>

<hr>

<h1 style="color: green; text-align: center;">
    Обчислення виразу. Варіант 3
</h1>

<?php

$a = 10;
$b = 5;

echo "Значення a = ", $a, "<br>";
echo "Значення b = ", $b, "<br>";

if ($a == $b)
{
    $x = -5;
}
elseif ($b == 0)
{
    $x = "Помилка: ділення на нуль!";
}
elseif ($a > $b)
{
    $x = $a / $b + 5;
}
else
{
    $x = ($a * $a - $b) / $b;
}

echo "Результат обчислення X = ", $x, "<br>";

?>

<hr>

<h1 style="color: green; text-align: center;">
    Використання циклу WHILE
</h1>

<?php

$valute = 0;

$i = 1;

while ($i <= 10)
{
    $valute += 2;

    $i += 1;

    echo "Число " . $valute . "<br>";
}

?>

<hr>

<h1 style="color: green; text-align: center;">
    Використання циклу DO-WHILE
</h1>

<?php

$valute = 0;
$i = 1;

do
{
    $valute += 2;
    $i += 1;

    echo "Число " . $valute . "<br>";
}
while ($i <= 10);

?>

<hr>

<h1 style="color: green; text-align: center;">
    Використання оператора BREAK
</h1>

<?php

$valute = 0;
$i = 1;

do
{
    $valute += 2;
    $i += 1;

    if ($valute == 4)
    {
        echo "Кінець циклу<br>";
        break;
    }

    echo "Число " . $valute . "<br>";
}
while ($i <= 10);

?>

<html>

<body>

<H1> Використання циклу FOR </H1>

<?php

// Варіант 1

for ($i = 1; $i <= 10; $i++) {

echo $i;}

// Варіант 2

for ($i = 1;;$i++) {

if ($i > 10) break;

echo $i;}

?> </body> </html>

<hr>

<h1 style="color: green; text-align: center;">
    Індивідуальне завдання. Варіант 3
</h1>

<table border="1" cellpadding="8" cellspacing="0"
       style="margin: auto; text-align: center; width: 50%;">

    <tr style="background-color: lightgreen;">
        <th>Число</th>
        <th>Квадратний корінь</th>
    </tr>

    <?php

    for ($i = 100; $i >= 1; $i--)
    {
        $result = round(sqrt($i), 3);

        echo "<tr>";
        echo "<td>$i</td>";
        echo "<td>$result</td>";
        echo "</tr>";
    }

    ?>

</table>

<hr>

<h1 style="color: green; text-align: center;">
    Робота з масивами
</h1>

<table border="1" cellpadding="8" cellspacing="0"
       style="margin: auto; text-align: center; width: 50%;">

    <tr style="background-color: lightgreen;">
        <th>Індекс</th>
        <th>Масив A</th>
        <th>Масив B</th>
        <th>Масив C = A + B</th>
    </tr>

    <?php

    $a = array(12, 5, 8, 15, 23, 7, 19, 4, 31, 10);

    $b = array(3, 11, 6, 20, 9, 14, 2, 17, 8, 25);

    $c = array();

    for ($i = 0; $i < 10; $i++)
    {
        $c[$i] = $a[$i] + $b[$i];

        echo "<tr>";
        echo "<td>$i</td>";
        echo "<td>$a[$i]</td>";
        echo "<td>$b[$i]</td>";
        echo "<td>$c[$i]</td>";
        echo "</tr>";
    }

    ?>

</table>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Середній бал студентів</title>
</head>

<body>

<h1 style="color: green; text-align: center;">
    Середній бал студентів групи
</h1>

<?php

$students = array(
    "Шевченко" => 85,
    "Коваленко" => 92,
    "Бондаренко" => 78,
    "Ткаченко" => 88,
    "Кравченко" => 95,
    "Мельник" => 76,
    "Олійник" => 89,
    "Бойко" => 82,
    "Савченко" => 90,
    "Петренко" => 85
);

function showStudents($students)
{
    echo '<table border="1" cellpadding="8" cellspacing="0"
          style="margin: auto; width: 50%; text-align: center;">';

    echo '<tr style="background-color: lightgreen;">
              <th>Прізвище студента</th>
              <th>Середній бал</th>
          </tr>';

    foreach ($students as $surname => $score)
    {
        echo "<tr>";
        echo "<td>$surname</td>";
        echo "<td>$score</td>";
        echo "</tr>";
    }

    echo "</table>";
}

function averageScore($students)
{
    $sum = 0;

    foreach ($students as $score)
    {
        $sum += $score;
    }

    return $sum / count($students);
}

showStudents($students);

$average = averageScore($students);

echo '<h2 style="text-align: center;">';
echo "Середній бал групи: " . round($average, 2);
echo '</h2>';

?>

</body>

</html>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Перевірка типів даних</title>
</head>

<body>

<h1 style="color: green; text-align: center;">
    Перевірка типів даних
</h1>

<form method="post" style="text-align: center;">

    <label>Перший аргумент:</label><br>
    <input type="text" name="first" required><br><br>

    <label>Другий аргумент:</label><br>
    <input type="text" name="second" required><br><br>

    <label>Третій аргумент:</label><br>
    <input type="text" name="third" required><br><br>

    <input type="submit" value="Перевірити">

</form>

<?php

function checkTypes($a, $b, $c)
{
    if (is_string($a) && !is_numeric($a) &&
        is_string($b) && !is_numeric($b) &&
        is_int($c))
    {
        return true;
    }
    else
    {
        return false;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    $a = trim($_POST["first"]);
    $b = trim($_POST["second"]);

    $c = filter_var($_POST["third"], FILTER_VALIDATE_INT);

    if (checkTypes($a, $b, $c))
    {
        echo '<h2 style="color: green; text-align: center;">
              Перевірка пройшла успішно!
              </h2>';
    }
    else
    {
        echo '<h2 style="color: red; text-align: center;">
              Помилка! Неправильні типи даних.
              </h2>';
    }
}

?>

</body>

</html>
