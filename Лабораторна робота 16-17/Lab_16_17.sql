CREATE DATABASE IF NOT EXISTS avto
    CHARACTER SET utf8mb4;

USE avto;

CREATE TABLE auto (
                      `key` VARCHAR(10) PRIMARY KEY,
                      marka VARCHAR(50),
                      year DATE,
                      color VARCHAR(30),
                      cost DECIMAL(10,2)
);

CREATE TABLE supplier (
                          supplierid INT AUTO_INCREMENT PRIMARY KEY,
                          name VARCHAR(100),
                          phone VARCHAR(20)
);

CREATE TABLE auto_parts (
                            partid INT AUTO_INCREMENT PRIMARY KEY,
                            name VARCHAR(100),
                            price DECIMAL(10,2)
);

CREATE TABLE supply (
                        supplyid INT AUTO_INCREMENT PRIMARY KEY,
                        supplierid INT,
                        partid INT,
                        quantity INT,
                        FOREIGN KEY (supplierid) REFERENCES supplier(supplierid),
                        FOREIGN KEY (partid) REFERENCES auto_parts(partid)
);

INSERT INTO auto VALUES
                     ('A1', 'Toyota', '2015-05-10', 'White', 15000),
                     ('A2', 'Audi', '2018-03-15', 'Black', 22000),
                     ('A3', 'Volkswagen', '2016-07-20', 'Grey', 17000);

INSERT INTO supplier (name, phone) VALUES
                                       ('Auto Service', '0501234567'),
                                       ('Auto Parts', '0671234567');

INSERT INTO auto_parts (name, price) VALUES
                                         ('Масляний фільтр', 350),
                                         ('Гальмівні колодки', 1200),
                                         ('Свічка запалювання', 450);

INSERT INTO supply (supplierid, partid, quantity) VALUES
                                                      (1, 1, 20),
                                                      (2, 2, 15),

                                                      (1, 3, 30);

SHOW DATABASES;
