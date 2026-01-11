<?php
session_start();
$user = $_SESSION['user'] ?? null;
if(!$user){ die('Access denied. Please login first.'); }

// read CSV
$csvFile = __DIR__ . "/assets/books.csv";
$books = [];
if(file_exists($csvFile)){
    if (($handle = fopen($csvFile, "r")) !== FALSE) {
        $header = fgetcsv($handle); // skip header
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if(count($data) < 2) continue;
            $name = trim($data[0]);

            // clean price
            $raw = trim($data[1]);
            $raw = str_replace(['KHR',' '], '', $raw);
            $raw = str_replace(',', '', $raw);
            $khr = floatval($raw);

            if($name !== '' && $khr > 0){
                $books[] = [
                    'id'   => uniqid(),
                    'name' => $name,
                    'khr'  => $khr,
                    'usd'  => round($khr / 4000, 2)
];

            }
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
<title>Products / Books</title>
<link href="https://fonts.googleapis.com/css2?family=Battambang&display=swap" rel="stylesheet">
<style>
:root{
  --bg: #eef1f7;
  --card: rgba(255,255,255,0.85);
  --text: #1a1a1a;
  --muted: #6d7683;
  --primary-1: #3454d1;
  --primary-2: #6a7ffb;
  --accent: #ff5fa8;
  --radius: 16px;
  --blur: 16px;
  --shadow: 0 10px 35px rgba(0,0,0,0.08);
  --success:#10b981; --danger:#ef4444; --rate:4000;
}
body{
  margin:0;
  font-family:"Battambang", sans-serif;
  background:var(--bg);
  color:var(--text);
}
body::before{
  content:"";
  position:fixed; inset:0; z-index:-2;
  background:url("background.png") center/cover no-repeat;
  opacity:0.08;
}
.topbar{
  position:sticky; top:0; z-index:100;
  display:flex; justify-content:center; align-items:center;
  gap:14px; padding:22px;
  background:rgba(255,255,255,0.12);
  backdrop-filter:blur(18px);
  border-bottom:1px solid rgba(255,255,255,0.15);
  box-shadow:var(--shadow);
}
.topbar h1{
  margin:0;
  font-size:30px;
  font-weight:800;
  letter-spacing:1px;
}
.app{padding:16px; max-width:1180px; margin:auto;}
.controls{display:flex; gap:12px; flex-wrap:wrap; margin-bottom:18px;}
.btn{padding:10px 16px;border-radius:var(--radius);border:none;cursor:pointer;font-weight:700;transition:0.2s;}
.btn.primary{color:white;background:linear-gradient(120deg,var(--primary-1),var(--primary-2));box-shadow:0 6px 20px rgba(52,84,209,0.25);}
.btn.primary:hover{ transform:scale(1.05); }
.search{flex:1; display:flex; align-items:center; gap:8px; padding:10px 16px; background:var(--card); border-radius:var(--radius); border:1px solid rgba(0,0,0,0.06); box-shadow:var(--shadow);}
.search input{flex:1;border:none;background:transparent;font-size:16px;outline:none;color:var(--text);}
.card{background:var(--card);padding:16px;border-radius:var(--radius);backdrop-filter:blur(var(--blur));box-shadow:var(--shadow);}
.table-wrap{overflow:auto;max-height:70vh;border-radius:var(--radius);}
table{width:100%;border-collapse:collapse;min-width:760px;}
thead th{background:var(--accent);color:white;padding:14px;text-align:left;font-size:16px;font-weight:800;position:sticky;top:0;}
tbody td{padding:14px;border-bottom:1px solid rgba(0,0,0,0.06);font-size:15px;}
tbody tr{transition:0.15s;}
tbody tr:hover{background:rgba(0,0,0,0.03);transform:scale(1.01);}
.action-btn{padding:8px 14px;border-radius:10px;border:none;font-weight:700;cursor:pointer;transition:0.2s;}
.edit-btn{background:var(--success);color:white;}
.edit-btn:hover{transform:scale(1.05);}
.delete-btn{background:var(--danger);color:white;}
.delete-btn:hover{transform:scale(1.05);}
.modal{position:fixed; inset:0; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.45); backdrop-filter:blur(4px);}
.modal.show{ display:flex; }
.modal-card{ width:94%; max-width:550px; background:var(--card); padding:22px; border-radius:18px; backdrop-filter:blur(var(--blur)); box-shadow:0 20px 60px rgba(0,0,0,0.3);}
.modal-card input{padding:12px;border-radius:12px;border:1px solid rgba(0,0,0,0.1);background:rgba(255,255,255,0.5);font-size:16px;}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px;}
.modal-row{display:flex;gap:8px;margin-top:12px;}
.modal-row .col{flex:1;}
#empty{padding:16px;text-align:center;color:var(--muted);}
@media(max-width:820px){.topbar h1{ font-size:22px;} table{ min-width:650px; }}
</style>
</head>
<body>

<div class="topbar">
  <h1>📚 Book Store</h1>
</div>

<div class="app">
  <div class="controls">
    <button id="addBtn" class="btn primary">+ Add Book</button>
    <div class="search">🔎 <input type="text" id="searchInput" placeholder="Search books..."></div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Book Name</th><th>Price KHR</th><th>Price USD</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="tableBody"></tbody>
      </table>
    </div>
    <div id="empty">No books. Add one above.</div>
  </div>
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
let books = <?php echo json_encode($books); ?>;
const $ = s=>document.querySelector(s);

// render table
function render(list=books){
  const tbody=$('#tableBody');
  if(!list.length){
    tbody.innerHTML='';
    $('#empty').style.display='block';
    return;
  }
  $('#empty').style.display='none';

  tbody.innerHTML = list.map((b)=>`
    <tr>
      <td>${books.findIndex(x=>x.id===b.id)+1}</td>
      <td>${b.name}</td>
      <td>${b.khr.toLocaleString()} ៛</td>
      <td>${b.usd.toFixed(2)} $</td>
      <td>
        <button class="action-btn edit-btn" onclick="editBook('${b.id}')">Edit</button>
        <button class="action-btn delete-btn" onclick="deleteBook('${b.id}')">Delete</button>
      </td>
    </tr>
  `).join('');
}


// modal
function openModal(mode='add',idx=null){
  $('#modal').classList.add('show');
  $('#modalTitle').textContent=mode==='add'?'Add Book':'Edit Book';
  if(mode==='edit'&&idx!==null){
    const b=books[idx];
    $('#editIndex').value=idx;
    $('#bookName').value=b.name;
    $('#priceKHR').value=b.khr;
    $('#priceUSD').value=b.usd.toFixed(2);
  }else{
    $('#editIndex').value=''; $('#bookName').value=''; $('#priceKHR').value=''; $('#priceUSD').value='';
  }
}
function closeModal(){ $('#modal').classList.remove('show'); }

$('#addBtn').onclick=()=>openModal('add');
$('#cancelBtn').onclick=closeModal;

$('#priceKHR').addEventListener('input',()=> {
  const v=Number($('#priceKHR').value);
  $('#priceUSD').value=isNaN(v)?'':(v/RATE).toFixed(2);
});

$('#saveBtn').onclick = ()=>{
  const idx = $('#editIndex').value;
  const name = $('#bookName').value.trim();
  const khr = Number($('#priceKHR').value);

  if(!name || !khr){
    alert('Enter valid data');
    return;
  }

  const entry = {
    id: idx==='' ? crypto.randomUUID() : books[idx].id,
    name,
    khr,
    usd: +(khr/RATE).toFixed(2)
  };

  if(idx===''){
    books.unshift(entry);
  }else{
    books[idx] = entry;
  }

  render();
  saveToServer(); // ✅ save to CSV
  closeModal();
}


function editBook(id){
  const idx = books.findIndex(b => b.id === id);
  if(idx === -1) return;
  openModal('edit', idx);
}


function deleteBook(id){
  const idx = books.findIndex(b => b.id === id);
  if(idx === -1) return;

  if(confirm('Delete this book?')){
    books.splice(idx,1);
    render();
    saveToServer(); // ✅ persist
  }
}

$('#searchInput').addEventListener('input',()=>{
  const q = $('#searchInput').value.toLowerCase();
  render(books.filter(b => b.name.toLowerCase().includes(q)));
});


render();

function saveToServer(){
  fetch('save_books.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(books)
  })
  .then(r => {
    if(!r.ok) throw new Error('Save failed');
    return r.text();
  })
  .then(() => console.log('Saved'))
  .catch(err => alert(err.message));
}

</script>
</body>
</html>
