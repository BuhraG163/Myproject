<?php
// api/save_order.php (PDO SQLite версия)
header('Content-Type: application/json');

try {
    // Подключаемся к базе данных SQLite через PDO
    $db = new PDO('sqlite:' . __DIR__ . '/../db.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Создаём таблицы, если их нет
    $db->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            total_base REAL,
            total_vat REAL,
            total_with_vat REAL
        )
    ");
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

    // Получаем данные из POST-запроса
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['products']) || !is_array($input['products'])) {
        echo json_encode(['success' => false, 'error' => 'Некорректные данные']);
        exit;
    }

    $products = $input['products'];

    // Рассчитываем итоги
    $totalBase = 0;
    $totalVat = 0;
    foreach ($products as $item) {
        $base = $item['price'] * $item['quantity'];
        $vat = $base * $item['vat'] / 100;
        $totalBase += $base;
        $totalVat += $vat;
    }
    $totalWithVat = $totalBase + $totalVat;

    // Начинаем транзакцию
    $db->beginTransaction();

    // Вставляем заказ
    $stmt = $db->prepare("INSERT INTO orders (total_base, total_vat, total_with_vat) VALUES (:base, :vat, :total)");
    $stmt->execute([
        ':base' => $totalBase,
        ':vat' => $totalVat,
        ':total' => $totalWithVat
    ]);
    $orderId = $db->lastInsertId();

    // Вставляем позиции
    $stmt = $db->prepare("INSERT INTO order_items (order_id, product_name, price, quantity, vat_rate, base_sum, vat_sum, total_sum) 
                          VALUES (:order_id, :name, :price, :quantity, :vat, :base, :vat_sum, :total)");

    foreach ($products as $item) {
        $base = $item['price'] * $item['quantity'];
        $vat = $base * $item['vat'] / 100;
        $total = $base + $vat;

        $stmt->execute([
            ':order_id' => $orderId,
            ':name' => $item['name'],
            ':price' => $item['price'],
            ':quantity' => $item['quantity'],
            ':vat' => $item['vat'],
            ':base' => $base,
            ':vat_sum' => $vat,
            ':total' => $total
        ]);
    }

    $db->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId]);

} catch (Exception $e) {
    if (isset($db)) $db->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>