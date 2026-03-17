<?php
// orders.php - просмотр сохранённых заказов
try {
    $db = new PDO('sqlite:' . __DIR__ . '/db.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $orders = $db->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>История заказов</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body { height: 100%; }
        body { display: flex; flex-direction: column; }
        .container { flex: 1; }
        footer {
            background-color: #1e1e1e;
            color: #aaa;
            text-align: center;
            padding: 15px 0;
            border-top: 1px solid #333;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <h1 class="text-center mb-4">📦 История заказов</h1>
        <div class="text-end mb-3">
            <a href="index.html" class="btn btn-primary">← Назад</a>
        </div>
        
        <?php if (empty($orders)): ?>
            <p class="text-center text-muted">Пока нет сохранённых заказов.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): 
                $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmt->execute([$order['id']]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
                <div class="card mb-3">
                    <div class="card-header">
                        Заказ #<?= $order['id'] ?> от <?= $order['created_at'] ?>
                        <span class="badge bg-success float-end"><?= number_format($order['total_with_vat'], 2) ?> ₽</span>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>Товар</th>
                                    <th>Цена</th>
                                    <th>Кол-во</th>
                                    <th>НДС</th>
                                    <th>Сумма без НДС</th>
                                    <th>НДС</th>
                                    <th>Сумма с НДС</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                    <td><?= number_format($item['price'], 2) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><?= $item['vat_rate'] ?>%</td>
                                    <td><?= number_format($item['base_sum'], 2) ?></td>
                                    <td><?= number_format($item['vat_sum'], 2) ?></td>
                                    <td><?= number_format($item['total_sum'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p class="mb-1"><strong>Сумма без НДС:</strong> <?= number_format($order['total_base'], 2) ?> ₽</p>
                        <p class="mb-1"><strong>Общий НДС:</strong> <?= number_format($order['total_vat'], 2) ?> ₽</p>
                        <p class="mb-0"><strong>Итого с НДС:</strong> <?= number_format($order['total_with_vat'], 2) ?> ₽</p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <footer>
        сделано by: BuhtaG | Ninekuni | Wolfgang | sleepyswagg
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>