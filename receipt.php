<?php
session_start();

// ---------------- TEMP USER ----------------
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = ['id' => 1, 'name' => 'cashier'];
}
$cashier = $_SESSION['user']['name'] ?? 'cashier';

// ---------------- SHOP NAME ----------------
if (!isset($_SESSION['shop_name'])) {
    $_SESSION['shop_name'] = "Cleo Cafe and Bookstore";
}
$shopName = $_SESSION['shop_name'];

// ---------------- AJAX HANDLER ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $orderFile = __DIR__ . "/assets/orders.csv";

    // ----- Update Shop Name -----
    if (isset($_POST['update_shop_name'])) {
        $newName = trim($_POST['update_shop_name']);
        $_SESSION['shop_name'] = $newName ?: $shopName;
        echo json_encode(['success' => true, 'name' => $_SESSION['shop_name']]);
        exit;
    }

    // ----- Delete Order by Date -----
    if (isset($_POST['delete_order'])) {
        $id = trim($_POST['delete_order']);
        if ($id !== '') {

            $rows = [];

            // Read all existing orders
            if (file_exists($orderFile) && is_readable($orderFile)) {
                if (($h = fopen($orderFile, 'r')) !== false) {
                    $header = fgetcsv($h); // read header
                    while (($d = fgetcsv($h)) !== false) {
                        $rows[] = $d;
                    }
                    fclose($h);
                }
            }

            // Write back all rows except the one to delete
            $fp = fopen($orderFile, 'w');
            fputcsv($fp, ['date','book','khr','usd','qty','sub_khr','sub_usd','branch']); // include branch in header
            foreach ($rows as $d) {
                if (($d[0] ?? '') !== $id) { // skip the order to delete
                    fputcsv($fp, $d);
                }
            }
            fclose($fp);
        }

        echo json_encode(['success' => true]);
        exit;
    }
}
?>


<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?=htmlspecialchars($shopName)?> - POS Orders</title>
<style>
body{font-family:Segoe UI,Tahoma,sans-serif;background:#f4f4f4;margin:0;padding:0;}
header{display:flex;align-items:center;justify-content:center;position:sticky;top:0;background:#fff;padding:10px 20px;box-shadow:0 2px 8px rgba(0,0,0,.1);z-index:100;}
header img{height:50px;margin-right:10px;}
header h1{margin:0;font-size:24px;}
#editShopBtn{position:absolute;right:20px;padding:6px 12px;background:#f39c12;color:#fff;border:none;border-radius:5px;cursor:pointer;}
.table-wrap{margin:20px;max-height:60vh;overflow:auto;border-radius:8px;}
table{width:100%;border-collapse:collapse;background:#fff;}
th,td{padding:10px;border-bottom:1px solid #ddd;}
th{background:#3498db;color:#fff;text-align:left;}
.action-btn{padding:6px 10px;border:none;border-radius:4px;color:#fff;cursor:pointer;}
.view-btn{background:#2980b9;}
.print-btn{background:#27ae60;}
.delete-btn{background:#e74c3c;}
.receipt-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);justify-content:center;align-items:flex-start;padding-top:20px;z-index:9999;}
.receipt-content{width:380px;max-width:95%;background:#fff;padding:15px;border-radius:10px;font-family:monospace;overflow:hidden;}
.receipt-header{text-align:center;}
.receipt-header img{width:70px;}
.receipt-header h2{margin:5px 0;}
#modalItemsTable{width:100%;border-collapse:collapse;}
#modalItemsTable th,#modalItemsTable td{border-bottom:1px dashed #ccc;padding:6px;word-wrap:break-word;}
#modalItemsTable th{text-align:left;}
#modalItemsTable td:nth-child(2),#modalItemsTable td:nth-child(3),#modalItemsTable td:nth-child(4){text-align:center;}
#closeReceiptBtn{width:100%;padding:8px;margin-top:10px;border:none;background:#555;color:#fff;border-radius:5px;cursor:pointer;}
@media print{body *{visibility:hidden}.receipt-modal,.receipt-modal *{visibility:visible}.receipt-modal{position:absolute;top:0;left:0;width:100%;padding:0;margin:0}.receipt-content{width:100%;max-width:100%;padding:5px;font-size:14pt}#closeReceiptBtn{display:none;}}
</style>
</head>
<body>

<header>
    <div style="display:flex;align-items:center">
        <img src="logo.png">
        <h1 id="shopName"><?=htmlspecialchars($shopName)?></h1>
    </div>
    <button id="editShopBtn">Edit Name</button>
</header>

<div class="table-wrap">
<table id="ordersTable">
<thead>
<tr>
    <th>ID</th>
    <th>Date / Order ID</th>
    <th>Branch</th>
    <th>Qty</th>
    <th>KHR</th>
    <th>USD</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php
$orderFile = __DIR__ . "/assets/orders.csv";
$rows = [];

// --- Read CSV ---
if (file_exists($orderFile) && is_readable($orderFile)) {
    if (($h = fopen($orderFile,"r")) !== false) {
        fgetcsv($h); // skip header
        while (($d = fgetcsv($h)) !== false) {
            if (count($d) < 5) continue;
            $rows[] = [
            'date'    => $d[0],
            'branch'  => !empty($d[1]) ? $d[1] : 'Main',
            'book'    => $d[2] ?? 'Unknown', // add this line
            'khr'     => (float)($d[3] ?? 0),
            'usd'     => (float)($d[4] ?? 0),
            'qty'     => (int)($d[5] ?? 0),
            'sub_khr' => (float)($d[6] ?? 0),
            'sub_usd' => (float)($d[7] ?? 0),
];

        }
        fclose($h);
    }
}

// --- Group orders by date + branch ---
$groupedOrders = [];
foreach ($rows as $r) {
    if ($r['qty'] <= 0) continue;
    $key = $r['date'] . '|' . $r['branch'];
    if (!isset($groupedOrders[$key])) {
        $groupedOrders[$key] = [
            'date'      => $r['date'],
            'branch'    => $r['branch'],
            'total_qty' => 0,
            'total_khr' => 0,
            'total_usd' => 0,
            'items'     => [],
        ];
    }
    $groupedOrders[$key]['items'][] = $r;
    $groupedOrders[$key]['total_qty'] += $r['qty'];
    $groupedOrders[$key]['total_khr'] += $r['sub_khr'];
    $groupedOrders[$key]['total_usd'] += $r['sub_usd'];
}

// --- Display table ---
$i = 1;
foreach ($groupedOrders as $order):
?>
<tr data-id="<?= htmlspecialchars($order['date']) ?>|<?= htmlspecialchars($order['branch']) ?>">
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($order['date']) ?></td>
    <td><?= htmlspecialchars($order['branch']) ?></td>
    <td><?= $order['total_qty'] ?></td>
    <td><?= number_format($order['total_khr']) ?></td>
    <td><?= number_format($order['total_usd'],2) ?></td>
    <td>
        <button class="action-btn view-btn">View</button>
        <button class="action-btn print-btn">Print</button>
        <button class="action-btn delete-btn">Delete</button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>


<!-- Receipt Modal -->
<div class="receipt-modal" id="receiptModal">
<div class="receipt-content">
    <div class="receipt-header">
        <img src="logo.png">
        <h2 id="modalShopName"><?=$shopName?></h2>
    </div>
    <p>Cashier: <span id="modalCashier"></span></p>
    <p>Date: <span id="modalDate"></span></p>
    <p>Branch: <span id="modalBranch"></span></p>
    <hr>
    <table id="modalItemsTable">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>KHR</th>
                <th>USD</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <hr>
    <p>Total Qty: <span id="modalQty"></span></p>
    <p>Total: <span id="modalTotal"></span></p>
    <p style="text-align:center;">🙏 Thank you so much!</p>
    <button id="closeReceiptBtn">Close</button>
</div>
</div>

<script>
const orders = <?= json_encode($groupedOrders) ?>;
const cashier = "<?= $cashier ?>";

// Close modal
function closeReceipt() { 
    document.getElementById('receiptModal').style.display = 'none'; 
}

// Show receipt modal
function showReceipt(id, autoPrint = false){
    const items = orders[id]?.items;
    if(!items) return;

    const tbody = document.querySelector("#modalItemsTable tbody");
    tbody.innerHTML = "";

    let totalQty = 0, totalKHR = 0, totalUSD = 0;

    items.forEach(i => {
        totalQty += i.qty;
        totalKHR += i.sub_khr;
        totalUSD += i.sub_usd;

        const tr = document.createElement("tr");
        tr.innerHTML = `
            <td>${i.book}</td>
            <td style="text-align:center;">${i.qty}</td>
            <td style="text-align:center;">${i.sub_khr.toLocaleString()}</td>
            <td style="text-align:center;">${i.sub_usd.toFixed(2)}</td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('modalCashier').textContent = cashier;
    document.getElementById('modalDate').textContent   = id.split('|')[0];
    document.getElementById('modalBranch').textContent = id.split('|')[1];
    document.getElementById('modalQty').textContent    = totalQty;
    document.getElementById('modalTotal').textContent  = "KHR " + totalKHR.toLocaleString() + " | USD " + totalUSD.toFixed(2);

    document.getElementById('receiptModal').style.display = 'flex';

   if (autoPrint) {
    const tr = document.querySelector(`tr[data-id='${id}']`);
    const modal = document.getElementById('receiptModal');

    // temporarily show modal
    modal.style.display = 'flex';

    // listen for print events
    const mediaQueryList = window.matchMedia('print');
    const afterPrintHandler = (mql) => {
        if (!mql.matches) { // finished printing
            modal.style.display = 'none';
            if (tr) tr.remove();
            mediaQueryList.removeEventListener('change', afterPrintHandler);
        }
    };
    mediaQueryList.addEventListener('change', afterPrintHandler);

    setTimeout(() => {
        window.print(); // start print
    }, 200); // slightly longer timeout for rendering
}
}
// ---------- EVENT DELEGATION FOR BUTTONS ----------
document.getElementById('ordersTable').addEventListener('click', e => {
    const tr = e.target.closest('tr');
    if(!tr) return;

    const id = tr.dataset.id;

    if(e.target.classList.contains('view-btn')){
        showReceipt(id, false);
    }

    if(e.target.classList.contains('print-btn')){
        showReceipt(id, true);
    }

    if(e.target.classList.contains('delete-btn')){
        if(confirm("Delete this order?")){
            fetch("", {
                method: "POST",
                headers: {"Content-Type":"application/x-www-form-urlencoded"},
                body: "delete_order=" + encodeURIComponent(id.split('|')[0])
            }).then(() => location.reload());
        }
    }
});

// Close modal button
document.getElementById('closeReceiptBtn').onclick = closeReceipt;

// Edit shop name
document.getElementById('editShopBtn').onclick = () => {
    const newName = prompt("Shop name:", document.getElementById('shopName').textContent);
    if(newName){
        fetch("", {
            method: "POST",
            headers: {"Content-Type":"application/x-www-form-urlencoded"},
            body: "update_shop_name=" + encodeURIComponent(newName)
        }).then(r => r.json()).then(d => {
            document.getElementById('shopName').textContent = d.name;
            document.getElementById('modalShopName').textContent = d.name;
        });
    }
};
</script>


</body>
</html>
