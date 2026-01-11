<?php
session_start();
include "db.php"; // <-- Make sure connection is included

if(!isset($_SESSION['user'])){
    $_SESSION['user'] = 'cashier'; // TEMP for testing
}

// Load books.csv
$csvFile = __DIR__ . "/assets/books.csv";
$books = [];
if(file_exists($csvFile)){
    if (($handle = fopen($csvFile, "r")) !== FALSE) {
        $header = fgetcsv($handle);
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if(count($data) < 2) continue;
            $name = trim($data[0]);
            $raw = str_replace(['KHR',' ',','], '', trim($data[1]));
            $khr = floatval($raw);
            if($name !== '' && $khr > 0){
                $books[] = [
                    'name' => $name,
                    'khr'  => $khr,
                    'usd'  => round($khr / 4000, 2)
                ];
            }
        }
        fclose($handle);
    }
}

// Save order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order'])) {
    $orderData = json_decode($_POST['order'], true);
    $branch = trim($_POST['branch'] ?? 'Main');
    $orderFile = __DIR__ . "/assets/orders.csv";

    // Validate order data
    if (empty($orderData) || !is_array($orderData)) {
        echo json_encode(['success' => false, 'error' => 'Empty or invalid order data']);
        exit;
    }

    // Ensure assets folder exists
    if (!file_exists(dirname($orderFile))) {
        mkdir(dirname($orderFile), 0755, true);
    }

    // Open CSV file for append
    $newFile = !file_exists($orderFile);
    $f = fopen($orderFile, 'a');
    if ($f === false) {
        echo json_encode(['success' => false, 'error' => 'Cannot open orders file']);
        exit;
    }

    // Write header if new file
    if ($newFile) {
        fputcsv($f, ['date', 'branch', 'book', 'khr', 'usd', 'qty', 'subtotal_khr', 'subtotal_usd']);
    }

    $date = date('Y-m-d H:i:s');
    $itemsSaved = 0;

    foreach ($orderData as $item) {
        $name = trim($item['name'] ?? '');
        $qty  = intval($item['qty'] ?? 0);
        $khr  = floatval($item['khr'] ?? 0);
        $usd  = floatval($item['usd'] ?? 0);

        // Skip invalid items
        if ($name === '' || $qty <= 0) continue;

        $subtotal_khr = $khr * $qty;
        $subtotal_usd = $usd * $qty;

        fputcsv($f, [
            $date,
            $branch,
            $name,
            $khr,
            $usd,
            $qty,
            $subtotal_khr,
            $subtotal_usd
        ]);

        $itemsSaved++;
    }

    fclose($f);

    if ($itemsSaved === 0) {
        echo json_encode(['success' => false, 'error' => 'No valid items to save']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'branch'  => $branch,
        'date'    => $date,
        'items_saved' => $itemsSaved
    ]);
    exit;
}
// Load active branches
$branches = [];
if(isset($conn)){
    $res = $conn->query("SELECT branch_name FROM branches WHERE status=1 ORDER BY branch_name ASC");
    while($b = $res->fetch_assoc()){
        $branches[] = $b['branch_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sale Orders</title>
<link href="https://fonts.googleapis.com/css2?family=Battambang&display=swap" rel="stylesheet">
<style>
    
:root{
--bg:#eef1f7;--card:rgba(255,255,255,0.85);--text:#1a1a1a;--muted:#6d7683;
--primary-1:#3454d1;--primary-2:#6a7ffb;--accent:#ff5fa8;
--radius:16px;--blur:16px;--shadow:0 10px 35px rgba(0,0,0,0.08);
--success:#10b981;--danger:#ef4444;--rate:4000;
}
body{margin:0;font-family:"Battambang",sans-serif;background:var(--bg);color:var(--text);}
body::before{content:"";position:fixed;inset:0;z-index:-2;background:url("background.png") center/cover no-repeat;opacity:0.08;}
.topbar{position:sticky;top:0;z-index:100;display:flex;justify-content:center;align-items:center;gap:14px;padding:22px;background:rgba(255,255,255,0.12);backdrop-filter:blur(18px);border-bottom:1px solid rgba(255,255,255,0.15);box-shadow:var(--shadow);}
.topbar h1{margin:0;font-size:30px;font-weight:800;letter-spacing:1px;}
.app{padding:16px;max-width:1180px;margin:auto;}
.controls{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px;}
.btn{padding:10px 16px;border-radius:var(--radius);border:none;cursor:pointer;font-weight:700;transition:0.2s;}
.btn.primary{color:white;background:linear-gradient(120deg,var(--primary-1),var(--primary-2));box-shadow:0 6px 20px rgba(52,84,209,0.25);}
.btn.primary:hover{transform:scale(1.05);}
.search{flex:1;display:flex;align-items:center;gap:8px;padding:10px 16px;background:var(--card);border-radius:var(--radius);border:1px solid rgba(0,0,0,0.06);box-shadow:var(--shadow);}
.search input{flex:1;border:none;background:transparent;font-size:16px;outline:none;color:var(--text);}
.card{background:var(--card);padding:16px;border-radius:var(--radius);backdrop-filter:blur(var(--blur));box-shadow:var(--shadow);}
.table-wrap{overflow:auto;max-height:60vh;border-radius:var(--radius);}
table{width:100%;border-collapse:collapse;min-width:760px;}
thead th{background:var(--accent);color:white;padding:14px;text-align:left;font-size:16px;font-weight:800;position:sticky;top:0;}
tbody td{padding:12px;border-bottom:1px solid rgba(0,0,0,0.06);font-size:15px;}
tbody tr{transition:0.15s;}
tbody tr:hover{background:rgba(0,0,0,0.03);transform:scale(1.01);}
.action-btn{padding:6px 12px;border-radius:10px;border:none;font-weight:700;cursor:pointer;transition:0.2s;}
.edit-btn{background:var(--success);color:white;}
.edit-btn:hover{transform:scale(1.05);}
.delete-btn{background:var(--danger);color:white;}
.delete-btn:hover{transform:scale(1.05);}
.modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,0.45);backdrop-filter:blur(4px);}
.modal.show{display:flex;}
.modal-card{width:94%;max-width:500px;background:var(--card);padding:22px;border-radius:18px;backdrop-filter:blur(var(--blur));box-shadow:0 20px 60px rgba(0,0,0,0.3);}
.modal-card input,.modal-card select{padding:10px;border-radius:12px;border:1px solid rgba(0,0,0,0.1);background:rgba(255,255,255,0.5);font-size:16px;width:100%;}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px;}
#empty{padding:16px;text-align:center;color:var(--muted);}
.summary{margin-top:12px;text-align:right;font-size:18px;font-weight:700;}
@media(max-width:820px){.topbar h1{ font-size:22px;} table{ min-width:650px; }}
.order-logo{
  background:#f3f3f3;
  border-radius:200px;
  font-weight:bold;
}
.btn.secondary{
  background:#555;
  color:#fff;
}
.btn.secondclear{
  background:#e74c3c;
  color:#fff;
}
.modal{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.4);
  display:none;
  justify-content:center;
  align-items:center;
  z-index:1000;
}
.modal.show{ display:flex; }

.modal-card{
  background:#fff;
  padding:20px;
  border-radius:10px;
  width:420px;
  max-width:95%;
}

.modal-actions{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  margin-top:15px;
}
body::before {
    background:url("background.png") center/cover no-repeat;
}
.controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.controls label {
    font-weight: 600;
    color: #343a40;
}

#branchSelect {
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #ced4da;
    background: #fff;
    font-size: 16px;
    color: #495057;
    transition: all 0.3s ease;
    min-width: 180px;
}

#branchSelect:hover {
    border-color: #4e73df;
}

#branchSelect:focus {
    border-color: #4e73df;
    box-shadow: 0 0 6px rgba(78, 115, 223, 0.4);
    outline: none;
}
</style>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
  <h1>📚 Sales / Orders</h1>
  <div class="order-logo">🛒 <span id="orderCount">0</span></div>
</div>

<div class="app">
  <div class="controls">
    <button id="addItemBtn" class="btn primary">+ Add Item</button>
    <div class="search">🔎 <input type="text" id="searchInput" placeholder="Search order items..."></div>
    <label>Select Branch</label>
    <select id="branchSelect">
      <?php foreach($branches as $bname): ?>
      <option value="<?= htmlspecialchars($bname) ?>"><?= htmlspecialchars($bname) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Book Name</th>
            <th>Price KHR</th>
            <th>Price USD</th>
            <th>Qty</th>
            <th>Subtotal KHR</th>
            <th>Subtotal USD</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="orderBody"></tbody>
      </table>
    </div>
    <div id="empty">No items in order. Add one above.</div>
    <div class="summary" id="summary">Total: 0 KHR | 0 USD</div>
    <div style="margin-top:12px;">
      <button id="clearOrder" class="btn secondclear">🗑 Clear Order</button>
      <button class="btn secondary" onclick="openCheckModal()">✔ Check Order</button>
      <button id="saveOrder" class="btn primary">💾 Save Order</button>
    </div>
  </div>
</div>

<!-- Add/Edit Modal -->
<div id="modal" class="modal">
  <div class="modal-card">
    <h2 id="modalTitle">Add Item</h2>
    <input type="hidden" id="editIndex">
    <label>Select Book</label>
    <select id="bookSelect">
      <option value="">-- Select Book --</option>
      <?php foreach($books as $i=>$b): ?>
      <option value="<?= $i ?>"><?= htmlspecialchars($b['name']) ?> - <?= number_format($b['khr']) ?> KHR</option>
      <?php endforeach; ?>
    </select>
    <label>Quantity</label>
    <input type="number" id="bookQty" value="1" min="1">
    <div class="modal-actions">
      <button id="cancelBtn" class="btn">Cancel</button>
      <button id="saveBtn" class="btn primary">Add</button>
    </div>
  </div>
</div>

<!-- Check Order Modal -->
<div id="checkModal" class="modal">
  <div class="modal-card">
    <h2>🧾 Check Order</h2>
    <div id="checkOrderList" style="max-height:300px; overflow:auto;"></div>
    <div class="summary" id="checkOrderSummary" style="margin-top:12px;font-weight:bold;"></div>
    <div class="modal-actions">
      <button class="btn" onclick="closeCheckModal()">Close</button>
      <button class="btn primary" onclick="document.getElementById('saveOrder').click()">Save Order</button>
    </div>
  </div>
</div>

<script>
const $ = s=>document.querySelector(s);
const RATE = 4000;
let inventory = <?php echo json_encode($books); ?>;
let order = inventory.map(b=>({name:b.name,khr:b.khr,usd:b.usd,qty:0}));

function renderOrder(list=order){
    const tbody = $('#orderBody');
    const emptyMsg = $('#empty');
    const summaryEl = $('#summary');
    if(!Array.isArray(list)||list.length===0){tbody.innerHTML='';emptyMsg.style.display='block';summaryEl.textContent='Total: 0 KHR | 0 USD';updateOrderCount();return;}
    emptyMsg.style.display='none';
    let totalKHR=0,totalUSD=0;
    tbody.innerHTML=list.map((item,i)=>{
        const khr=Number(item.khr)||0,usd=Number(item.usd)||0,qty=Number(item.qty)||0;
        const subKHR=khr*qty,subUSD=usd*qty;
        totalKHR+=subKHR; totalUSD+=subUSD;
        return `<tr>
            <td>${i+1}</td>
            <td>${item.name||''}</td>
            <td>${khr.toLocaleString()} ៛</td>
            <td>${usd.toFixed(2)} $</td>
            <td>${qty}</td>
            <td>${subKHR.toLocaleString()} ៛</td>
            <td>${subUSD.toFixed(2)} $</td>
            <td>
               <button class="action-btn edit-btn" onclick="addQty(${i})">+</button>
               <button class="action-btn delete-btn" onclick="reduceQty(${i})">−</button>
            </td>
        </tr>`;
    }).join('');
    summaryEl.textContent=`Total: ${totalKHR.toLocaleString()} KHR | ${totalUSD.toFixed(2)} USD`;
    updateOrderCount();
}
function updateOrderCount(){ $('#orderCount').textContent=order.reduce((s,i)=>s+i.qty,0); }

function openModal(mode='add',idx=null){
    $('#modal').classList.add('show');
    $('#modalTitle').textContent = mode==='add'?'Add Item':'Edit Item';
    if(mode==='edit' && idx!==null){
        const item = order[idx];
        $('#editIndex').value=idx;
        $('#bookSelect').value=inventory.findIndex(b=>b.name===item.name);
        $('#bookQty').value=item.qty;
        $('#saveBtn').textContent='Update';
    }else{
        $('#editIndex').value='';
        $('#bookSelect').value='';
        $('#bookQty').value=1;
        $('#saveBtn').textContent='Add';
    }
}
function closeModal(){ $('#modal').classList.remove('show'); }
$('#addItemBtn').onclick = ()=>openModal('add');
$('#cancelBtn').onclick = closeModal;
$('#saveBtn').onclick=()=>{
    const idx=$('#editIndex').value,bookIdx=$('#bookSelect').value,qty=Number($('#bookQty').value);
    if(bookIdx===''){alert('Select a book');return;}
    if(qty<1){alert('Enter valid quantity');return;}
    const book=inventory[bookIdx],entry={name:book.name,khr:book.khr,usd:book.usd,qty};
    if(idx===''){order.push(entry);}else{order[idx]=entry;}
    renderOrder(); closeModal();
}

function addQty(i){ if(!order[i])return; order[i].qty+=1; renderOrder(); }
function reduceQty(i){ if(!order[i])return; order[i].qty-=1;if(order[i].qty<=0){order.splice(i,1);} renderOrder(); }

$('#clearOrder').onclick = ()=>{
    const count=order.filter(o=>o.qty>0).length;
    if(count===0){alert('No items to clear');return;}
    if(confirm(`Clear ${count} ordered item(s)?`)){ order=order.map(o=>({...o,qty:0})); renderOrder();}
}

function openCheckModal(){
    const items = order.filter(o=>o.qty>0);
    if(items.length===0){alert('❌ No items in order');return;}
    let html='',totalKHR=0,totalUSD=0;
    items.forEach((o,i)=>{
        const subKHR=o.khr*o.qty,subUSD=o.usd*o.qty;
        totalKHR+=subKHR; totalUSD+=subUSD;
        html+=`<div style="border-bottom:1px dashed #ccc;padding:6px 0; display:flex; justify-content:space-between; align-items:center;">
            <div>${i+1}. <b>${o.name}</b><br>Qty: <span id="checkQty${i}">${o.qty}</span> | ${subKHR.toLocaleString()} KHR / ${subUSD.toFixed(2)} USD</div>
            <div><button class="btn" onclick="checkAdd(${i})">+</button><button class="btn" onclick="checkReduce(${i})">−</button></div>
        </div>`;
    });
    $('#checkOrderList').innerHTML=html;
    $('#checkOrderSummary').textContent=`Total: ${totalKHR.toLocaleString()} KHR | ${totalUSD.toFixed(2)} USD`;
    $('#checkModal').classList.add('show');
}
function closeCheckModal(){ $('#checkModal').classList.remove('show'); }
function checkAdd(i){ const items=order.filter(o=>o.qty>0); const item=items[i]; if(!item)return; item.qty+=1; renderOrder(); openCheckModal(); }
function checkReduce(i){ const items=order.filter(o=>o.qty>0); const item=items[i]; if(!item)return; item.qty-=1; if(item.qty<=0)item.qty=0; renderOrder(); openCheckModal(); }

// Search
$('#searchInput').addEventListener('input',()=>{const q=$('#searchInput').value.toLowerCase(); renderOrder(order.filter(o=>o.name.toLowerCase().includes(q)));})

// Save order
$('#saveOrder').onclick = async ()=>{
    const items=order.filter(o=>o.qty>0);
    if(items.length===0){alert('❌ Order is empty');return;}
    const branchSelect=$('#branchSelect');
    const branch=branchSelect?branchSelect.value:'Main';
    try{
        const resp=await fetch('sale_order.php',{
            method:'POST',
            body:new URLSearchParams({order:JSON.stringify(items),branch})
        });
        const data=await resp.json();
        if(data.success){alert(`✅ Order saved! Branch: ${branch}`); order=order.map(o=>({...o,qty:0})); renderOrder();}
        else{alert('❌ CSV save failed'); console.error(data);}
    }catch(e){alert('❌ Error saving order'); console.error(e);}
}


// Initial render
renderOrder();
</script>

</body>
</html>