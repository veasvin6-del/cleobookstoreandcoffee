<?php
include "db.php";
<link rel="stylesheet" href="assets/style.css">

$user = $_SESSION['user'] ?? null;
if(!$user){ header("Location: login.php"); exit; }

$books = $conn->query("SELECT * FROM books ORDER BY title ASC");
?>

<h2>POS - Welcome <?= $user['name'] ?></h2>

<div id="books">
<?php while($b=$books->fetch_assoc()){ ?>
<div class="book" data-id="<?= $b['id'] ?>" data-title="<?= $b['title'] ?>" data-price="<?= $b['price'] ?>">
<?= $b['title'] ?> - $<?= $b['price'] ?> <button class="add-cart">Add</button>
</div>
<?php } ?>
</div>

<div id="cart">
<h3>Cart</h3>
<table id="cart-table">
<thead>
<tr><th>Book</th><th>Qty</th><th>Price</th><th>Subtotal</th><th>Action</th></tr>
</thead>
<tbody></tbody>
</table>
Total: $<span id="total">0.00</span>
<button id="checkout">Checkout</button>
</div>

<script src="assets/app.js"></script>
