<?php
// api/get_orders.php
header('Content-Type: application/json');

$db = new SQLite3(__DIR__ . '/../db.sqlite');

$orders = [];
$result = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $orderId = $row['id'];
    $itemsResult = $db->query("SELECT * FROM order_items WHERE order_id = $orderId");
    $items = [];
    while ($item = $itemsResult->fetchArray(SQLITE3_ASSOC)) {
        $items[] = $item;
    }
    $row['items'] = $items;
    $orders[] = $row;
}

echo json_encode($orders);
?>