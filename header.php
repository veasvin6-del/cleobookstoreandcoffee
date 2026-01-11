<?php
session_start();
$user = $_SESSION['user'] ?? null;
if(!$user){ die('Access denied. Please login first.'); }

$csvFile = __DIR__ . "/assets/books.csv";
$books = [];
if(file_exists($csvFile)){
    if (($handle = fopen($csvFile, "r")) !== FALSE) {
        $header = fgetcsv($handle);
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if(count($data)<2) continue;
            $books[] = [
                'name'=>trim($data[0]),
                'khr'=>floatval($data[1]),
                'usd'=>floatval($data[1])/4000
            ];
        }
        fclose($handle);
    }
}
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Step 3 - Product Management</title>
<link href="https://fonts.googleapis.com/css2?family=Battambang&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f0f2f5; --card:#fff; --primary:#4f46e5; --accent:#1e3a8a;
  --success:#10b981; --danger:#ef4444; --rate:4000; --text:#111;
  --shadow:0 4px 16px rgba(0,0,0,0.08);
  --radius:12px;
}
body{margin:0;font-family:"Battambang",Arial,sans-serif;background:var(--bg);color:var(--text)}
.topbar{display:flex;justify-content:space-between;align-items:center;padding:16px 24px;background:var(--primary);color:#fff;border-bottom:2px solid rgba(255,255,255,0.2)}
.topbar h1{margin:0;font-size:24px;font-weight:700}
.app{max-width:1200px;margin:20px auto;padding:0 12px}
.controls{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px}
.btn{padding:10px 16px;border:none;border-radius:var(--radius);cursor:pointer;font-weight:600;transition:0.2s}
.btn.primary{background:var(--accent);color:#fff;box-shadow:var(--shadow)}
.btn.primary:hover{opacity:0.9}
.search{flex:1;display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:var(--radius);background:#fff;box-shadow:var(--shadow)}
.search input{flex:1;border:none;outline:none;background:transparent;font-size:15px;padding:4px 0}
.table-wrap{overflow:auto;border-radius:var(--radius);background:#fff;box-shadow:var(--shadow)}
table{width:100%;border-collapse:collapse;font-size:15px;min-width:720px}
thead th{position:sticky;top:0;background:var(--accent);color:#fff;padding:12px 16px;text-align:left;font-weight:700}
tbody td{padding:12px 16px;border-bottom:1px solid #eee;vertical-align:middle}
tbody tr:hover{background:rgba(0,0,0,0.03)}
.action-btn{padding:6px 12px;border:none;border-radius:8px;color:#fff;cursor:pointer;margin-left:6px;transition:0.2s}
.edit-btn{background:var(--success)}
.edit-btn:hover{opacity:0.85}
.delete-btn{background:var(--danger)}
.delete-btn:hover{opacity:0.85}
#empty{padding:16px;text-align:center;color:#666}
.modal{position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999}
.modal.show{display:flex}
.modal-card{background:var(--card);padding:20px;border-radius:var(--radius);width:90%;max-width:480px;box-shadow:var(--shadow)}
.modal-card h2{margin:0 0 12px;font-size:20px}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal input{width:100%;padding:10px;margin-top:6px;border-radius:var(--radius);border:1px solid #ccc;font-size:15px;box-sizing:border-box}
.modal-row{display:flex;gap:8px;margin-top:12px}
.modal-row .col{flex:1}
</style>
</head>
<body>

<div class="topbar">
  <h1>Products / Books</h1>
  <span>Welcome, <?= htmlspecialchars($user['name']) ?></span>
</div>

<div class="app">
  <div class="controls">
    <button id="addBtn" class="btn primary">+ Add Book</button>
    <div class="search">
      🔎 <input type="text" id="searchInput" placeholder="Search books...">
    </div>
  </div>

  <div class="table-wrap">
    <table id="bookTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Book Name</th>
          <th>Price KHR</th>
          <th>Price USD</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="tableBody"></tbody>
    </table>
  </div>
  <div id="empty">No books. Add one above.</div>
</div>

<div id="modal" class="modal">
  <div class="modal-card">
    <h2 id="modalTitle">Add Book</h2>
    <input type="hidden" id="editIndex">
    <label>Book Name</label>
    <input type="text" id="bookName" placeholder="Book title">
    <div class="modal-row">
      <div class="col">
        <label>Price KHR</label>
        <input type="number" id="priceKHR" placeholder="28000">
      </div>
      <div class="col">
        <label>Price USD</label>
        <input type="text" id="priceUSD" placeholder="$ auto" readonly>
      </div>
    </div>
    <div class="modal-actions">
      <button id="cancelBtn" class="btn">Cancel</button>
      <button id="saveBtn" class="btn primary">Save</button>
    </div>
  </div>
</div>

<script>
const RATE = 4000;
let books = <?= json_encode($books) ?>;
const $ = s=>document.querySelector(s);

function render(list = books){
  const tbody = $('#tableBody');
  if(!list.length){ tbody.innerHTML=''; $('#empty').style.display='block'; return; }
  $('#empty').style.display='none';
  tbody.innerHTML = list.map((b,i)=>`
    <tr>
      <td>${i+1}</td>
      <td>${b.name}</td>
      <td>${b.khr.toLocaleString()}</td>
      <td>${b.usd.toFixed(2)}</td>
      <td>
        <button class="action-btn edit-btn" onclick="editBook(${i})">Edit</button>
        <button class="action-btn delete-btn" onclick="deleteBook(${i})">Delete</button>
      </td>
    </tr>
  `).join('');
}

function openModal(mode='add', idx=null){
  $('#modal').classList.add('show');
  $('#modalTitle').textContent = mode==='add'?'Add Book':'Edit Book';
  if(mode==='edit' && idx!==null){
    const b = books[idx];
    $('#editIndex').value=idx;
    $('#bookName').value=b.name;
    $('#priceKHR').value=b.khr;
    $('#priceUSD').value=b.usd.toFixed(2);
  } else {
    $('#editIndex').value='';
    $('#bookName').value=''; $('#priceKHR').value=''; $('#priceUSD').value='';
  }
}
function closeModal(){ $('#modal').classList.remove('show'); }

$('#addBtn').onclick = ()=>openModal('add');
$('#cancelBtn').onclick = closeModal;

$('#priceKHR').addEventListener('input', ()=> {
  const v = Number($('#priceKHR').value);
  $('#priceUSD').value = isNaN(v)?'':(v/RATE).toFixed(2);
});

$('#saveBtn').onclick = ()=>{
  const idx = $('#editIndex').value;
  const name = $('#bookName').value.trim();
  const khr = Number($('#priceKHR').value);
  if(!name || !khr){ alert('Please enter valid data'); return; }
  const entry = {name,khr,usd:khr/RATE};
  if(idx===''){ books.unshift(entry); } else { books[idx]=entry; }
  render(); closeModal();
}

function deleteBook(i){ if(confirm('Delete this book?')){ books.splice(i,1); render(); } }

$('#searchInput').addEventListener('input', ()=>{
  const q = $('#searchInput').value.toLowerCase();
  render(books.filter(b=>b.name.toLowerCase().includes(q)));
});

render();
</script>
</body>
</html>
