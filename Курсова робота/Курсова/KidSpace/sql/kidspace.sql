CREATE DATABASE IF NOT EXISTS kidspace
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE kidspace;

CREATE TABLE roles (
                       role_id INT AUTO_INCREMENT PRIMARY KEY,
                       name VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE users (
                       user_id INT AUTO_INCREMENT PRIMARY KEY,
                       role_id INT NOT NULL DEFAULT 1,
                       name VARCHAR(100) NOT NULL,
                       email VARCHAR(255) NOT NULL UNIQUE,
                       password_hash VARCHAR(255) NOT NULL,
                       created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                       FOREIGN KEY (role_id)
                           REFERENCES roles(role_id)
);

CREATE TABLE categories (
                            category_id INT AUTO_INCREMENT PRIMARY KEY,
                            name VARCHAR(100) NOT NULL UNIQUE,
                            description TEXT,
                            emoji VARCHAR(20)
);

CREATE TABLE brands (
                        brand_id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(100) NOT NULL UNIQUE,
                        image VARCHAR(255)
);

CREATE TABLE products (
                          product_id INT AUTO_INCREMENT PRIMARY KEY,
                          category_id INT NOT NULL,
                          brand_id INT,
                          name VARCHAR(150) NOT NULL,
                          description TEXT,
                          price DECIMAL(10, 2) NOT NULL,
                          stock INT NOT NULL DEFAULT 0,
                          image VARCHAR(255),
                          emoji VARCHAR(20),
                          is_active BOOLEAN NOT NULL DEFAULT TRUE,
                          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                          CHECK (price >= 0),
                          CHECK (stock >= 0),

                          FOREIGN KEY (category_id)
                              REFERENCES categories(category_id),

                          FOREIGN KEY (brand_id)
                              REFERENCES brands(brand_id)
);

CREATE TABLE orders (
                        order_id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        full_name VARCHAR(150) NOT NULL,
                        phone VARCHAR(20) NOT NULL,
                        email VARCHAR(255) NOT NULL,
                        city VARCHAR(100) NOT NULL,
                        delivery_service VARCHAR(50) NOT NULL,
                        branch VARCHAR(255) NOT NULL,
                        comment TEXT,
                        total DECIMAL(12, 2) NOT NULL,
                        status VARCHAR(30) NOT NULL DEFAULT 'Нове',
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                        CHECK (total >= 0),

                        FOREIGN KEY (user_id)
                            REFERENCES users(user_id)
);

CREATE TABLE order_items (
                             order_item_id INT AUTO_INCREMENT PRIMARY KEY,
                             order_id INT NOT NULL,
                             product_id INT NOT NULL,
                             quantity INT NOT NULL,
                             price DECIMAL(10, 2) NOT NULL,

                             CHECK (quantity > 0),
                             CHECK (price >= 0),

                             UNIQUE (order_id, product_id),

                             FOREIGN KEY (order_id)
                                 REFERENCES orders(order_id),

                             FOREIGN KEY (product_id)
                                 REFERENCES products(product_id)
);

INSERT INTO roles (role_id, name)
VALUES
    (1, 'User'),
    (2, 'Admin');

INSERT INTO categories (category_id, name, emoji)
VALUES
    (1, 'М''які іграшки', '🧸'),
    (2, 'Конструктори', '🧩'),
    (3, 'Машинки', '🚗'),
    (4, 'Творчість', '🎨'),
    (5, 'Настільні ігри', '🎲'),
    (6, 'Розвиваючі іграшки', '🧠'),
    (7, 'Ляльки', '🪆'),
    (8, 'Спортивні товари', '⚽'),
    (9, 'Залізниці та треки', '🚂'),
    (10, 'Для найменших', '🍼'),
    (11, 'Фігурки та герої', '🦸'),
    (12, 'Рольові ігри', '🎭');

INSERT INTO brands (brand_id, name, image)
VALUES
    (1, 'LEGO', '/images/brend/1.jpg'),
    (2, 'Barbie', '/images/brend/2.jpg'),
    (3, 'MATTEL', '/images/brend/3.jpg'),
    (4, 'Hasbro', '/images/brend/4.jpg'),
    (5, 'Clementoni', '/images/brend/5.jpg'),
    (6, 'Fisher-Price', '/images/brend/6.jpg');

INSERT INTO products (
    product_id,
    category_id,
    brand_id,
    name,
    price,
    stock,
    image,
    emoji
)
VALUES
    (1, 1, NULL, 'Плюшевий ведмедик', 899, 20,
     '/images/catalog_images/11.jpg', '🧸'),

    (2, 1, NULL, 'Плюшевий зайчик', 580, 20,
     '/images/catalog_images/12.jpg', '🐰'),

    (3, 1, NULL, 'М''яка подушка-котик', 520, 20,
     '/images/catalog_images/13.jpg', '🐱'),

    (4, 2, 1, 'Конструктор LEGO Classic', 1250, 20,
     '/images/catalog_images/21.jpg', '🧩'),

    (5, 2, NULL, 'Магнітний конструктор', 1450, 20,
     '/images/catalog_images/22.jpg', '🧱'),

    (6, 2, NULL, 'Конструктор-робот', 1100, 20,
     '/images/catalog_images/23.jpg', '🤖'),

    (7, 3, NULL, 'Спортивна машинка', 1100, 20,
     '/images/catalog_images/31.jpg', '🚗'),

    (8, 3, NULL, 'Набір машинок', 2100, 20,
     '/images/catalog_images/32.jpg', '🚙'),

    (9, 3, NULL, 'Пожежна вантажівка', 1250, 20,
     '/images/catalog_images/33.jpg', '🚒'),

    (10, 4, NULL, 'Набір для малювання', 1800, 20,
     '/images/catalog_images/41.jpg', '🎨'),

    (11, 4, NULL, 'Набір пластиліну', 320, 20,
     '/images/catalog_images/42.jpg', '🖍️'),

    (12, 4, NULL, 'Набір для рукоділля', 1130, 20,
     '/images/catalog_images/43.jpg', '✂️'),

    (13, 5, NULL, 'Класична настільна гра', 720, 20,
     '/images/catalog_images/51.jpg', '🎲'),

    (14, 5, NULL, 'Гра для всієї родини', 1100, 20,
     '/images/catalog_images/52.jpg', '🎯'),

    (15, 5, NULL, 'Шаховий набір дитячий', 640, 20,
     '/images/catalog_images/53.jpg', '♟️'),

    (16, 6, NULL, 'Розвиваючий кубик', 550, 20,
     '/images/catalog_images/61.jpg', '🧠'),

    (17, 6, NULL, 'Дерев''яний сортер', 490, 20,
     '/images/catalog_images/62.jpg', '🔷'),

    (18, 6, NULL, 'Інтерактивна абетка', 830, 20,
     '/images/catalog_images/63.jpg', '🔤'),

    (19, 7, NULL, 'Модна лялька', 760, 20,
     '/images/catalog_images/71.jpg', '🪆'),

    (20, 7, NULL, 'Ляльковий будиночок', 1690, 20,
     '/images/catalog_images/72.jpg', '🏠'),

    (21, 7, NULL, 'Набір одягу для ляльки', 800, 20,
     '/images/catalog_images/73.jpg', '👗'),

    (22, 8, NULL, 'Дитячий футбольний м''яч', 900, 20,
     '/images/catalog_images/81.jpg', '⚽'),

    (23, 8, NULL, 'Стрибалка зі скакалкою', 430, 20,
     '/images/catalog_images/82.jpg', '🪢'),

    (24, 8, NULL, 'Баскетбольний кільце-набір', 920, 20,
     '/images/catalog_images/83.jpg', '🏀'),

    (25, 9, NULL, 'Дерев''яна залізниця', 1150, 20,
     '/images/catalog_images/91.jpg', '🚂'),

    (26, 9, NULL, 'Гнучкий гоночний трек', 860, 20,
     '/images/catalog_images/92.jpg', '🏎️'),

    (27, 9, NULL, 'Швидкісний потяг-експрес', 990, 20,
     '/images/catalog_images/93.jpg', '🚄'),

    (28, 10, NULL, 'Пляшечка з силіконовою соскою', 260, 20,
     '/images/catalog_images/101.jpg', '🍼'),

    (29, 10, NULL, 'Набір брязкалець', 340, 20,
     '/images/catalog_images/102.jpg', '🔔'),

    (30, 10, NULL, 'М''який прорізувач', 210, 20,
     '/images/catalog_images/103.jpg', '🧸'),

    (31, 11, NULL, 'Фігурка динозавра', 540, 20,
     '/images/catalog_images/111.jpg', '🦖'),

    (32, 11, NULL, 'Космічний герой', 620, 20,
     '/images/catalog_images/112.jpg', '🦸'),

    (33, 11, NULL, 'Набір фігурок драконів', 790, 20,
     '/images/catalog_images/113.jpg', '🐉'),

    (34, 12, NULL, 'Театральний набір масок', 430, 20,
     '/images/catalog_images/121.jpg', '🎭'),

    (35, 12, NULL, 'Набір юного лікаря', 670, 20,
     '/images/catalog_images/122.jpg', '🩺'),

    (36, 12, NULL, 'Іграшкова кухня-набір', 940, 20,
     '/images/catalog_images/123.jpg', '🍳');

UPDATE products
SET description = CASE product_id

                      WHEN 1 THEN
                          'М’який плюшевий ведмедик, який стане улюбленою іграшкою дитини для ігор та відпочинку.'

                      WHEN 2 THEN
                          'Милий плюшевий зайчик для веселих ігор, обіймів та створення затишної атмосфери в дитячій кімнаті.'

                      WHEN 3 THEN
                          'М’яка декоративна подушка у вигляді котика. Підходить для відпочинку, ігор та оформлення дитячої кімнати.'

                      WHEN 4 THEN
                          'Конструктор LEGO Classic для створення різноманітних моделей. Сприяє розвитку творчого мислення, фантазії та дрібної моторики.'

                      WHEN 5 THEN
                          'Магнітний конструктор для створення різноманітних геометричних фігур та об’ємних конструкцій.'

                      WHEN 6 THEN
                          'Конструктор для складання робота. Допомагає розвивати логічне мислення, уважність та навички конструювання.'

                      WHEN 7 THEN
                          'Іграшкова спортивна машинка для захопливих перегонів та сюжетних ігор.'

                      WHEN 8 THEN
                          'Набір іграшкових автомобілів для створення власних ігрових сюжетів та організації перегонів.'

                      WHEN 9 THEN
                          'Іграшкова пожежна вантажівка для сюжетно-рольових ігор, присвячених роботі рятувальників.'

                      WHEN 10 THEN
                          'Творчий набір для малювання, який допомагає дитині розвивати художні здібності, фантазію та відчуття кольору.'

                      WHEN 11 THEN
                          'Набір пластиліну для ліплення різноманітних фігур. Сприяє розвитку дрібної моторики та творчих здібностей.'

                      WHEN 12 THEN
                          'Набір для рукоділля та створення власних декоративних виробів. Розвиває уважність і творчий підхід.'

                      WHEN 13 THEN
                          'Настільна гра для цікавого дозвілля з друзями та родиною. Сприяє розвитку уважності й логічного мислення.'

                      WHEN 14 THEN
                          'Захоплива настільна гра для спільного сімейного відпочинку та веселого проведення часу.'

                      WHEN 15 THEN
                          'Дитячий шаховий набір для знайомства з шахами, розвитку стратегічного мислення та концентрації уваги.'

                      WHEN 16 THEN
                          'Розвиваючий кубик для тренування моторики, уважності та пізнавальних здібностей дитини.'

                      WHEN 17 THEN
                          'Дерев’яний сортер для вивчення форм, розвитку координації рухів та логічного мислення.'

                      WHEN 18 THEN
                          'Інтерактивна абетка для знайомства з літерами та розвитку початкових навичок читання.'

                      WHEN 19 THEN
                          'Модна лялька для сюжетно-рольових ігор, створення різноманітних образів та розвитку уяви.'

                      WHEN 20 THEN
                          'Іграшковий ляльковий будиночок для створення власного ігрового світу та цікавих сюжетів.'

                      WHEN 21 THEN
                          'Набір одягу для ляльок, який дозволяє створювати різноманітні образи та розвивати творчі здібності.'

                      WHEN 22 THEN
                          'Дитячий футбольний м’яч для активного дозвілля, спортивних ігор та тренування координації рухів.'

                      WHEN 23 THEN
                          'Скакалка для активних ігор, фізичних вправ та розвитку спритності й витривалості.'

                      WHEN 24 THEN
                          'Дитячий баскетбольний набір для спортивних ігор, тренування влучності та координації рухів.'

                      WHEN 25 THEN
                          'Іграшкова дерев’яна залізниця для створення власних маршрутів та сюжетних ігор.'

                      WHEN 26 THEN
                          'Гоночний трек для організації захопливих перегонів та створення різноманітних ігрових маршрутів.'

                      WHEN 27 THEN
                          'Іграшковий швидкісний потяг для сюжетних ігор та знайомства зі світом залізничного транспорту.'

                      WHEN 28 THEN
                          'Дитяча пляшечка із силіконовою соскою, призначена для годування малюків.'

                      WHEN 29 THEN
                          'Набір дитячих брязкалець для знайомства малюка зі звуками, формами та кольорами.'

                      WHEN 30 THEN
                          'М’який дитячий прорізувач, призначений для використання в період прорізування зубів.'

                      WHEN 31 THEN
                          'Іграшкова фігурка динозавра для сюжетних ігор та знайомства зі світом доісторичних тварин.'

                      WHEN 32 THEN
                          'Іграшкова фігурка космічного героя для створення фантастичних пригод та розвитку дитячої уяви.'

                      WHEN 33 THEN
                          'Набір фігурок драконів для створення казкових сюжетів, фантастичних пригод та колекціонування.'

                      WHEN 34 THEN
                          'Театральний набір масок для дитячих вистав, рольових ігор та розвитку творчих здібностей.'

                      WHEN 35 THEN
                          'Іграшковий набір юного лікаря для знайомства з професією медика та сюжетно-рольових ігор.'

                      WHEN 36 THEN
                          'Іграшкова кухня для створення кулінарних сюжетів, рольових ігор та розвитку дитячої фантазії.'

                      ELSE description

    END
WHERE product_id BETWEEN 1 AND 36;

SHOW TABLES;

SHOW COLUMNS FROM users;

SHOW COLUMNS FROM products;

SHOW COLUMNS FROM orders;

SELECT 'Ролі' AS table_name, COUNT(*) AS total
FROM roles

UNION ALL

SELECT 'Користувачі', COUNT(*)
FROM users

UNION ALL

SELECT 'Категорії', COUNT(*)
FROM categories

UNION ALL

SELECT 'Бренди', COUNT(*)
FROM brands

UNION ALL

SELECT 'Товари', COUNT(*)
FROM products

UNION ALL

SELECT 'Замовлення', COUNT(*)
FROM orders

UNION ALL

SELECT 'Позиції замовлень', COUNT(*)
FROM order_items;

SELECT
    role_id,
    name
FROM roles
ORDER BY role_id;

SELECT
    u.user_id,
    u.name,
    u.email,
    r.name AS role,
    u.created_at
FROM users AS u
         INNER JOIN roles AS r
                    ON u.role_id = r.role_id
ORDER BY u.user_id;

SELECT
    c.category_id,
    c.name,
    c.description,
    c.emoji,
    COUNT(p.product_id) AS products_count
FROM categories AS c
         LEFT JOIN products AS p
                   ON c.category_id = p.category_id
GROUP BY
    c.category_id,
    c.name,
    c.description,
    c.emoji
ORDER BY c.category_id;

SELECT
    brand_id,
    name,
    image
FROM brands
ORDER BY brand_id;

SELECT
    p.product_id,
    p.name,
    c.name AS category,
    b.name AS brand,
    p.description,
    p.price,
    p.stock,
    p.image,
    p.emoji,
    p.is_active
FROM products AS p
         INNER JOIN categories AS c
                    ON p.category_id = c.category_id
         LEFT JOIN brands AS b
                   ON p.brand_id = b.brand_id
ORDER BY p.product_id;

SELECT
    product_id,
    name,
    description
FROM products
ORDER BY product_id;

SELECT COUNT(*) AS filled_descriptions
FROM products
WHERE description IS NOT NULL
  AND TRIM(description) <> '';

SELECT
    product_id,
    name,
    price,
    stock,
    image,
    is_active
FROM products
ORDER BY product_id DESC
LIMIT 5;

SELECT
    product_id,
    name,
    price,
    stock
FROM products
ORDER BY product_id;

SELECT
    product_id,
    name,
    stock
FROM products
WHERE stock BETWEEN 1 AND 5
  AND is_active = TRUE
ORDER BY stock;

SELECT
    product_id,
    name,
    stock
FROM products
WHERE stock = 0
  AND is_active = TRUE
ORDER BY product_id;

SELECT
    order_id,
    user_id,
    full_name,
    phone,
    email,
    city,
    delivery_service,
    branch,
    comment,
    total,
    status,
    created_at
FROM orders
ORDER BY order_id DESC;

SELECT
    oi.order_item_id,
    oi.order_id,
    p.name AS product_name,
    oi.quantity,
    oi.price,
    oi.quantity * oi.price AS total
FROM order_items AS oi
         INNER JOIN products AS p
                    ON oi.product_id = p.product_id
ORDER BY oi.order_item_id DESC;

SELECT
    u.user_id,
    u.name,
    u.email,
    r.name AS role,
    u.created_at,
    COUNT(o.order_id) AS orders_count,
    COALESCE(
            SUM(
                    CASE
                        WHEN o.status <> 'Скасовано'
                            THEN o.total
                        ELSE 0
                        END
            ),
            0
    ) AS total_amount
FROM users AS u
         INNER JOIN roles AS r
                    ON u.role_id = r.role_id
         LEFT JOIN orders AS o
                   ON u.user_id = o.user_id
GROUP BY
    u.user_id,
    u.name,
    u.email,
    r.name,
    u.created_at
ORDER BY u.user_id;

SELECT
    status,
    COUNT(*) AS orders_count,
    SUM(total) AS total_amount
FROM orders
GROUP BY status;

SELECT
    COUNT(*) AS completed_orders,
    COALESCE(SUM(total), 0) AS total_revenue
FROM orders
WHERE status = 'Виконано';

SELECT
    o.order_id,
    o.total AS order_total,
    COALESCE(
            SUM(oi.quantity * oi.price),
            0
    ) AS calculated_total
FROM orders AS o
         LEFT JOIN order_items AS oi
                   ON o.order_id = oi.order_id
GROUP BY
    o.order_id,
    o.total
HAVING o.total <> COALESCE(
        SUM(oi.quantity * oi.price),
        0
                  );

SELECT
    user_id,
    name,
    email,
    LENGTH(password_hash) AS hash_length,
    LEFT(password_hash, 4) AS hash_type
FROM users
ORDER BY user_id;

SELECT
    DATABASE() AS database_name,
    @@port AS server_port,
    VERSION() AS server_version;

SELECT
    user_id,
    name,
    email,
    LENGTH(password_hash) AS hash_length,
    LEFT(password_hash, 4) AS hash_type
FROM users
ORDER BY user_id;

SELECT
    DATABASE() AS database_name,
    @@port AS server_port,
    VERSION() AS server_version;

USE kidspace;

SELECT
    u.user_id,
    u.name,
    u.email,
    COUNT(o.order_id) AS orders_count
FROM users AS u
         LEFT JOIN orders AS o
                   ON u.user_id = o.user_id
WHERE u.user_id IN (1, 2, 3)
GROUP BY
    u.user_id,
    u.name,
    u.email;

DELETE FROM users
WHERE user_id IN (1);

UPDATE users
SET role_id = 2
WHERE email = 'admin@kidspace.ua';

SELECT
    user_id,
    name,
    email,
    role_id
FROM users
ORDER BY user_id;

USE kidspace;

START TRANSACTION;

DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM users;

COMMIT;

ALTER TABLE order_items AUTO_INCREMENT = 1;
ALTER TABLE orders AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 1;