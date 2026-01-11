<?php
session_start();
$_SESSION['user'] = $_SESSION['user'] ?? 'pnompenh@bookstore.com';
$_SESSION['branch'] = $_SESSION['branch'] ?? 'Phnom Penh';

$user   = $_SESSION['user'];
$branch = $_SESSION['branch'];
$role   = 'admin';

$orderFile = __DIR__ . "/assets/orders.csv";
$orders = [];

/**
 * READ ORDERS FROM CSV
 * CSV COLUMNS: date, branch, book, khr, usd, qty, subtotal_khr, subtotal_usd, staff
 */
if (file_exists($orderFile)) {
    if (($handle = fopen($orderFile, 'r')) !== false) {

        $header = fgetcsv($handle); // skip header

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($row) < 5) continue;

            $qty = intval($row[5] ?? 0);
            if ($qty <= 0) continue;

            $orders[] = [
                'date'         => $row[0],
                'branch'       => $row[1] ?? 'Main',
                'book'         => $row[2] ?? '',
                'khr'          => floatval($row[3] ?? 0),
                'usd'          => floatval($row[4] ?? 0),
                'qty'          => $qty,
                'subtotal_khr' => floatval($row[6] ?? 0),
                'subtotal_usd' => floatval($row[7] ?? 0),
                'staff'        => $row[8] ?? 'System',
            ];
        }

        fclose($handle);
    }
}

/**
 * GROUP ORDERS BY DATE + STAFF + BRANCH
 */
$groupedOrders = [];
foreach ($orders as $o) {
    $key = $o['date'] . '|' . $o['staff'] . '|' . $o['branch'];

    if (!isset($groupedOrders[$key])) {
        $groupedOrders[$key] = [
            'date'       => $o['date'],
            'staff'      => $o['staff'],
            'branch'     => $o['branch'],
            'total_qty'  => 0,
            'total_khr'  => 0,
            'total_usd'  => 0,
            'items'      => []
        ];
    }

    $groupedOrders[$key]['items'][] = $o;
    $groupedOrders[$key]['total_qty'] += $o['qty'];
    $groupedOrders[$key]['total_khr'] += $o['subtotal_khr'];
    $groupedOrders[$key]['total_usd'] += $o['subtotal_usd'];
}

/**
 * FILTER DATA FOR DROPDOWNS
 */
$allStaff  = array_unique(array_map(fn($o) => $o['staff'], $orders));
$allBranch = array_unique(array_map(fn($o) => $o['branch'], $orders));
sort($allStaff);
sort($allBranch);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin: Order History</title>
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<style>
body { font-family:'Inter',sans-serif; background:#f2f5f7; margin:0; padding:20px; }
h1 { font-weight:700; color:#1e293b; text-align:center; margin-bottom:12px; }

.table-card { background:#fff; border-radius:12px; box-shadow:0 10px 20px rgba(0,0,0,0.08); overflow-x:auto; padding:20px; }
table { width:100%; border-collapse:collapse; }
th { background: linear-gradient(90deg,#0ea5e9,#3b82f6); color:#fff; font-weight:600; padding:12px; text-align:center; border-radius:8px 8px 0 0; }
td { padding:10px; text-align:center; color:#334155; }
tr:hover td { background:#f1f5f9; }

.badge-staff { background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:12px; font-size:0.85rem; }
.badge-branch { background:#dcfce7; color:#15803d; padding:3px 8px; border-radius:12px; font-size:0.85rem; }

.button { padding:8px 16px; border-radius:8px; font-weight:600; cursor:pointer; border:none; color:white; transition:all 0.2s; }
.button-blue { background:#0ea5e9; }
.button-blue:hover { background:#0284c7; }
.button-green { background:#22c55e; }
.button-green:hover { background:#16a34a; }
.button-red { background:#ef4444; }
.button-red:hover { background:#b91c1c; }
.button-gray { background:#64748b; }
.button-gray:hover { background:#475569; }

.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:50; }
.modal-card { background:white; border-radius:16px; box-shadow:0 15px 30px rgba(0,0,0,0.15); padding:20px; width:90%; max-width:800px; animation:fadeIn 0.25s ease-in-out; position:relative; }

.filter-panel { display:flex; flex-wrap:wrap; justify-content:center; gap:12px; margin-bottom:12px; align-items:center; }
.filter-panel select, .filter-panel input[type=date] { padding:8px; border-radius:8px; border:1px solid #cbd5e1; }
</style>
</head>
<body>

<h1>📜 Admin: Order History & Audit</h1>

<div class="filter-panel">
    <button class="button button-gray" onclick="filterByRange('1day')">Last 1 Day</button>
    <button class="button button-gray" onclick="filterByRange('1week')">Last 1 Week</button>
    <button class="button button-gray" onclick="filterByRange('1year')">Last 1 Year</button>

    <input type="date" id="filterDateTop" onchange="applyDateTopFilter()" title="Select a date">

    <select id="filterStaffTop" onchange="applyStaffBranchFilter()">
        <option value="">All Staff</option>
        <?php foreach($allStaff as $s) echo "<option>".htmlspecialchars($s)."</option>"; ?>
    </select>

    <select id="filterBranchTop" onchange="applyStaffBranchFilter()">
        <option value="">All Branch</option>
        <?php foreach($allBranch as $b) echo "<option>".htmlspecialchars($b)."</option>"; ?>
    </select>
</div>

<div class="flex justify-center gap-2 mb-6">
    <button class="button button-green" onclick="exportExcel()">Export Excel</button>
    <button class="button button-red" onclick="exportPDF()">Export PDF</button>
</div>

<div class="table-card">
    <table id="ordersTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Staff</th>
                <th>Branch</th>
                <th>Total Qty</th>
                <th>Total KHR</th>
                <th>Total USD</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="ordersBody">
        <?php
        if(empty($groupedOrders)){
            echo '<tr><td colspan="8" class="py-4 text-gray-500">No orders found.</td></tr>';
        } else {
            $i=1;
            foreach($groupedOrders as $key=>$o){
                echo '<tr>';
                echo '<td>'.$i++.'</td>';
                echo '<td>'.$o['date'].'</td>';
                echo '<td><span class="badge-staff">'.htmlspecialchars($o['staff']).'</span></td>';
                echo '<td><span class="badge-branch">'.htmlspecialchars($o['branch']).'</span></td>';
                echo '<td>'.$o['total_qty'].'</td>';
                echo '<td>'.number_format($o['total_khr']).'</td>';
                echo '<td>'.number_format($o['total_usd'],2).'</td>';
                echo '<td><button class="button button-gray" onclick="viewOrder(\''.addslashes($key).'\')">View</button></td>';
                echo '</tr>';
            }
        }
        ?>
        </tbody>
    </table>
</div>

<div id="orderModal" class="modal-bg flex">
  <div class="modal-card">
    <button class="button button-red" style="position:absolute; top:12px; right:16px;" onclick="closeModal()">Close</button>
    <div id="modalBody"></div>
  </div>
</div>

<script>
let orders = <?= json_encode($groupedOrders) ?>;

function viewOrder(key){
    let o = orders[key];
    let html = `<div style="text-align:center; background:#0ea5e9; color:white; padding:14px 0; border-radius:12px 12px 0 0; font-weight:700; font-size:1.2rem; margin-bottom:12px;">
    Order: ${o.date} <br> Staff: ${o.staff} | Branch: ${o.branch} </div>
    <div style="max-height:400px; overflow-y:auto; border:1px solid #cbd5e1; border-radius:8px;">
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
    <thead style="position:sticky; top:0; background:#e2e8f0; font-weight:700; z-index:10;">
        <tr><th>Book</th><th>Qty</th><th>KHR</th><th>USD</th><th>Subtotal KHR</th><th>Subtotal USD</th></tr>
    </thead><tbody>`;
    
    o.items.forEach((it,index)=>{
        let bg = (index%2===0)?"#ffffff":"#f9fafb";
        html += `<tr style="background:${bg};">
            <td>${it.book}</td>
            <td>${it.qty}</td>
            <td>${it.khr}</td>
            <td>${it.usd}</td>
            <td>${it.subtotal_khr}</td>
            <td>${it.subtotal_usd}</td>
        </tr>`;
    });

    html += `<tr style="font-weight:700; background:#e0f2fe;">
        <td>Total</td><td>${o.total_qty}</td><td>-</td><td>-</td>
        <td>${o.total_khr}</td><td>${o.total_usd}</td>
    </tr></tbody></table></div>`;

    document.getElementById('modalBody').innerHTML = html;
    document.getElementById('orderModal').style.display='flex';
}

function closeModal(){ document.getElementById('orderModal').style.display='none'; }

// Filters
function applyDateTopFilter(){ filterTable(); }
function applyStaffBranchFilter(){ filterTable(); }

function filterByRange(range){
    const now = new Date();
    for(let key in orders){
        const orderDate = new Date(orders[key].date);
        let diff = now - orderDate;
        orders[key].show = true;
        if(range==='1day' && diff>86400000) orders[key].show=false;
        if(range==='1week' && diff>7*86400000) orders[key].show=false;
        if(range==='1year' && diff>365*86400000) orders[key].show=false;
    }
    filterTable();
}

function filterTable(){
    const dateInput = document.getElementById('filterDateTop').value;
    const staff = document.getElementById('filterStaffTop').value;
    const branch = document.getElementById('filterBranchTop').value;
    const tbody = document.getElementById('ordersBody');
    tbody.innerHTML='';
    let i=1;
    for(let key in orders){
        const o = orders[key];
        if(o.show===false) continue;
        if(dateInput && o.date.split(' ')[0]!==dateInput) continue;
        if(staff && o.staff!==staff) continue;
        if(branch && o.branch!==branch) continue;
        tbody.innerHTML += `<tr>
            <td>${i++}</td>
            <td>${o.date}</td>
            <td><span class="badge-staff">${o.staff}</span></td>
            <td><span class="badge-branch">${o.branch}</span></td>
            <td>${o.total_qty}</td>
            <td>${o.total_khr.toLocaleString()}</td>
            <td>${o.total_usd.toFixed(2)}</td>
            <td><button class="button button-gray" onclick="viewOrder('${key}')">View</button></td>
        </tr>`;
    }
}

// Export
function exportExcel(){
    const table = document.getElementById('ordersTable');
    const wb = XLSX.utils.table_to_book(table, {sheet:"Orders"});
    XLSX.writeFile(wb, 'orders.xlsx');
}
function exportPDF(){
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.autoTable({ html:'#ordersTable' });
    doc.save('orders.pdf');
}
</script>
</body>
</html>
