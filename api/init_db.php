<?php
// api/init_db.php
$db = new SQLite3(__DIR__ . '/../db.sqlite');

// Создание таблицы заказов
$db->exec("
    CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        total_base REAL,
        total_vat REAL,
        total_with_vat REAL
    )
");

// Создание таблицы позиций заказа
$db->exec("
    CREATE TABLE IF NOT EXISTS order_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER,
        product_name TEXT,
        price REAL,
        quantity INTEGER,
        vat_rate INTEGER,
        base_sum REAL,
        vat_sum REAL,
        total_sum REAL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    )
");

echo "База данных инициализирована.";
?>