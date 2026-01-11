<?php
require "db.php";
$id = $_GET['id'] ?? 0;

$order = $conn->query("
SELECT o.*, u.email
FROM orders o
JOIN users u ON o.user_id = u.id
WHERE o.id = $id
")->fetch_assoc();

$items = $conn->query("
SELECT b.name, oi.qty, oi.price, oi.total
FROM order_items oi
JOIN books b ON oi.book_id = b.id
WHERE oi.order_id = $id
"); 
?>
<!DOCTYPE html>
<html>
<head><title>Receipt</title></head>
<body>

<h2>Receipt #<?= $order['id'] ?></h2>
<p>Customer: <?= $order['email'] ?></p>
<p>Date: <?= $order['created_at'] ?></p>

<table border="1" cellpadding="6">
<tr><th>Book</th><th>Qty</th><th>Price</th><th>Total</th></tr>
<?php while($i=$items->fetch_assoc()): ?>
<tr>
<td><?= $i['name'] ?></td>
<td><?= $i['qty'] ?></td>
<td>$<?= $i['price'] ?></td>
<td>$<?= $i['total'] ?></td>
</tr>
<?php endwhile; ?>
</table>

<h3>Total: $<?= $order['total'] ?></h3>

<a href="orders.php">← Back</a>

</body>
</html>
