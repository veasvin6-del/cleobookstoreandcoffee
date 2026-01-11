<?php
session_start();

$_SESSION['user'] = $_SESSION['user'] ?? 'pnompenh@bookstore.com';
$_SESSION['branch'] = $_SESSION['branch'] ?? 'Phnom Penh';
$user = $_SESSION['user'];
$branch = $_SESSION['branch'];

// --- Error display ---
$isAjax = isset($_GET['action']) || isset($_POST['action']);
if($isAjax){
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
} else {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

// --- DB setup ---
$conn = new mysqli("localhost","root","");
if($conn->connect_error) die("DB Connection Failed");
$conn->query("CREATE DATABASE IF NOT EXISTS sales_db");
$conn->select_db("sales_db");
$conn->query("
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50),
    sale_date DATETIME,
    branch VARCHAR(50),
    staff VARCHAR(50),
    items TEXT,
    total_qty INT,
    total_khr DECIMAL(12,2),
    total_usd DECIMAL(12,2)
)
");

// --- Load books.csv ---
$csvFile = __DIR__ . "/assets/books.csv";
$books = [];
if(file_exists($csvFile)){
    if(($f = fopen($csvFile,"r"))!==FALSE){
        fgetcsv($f); // skip header
        while(($data=fgetcsv($f))!==FALSE){
            if(count($data)<2) continue;
            $name = trim($data[0]);
            $raw = str_replace([',','KHR',' '],'',trim($data[1]));
            $khr = floatval($raw);
            if($name && $khr>0) $books[] = ['name'=>$name,'khr'=>$khr,'usd'=>round($khr/4000,2)];
        }
        fclose($f);
    }
}

// --- JSON helper ---
function jsonResponse($data){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// --- Save Order ---
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_order'){
    $orderId = $_POST['order_id'] ?? '';
    $items = $_POST['items'] ?? '[]';
    $totalQty = (int)($_POST['total_qty'] ?? 0);
    $totalKHR = (float)($_POST['total_khr'] ?? 0);
    $totalUSD = (float)($_POST['total_usd'] ?? 0);

    $orderFile = __DIR__.'/assets/orders.csv';
    $newFile = !file_exists($orderFile);
    $f = fopen($orderFile,'a');
    if($newFile){
        fputcsv($f,['date','branch','book','khr','usd','qty','subtotal_khr','subtotal_usd']);
    }
    $date = date('Y-m-d H:i:s');
    $decodedItems = json_decode($items,true) ?: [];
    foreach($decodedItems as $i){
        fputcsv($f,[
            $date,
            $_SESSION['branch'] ?? 'Main',
            $i['name'] ?? '',
            $i['khr'] ?? 0,
            $i['usd'] ?? 0,
            $i['qty'] ?? 0,
            ($i['khr'] ?? 0) * ($i['qty'] ?? 0),
            ($i['usd'] ?? 0) * ($i['qty'] ?? 0),
        ]);
    }
    fclose($f);

    jsonResponse(['success'=>true]);
}

// --- AJAX Fetch sales ---
if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['action']??'')==='fetch_sales'){
    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';
    $data = [];

    $file = __DIR__.'/assets/orders.csv';
    if(file_exists($file) && ($f=fopen($file,'r'))!==FALSE){
        $headers = fgetcsv($f);
        while(($r=fgetcsv($f))!==FALSE){
            $date = $r[0];
            $branch = $r[1];
            $book = $r[2];
            $khr = (float)$r[3];
            $usd = (float)$r[4];
            $qty = (int)$r[5];
            $subtotal_khr = (float)$r[6];
            $subtotal_usd = (float)$r[7];

            if($from && $to){
                $d = date('Y-m-d', strtotime($date));
                if($d < $from || $d > $to) continue;
            }

            $found = &$data[$date.'-'.$branch] ?? null;
            if(!$found){
                $data[$date.'-'.$branch] = [
                    'order_id'=>$date,
                    'sale_date'=>$date,
                    'branch'=>$branch,
                    'staff'=>'System',
                    'items'=>[],
                    'total_qty'=>0,
                    'total_khr'=>0,
                    'total_usd'=>0
                ];
                $found = &$data[$date.'-'.$branch];
            }

            $found['items'][] = $book.' x'.$qty;
            $found['total_qty'] += $qty;
            $found['total_khr'] += $subtotal_khr;
            $found['total_usd'] += $subtotal_usd;
        }
        fclose($f);

        // Flatten items array to string
        foreach($data as &$o){
            $o['items'] = implode(', ', $o['items']);
        }
        $data = array_values($data);
    }

    jsonResponse($data);
}

// --- Fetch summary ---
if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['action']??'')==='fetch_summary'){
    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';
    $totalOrders = $totalQty = $totalKHR = $totalUSD = 0;

    $file = __DIR__.'/assets/orders.csv';
    if(file_exists($file) && ($f=fopen($file,'r'))!==FALSE){
        fgetcsv($f); // skip headers
        $orders=[];
        while(($r=fgetcsv($f))!==FALSE){
            $date = $r[0];
            if($from && $to){
                $d = date('Y-m-d', strtotime($date));
                if($d < $from || $d > $to) continue;
            }
            $oid = $date.'-'.$r[1];
            if(!isset($orders[$oid])) $orders[$oid]=['qty'=>0,'khr'=>0,'usd'=>0];
            $orders[$oid]['qty'] += (int)$r[5];
            $orders[$oid]['khr'] += (float)$r[6];
            $orders[$oid]['usd'] += (float)$r[7];
        }
        fclose($f);
        $totalOrders += count($orders);
        foreach($orders as $o){
            $totalQty += $o['qty'];
            $totalKHR += $o['khr'];
            $totalUSD += $o['usd'];
        }
    }

    jsonResponse([
        'orders'=>$totalOrders,
        'qty'=>$totalQty,
        'khr'=>$totalKHR,
        'usd'=>$totalUSD
    ]);
}


// --- Fetch summary ---
if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['action']??'')==='fetch_summary'){
    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';
    $totalOrders = $totalQty = $totalKHR = $totalUSD = 0;

    // --- CSV ---
    $file = __DIR__.'/assets/orders.csv';
    if(file_exists($file) && ($f=fopen($file,'r'))!==FALSE){
        fgetcsv($f);
        $orders=[];
        while(($r=fgetcsv($f))!==FALSE){
            $date = $r[1];
            if($from && $to){
                $d = date('Y-m-d', strtotime($date));
                if($d < $from || $d > $to) continue;
            }
            $oid = $r[0];
            if(!isset($orders[$oid])) $orders[$oid]=['qty'=>0,'khr'=>0,'usd'=>0];
            $orders[$oid]['qty'] += (int)$r[5];
            $orders[$oid]['khr'] += floatval($r[6]);
            $orders[$oid]['usd'] += floatval($r[7]);
        }
        fclose($f);
        $totalOrders += count($orders);
        foreach($orders as $o){
            $totalQty += $o['qty'];
            $totalKHR += $o['khr'];
            $totalUSD += $o['usd'];
        }
    }

    // --- DB ---
    $where = "1";
    if($from && $to){
        $fromSafe = $conn->real_escape_string($from);
        $toSafe = $conn->real_escape_string($to);
        $where = "DATE(sale_date) BETWEEN '$fromSafe' AND '$toSafe'";
    }
    $res = $conn->query("SELECT COUNT(*) AS orders,SUM(total_qty) AS qty,SUM(total_khr) AS khr,SUM(total_usd) AS usd FROM sales WHERE $where");
    if($res){
        $dbSum = $res->fetch_assoc();
        $totalOrders += intval($dbSum['orders']);
        $totalQty += intval($dbSum['qty']);
        $totalKHR += floatval($dbSum['khr']);
        $totalUSD += floatval($dbSum['usd']);
    }

    jsonResponse([
        'orders'=>$totalOrders,
        'qty'=>$totalQty,
        'khr'=>$totalKHR,
        'usd'=>$totalUSD
    ]);
}

// --- Clear all data ---
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='clear_all_data'){
    $csvFile = __DIR__.'/assets/orders.csv';
    if(file_exists($csvFile)) unlink($csvFile);
    $conn->query("TRUNCATE TABLE sales");
    jsonResponse(['success'=>true]);
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>📊 Sales Dashboard</title>
<style>
/* --- General --- */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
body{
    font-family: 'Inter', sans-serif;
    margin:0;
    background:#f0f2f5;
    color:#222;
}
.page{
    display:grid;
    grid-template-columns:320px 1fr;
    gap:16px;
    height:100vh;
    padding:16px;
    box-sizing:border-box;
}
.sidebar{
    background:#fff;
    padding:20px;
    border-radius:16px;
    box-shadow:0 8px 25px rgba(0,0,0,0.08);
    display:flex;
    flex-direction:column;
    gap:16px;
}
.sidebar h2{
    margin:0 0 10px 0;
    font-size:1.3rem;
    color:#3454d1;
}
.sidebar select,input,button{
    width:100%;
    padding:10px;
    margin-bottom:10px;
    border-radius:8px;
    border:1px solid #ccc;
    font-size:0.95rem;
}
.sidebar button{
    background: linear-gradient(90deg,#0dcaf0,#00bcd4);
    color:#fff;
    border:none;
    font-weight:600;
    cursor:pointer;
    transition:0.2s;
}
.sidebar button:hover{
    background: linear-gradient(90deg,#00bcd4,#0aa5c1);
}
#currentOrder{
    flex:1;
    overflow-y:auto;
    background:#f8f9fa;
    padding:10px;
    border-radius:8px;
    font-size:0.95rem;
}
#currentOrder ul{
    list-style:none;
    padding:0;
    margin:0;
}
#currentOrder li{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:6px 0;
    border-bottom:1px solid #eee;
}
#currentOrder li button{
    background:#e74c3c;
    color:#fff;
    border:none;
    border-radius:4px;
    padding:2px 6px;
    cursor:pointer;
}

/* --- Main dashboard --- */
.main{
    display:flex;
    flex-direction:column;
    gap:16px;
    overflow:auto;
}
.grid{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:10px;
}
.box{
    padding:16px;
    border-radius:12px;
    text-align:center;
    font-weight:700;
    color:#fff;
    transition:0.2s;
    box-shadow:0 4px 12px rgba(0,0,0,0.05);
}
.box:nth-child(1){ background: linear-gradient(90deg,#6a11cb,#2575fc); }
.box:nth-child(2){ background: linear-gradient(90deg,#ff416c,#ff4b2b); }
.box:nth-child(3){ background: linear-gradient(90deg,#f7971e,#ffd200); color:#000; }
.box:nth-child(4){ background: linear-gradient(90deg,#00c6ff,#0072ff); }
.box:hover{ opacity:0.9; }
.card{
    background:#fff;
    padding:16px;
    border-radius:12px;
    box-shadow:0 6px 25px rgba(0,0,0,0.05);
}

/* --- Table --- */
table{
    width:100%;
    border-collapse:collapse;
    min-width:700px;
}
th,td{
    border:1px solid #ddd;
    padding:10px;
    font-size:0.95rem;
    text-align:left;
}
th{
    background:#3454d1;
    color:#fff;
    position:sticky;
    top:0;
}
tbody tr:nth-child(even){ background:#f8f8f8; }
tbody tr:hover{ background:#e3f2fd; }
.empty{
    padding:30px;
    text-align:center;
    color:#888;
    font-size:1rem;
}
</style>
</head>
<body>

<div class="page">
    <!-- Sidebar: New Order -->
    <div class="sidebar">
        <h2>🛒 New Order</h2>
        <select id="bookSelect"><option value="">-- Select Book --</option>
            <?php foreach($books as $i=>$b): ?>
            <option value="<?= $i ?>"><?= htmlspecialchars($b['name']).' - '.number_format($b['khr']).' KHR' ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" id="qty" value="1" min="1">
        <button id="addBtn">➕ Add</button>
        <button id="saveBtn">💾 Save Order</button>
        <button id="clearDataBtn" style="background:#e74c3c;">🗑️ Clear All Data</button>
        <div id="currentOrder">No items in order.</div>
    </div>

    <!-- Main: Dashboard -->
    <div class="main">
        <!-- Summary -->
        <div class="grid">
            <div class="box" id="sumOrders">🧾 Orders<br><b>0</b></div>
            <div class="box" id="sumQty">📦 Total Qty<br><b>0</b></div>
            <div class="box" id="sumKHR">💰 KHR<br><b>0</b></div>
            <div class="box" id="sumUSD">💵 USD<br><b>0</b></div>
        </div>

        <!-- Filter -->
        <div class="card">
            From: <input type="date" id="from">
            To: <input type="date" id="to">
            <button onclick="loadDashboard()">Filter</button>
        </div>

        <!-- Table -->
        <div class="card" style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Order</th><th>Date</th><th>Branch</th><th>Staff</th>
                        <th>Items</th><th>Qty</th><th>KHR</th><th>USD</th>
                    </tr>
                </thead>
                <tbody id="dashboardBody">
                    <tr><td colspan="9" class="empty">📭 No sales yet</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let books = <?= json_encode($books) ?>;
let order = [];

function renderOrder() {
    const div = document.querySelector('#currentOrder');
    if (order.length === 0) {
        div.innerHTML = 'No items in order.';
        return;
    }
    let html = '<ul>';
    let totalQty = 0, totalKHR = 0, totalUSD = 0;
    order.forEach((i, idx) => {
        let subKHR = i.khr * i.qty, subUSD = i.usd * i.qty;
        totalQty += i.qty; totalKHR += subKHR; totalUSD += subUSD;
        html += `<li>${i.name} x ${i.qty} | ${subKHR.toLocaleString()} KHR / ${subUSD.toFixed(2)} USD
                 <button onclick="removeItem(${idx})">x</button></li>`;
    });
    html += `</ul><b>Total:</b> ${totalQty} | ${totalKHR.toLocaleString()} KHR / ${totalUSD.toFixed(2)} USD`;
    div.innerHTML = html;
}

function removeItem(idx) {
    order.splice(idx, 1);
    renderOrder();
}

document.querySelector('#addBtn').onclick = () => {
    let idx = document.querySelector('#bookSelect').value;
    let qty = parseInt(document.querySelector('#qty').value);
    if (idx === '') { alert('Select book'); return; }
    if (qty < 1) { alert('Enter quantity'); return; }
    let b = books[idx];
    let exist = order.find(o => o.name === b.name);
    if (exist) { exist.qty += qty; } else { order.push({ name: b.name, khr: b.khr, usd: b.usd, qty: qty }); }
    renderOrder();
};

document.querySelector('#saveBtn').onclick = async () => {
    if (order.length === 0) { alert('Order empty'); return; }

    let totalQty = 0, totalKHR = 0, totalUSD = 0;
    order.forEach(i => { totalQty += i.qty; totalKHR += i.qty * i.khr; totalUSD += i.qty * i.usd; });

    let orderId = 'ORD-' + Date.now();

    try {
        let res = await fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'save_order',
                order_id: orderId,
                items: JSON.stringify(order),
                total_qty: totalQty,
                total_khr: totalKHR,
                total_usd: totalUSD
            })
        });
        let json = await res.json();
        if (json.success) {
            order = [];
            renderOrder();
            await loadDashboard();
        }
    } catch (err) {
        console.error('Error saving order:', err);
    }
};

async function loadDashboard() {
    const from = document.querySelector('#from')?.value || '';
    const to = document.querySelector('#to')?.value || '';

    // --- Fetch sales ---
    let salesData = [];
    try {
        const res = await fetch(`?action=fetch_sales&from=${from}&to=${to}`);
        salesData = await res.json();
    } catch (err) {
        console.error('Failed to fetch sales:', err);
        salesData = [];
    }

    const tbody = document.querySelector('#dashboardBody');
    if (!Array.isArray(salesData) || salesData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="empty">📭 No sales yet</td></tr>';
    } else {
        tbody.innerHTML = salesData.map((r, idx) => {
            let items = '';
            try {
                if (typeof r.items === 'string') {
                    items = r.items;
                } else if (Array.isArray(r.items)) {
                    items = r.items.map(i => `${i.name || ''} x${i.qty || 0}`).join(', ');
                } else {
                    const arr = JSON.parse(r.items || '[]');
                    items = arr.map(i => `${i.name || ''} x${i.qty || 0}`).join(', ');
                }
            } catch (e) { items = ''; }

            return `<tr>
                        <td>${idx + 1}</td>
                        <td>${r.order_id || ''}</td>
                        <td>${r.sale_date || ''}</td>
                        <td>${r.branch || ''}</td>
                        <td>${r.staff || ''}</td>
                        <td>${items}</td>
                        <td>${r.total_qty || 0}</td>
                        <td>${parseFloat(r.total_khr || 0).toLocaleString()}</td>
                        <td>${parseFloat(r.total_usd || 0).toFixed(2)}</td>
                    </tr>`;
        }).join('');
    }

    // --- Fetch summary ---
    try {
        const res = await fetch(`?action=fetch_summary&from=${from}&to=${to}`);
        const sum = await res.json();
        document.querySelector('#sumOrders b').textContent = sum.orders || 0;
        document.querySelector('#sumQty b').textContent = sum.qty || 0;
        document.querySelector('#sumKHR b').textContent = parseFloat(sum.khr || 0).toLocaleString();
        document.querySelector('#sumUSD b').textContent = parseFloat(sum.usd || 0).toFixed(2);
    } catch (err) {
        console.error('Failed to fetch summary:', err);
    }
}

renderOrder();
loadDashboard();

document.querySelector('#clearDataBtn').onclick = async () => {
    if (!confirm("⚠️ This will delete ALL orders from CSV and database. Continue?")) return;

    try {
        const res = await fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'clear_all_data' })
        });
        const json = await res.json();
        if (json.success) {
            alert("All data cleared!");
            order = [];
            renderOrder();
            await loadDashboard();
        } else {
            alert("Failed to clear data.");
        }
    } catch (err) {
        console.error('Failed to clear data:', err);
    }
};
</script>

</body>
</html>
