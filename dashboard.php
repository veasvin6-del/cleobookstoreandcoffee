<?php
include "db.php";
// ---------------------- Filters ----------------------
$filter_date     = $_GET['date'] ?? '';
$filter_from     = $_GET['from'] ?? '';
$filter_to       = $_GET['to'] ?? '';
$filter_month    = $_GET['month'] ?? '';
$filter_year     = $_GET['year'] ?? '';
$selected_branch = $_GET['branch'] ?? '';

// ---------------------- Load orders CSV ----------------------
$orderFile = __DIR__ . "/assets/orders.csv";
$table_data = [];
$branch_data = [];
$all_branches = [];

if(file_exists($orderFile)) {
    if(($handle = fopen($orderFile, "r")) !== FALSE) {
        $header = fgetcsv($handle); // skip header row
        while(($row = fgetcsv($handle)) !== FALSE) {
            $sale_date = $row[0];
            $branch    = $row[1];
            $item_name = $row[2];
            $qty       = intval($row[5]);
            $total_khr = floatval($row[6]);
            $total_usd = floatval($row[7]);

          // ---------------------- Apply filters ----------------------
$sale_dt = strtotime($sale_date);
$sale_date_only = date('Y-m-d', $sale_dt);
$sale_month     = (int)date('m', $sale_dt);
$sale_year      = (int)date('Y', $sale_dt);

// Exact date filter
if ($filter_date && $sale_date_only !== $filter_date) {
    continue;
}

// Month + Year filter
if ($filter_month && $filter_year) {
    if ($sale_month !== (int)$filter_month || $sale_year !== (int)$filter_year) {
        continue;
    }
}

// Only Year filter (if month is empty)
elseif ($filter_year) {
    if ($sale_year !== (int)$filter_year) {
        continue;
    }
}

            $table_data[] = [
                'sale_date' => $sale_date,
                'branch'    => $branch,
                'item_name' => $item_name,
                'qty'       => $qty,
                'total_khr' => $total_khr,
                'total_usd' => $total_usd
            ];

            // ---------------------- Branch totals ----------------------
            if(!isset($branch_data[$branch])) {
                $branch_data[$branch] = [
                    'branch'    => $branch,
                    'total_khr' => 0,
                    'total_usd' => 0
                ];
                $all_branches[] = $branch;
            }
            $branch_data[$branch]['total_khr'] += $total_khr;
            $branch_data[$branch]['total_usd'] += $total_usd;
        }
        fclose($handle);
    }
}

// ---------------------- Overall totals ----------------------
$total_res = [
    'total_khr' => array_sum(array_column($table_data, 'total_khr')),
    'total_usd' => array_sum(array_column($table_data, 'total_usd'))
];

// ---------------------- Filter branch_data for display if a branch is selected ----------------------
if($selected_branch && isset($branch_data[$selected_branch])) {
    $branch_data = [$selected_branch => $branch_data[$selected_branch]];
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>📊 Admin Dashboard & Report</title>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>

<style>
/* KEEP YOUR CSS UNCHANGED */
:root{--bg:#f4f6f9;--card:#fff;--text:#222;--primary:#0dcaf0;--primary-dark:#0bb3cc;}
body.dark{--bg:#0b0f14;--card:#121821;--text:#eaf6ff;--primary:#00eaff;--primary-dark:#00c7e0;}
body{margin:0;padding:20px;font-family:'Segoe UI',sans-serif;background:var(--bg);color:var(--text);transition:all 0.3s ease;}
h1{text-align:center;font-size:2.2em;margin-bottom:20px;}
#darkToggle{position:fixed;top:20px;right:20px;padding:10px 18px;border-radius:30px;border:none;background:var(--primary);color:#fff;cursor:pointer;box-shadow:0 5px 15px rgba(0,0,0,.2);transition:all 0.3s ease;}
#darkToggle:hover{background:var(--primary-dark);transform:scale(1.05);}
.filter{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:20px 0;}
.filter input,.filter select,.filter button{padding:10px 14px;border-radius:10px;border:1px solid #ccc;transition:all 0.3s ease;}
.filter input:focus,.filter select:focus{border-color:var(--primary);outline:none;box-shadow:0 0 8px rgba(13,202,240,.3);}
.filter button{background:var(--primary);color:#fff;border:none;cursor:pointer;font-weight:600;}
.filter button:hover{background:var(--primary-dark);transform:scale(1.05);}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;}
.card{background:var(--card);padding:20px;border-radius:18px;box-shadow:0 10px 30px rgba(0,0,0,.1);text-align:center;transition:all 0.3s ease;cursor:pointer;}
.card:hover{transform:translateY(-5px);box-shadow:0 15px 40px rgba(0,0,0,.2);}
.card h3{color:var(--primary);margin-bottom:10px;font-size:1.5em;}
.card p{font-size:1.4em;font-weight:700;}
.chart-box{margin-top:30px;background:var(--card);padding:20px;border-radius:20px;box-shadow:0 8px 25px rgba(0,0,0,.1);transition:all 0.3s ease;}
table{width:100%;margin-top:30px;background:var(--card);border-radius:16px;border-collapse: separate;border-spacing:0;overflow:hidden;box-shadow:0 8px 25px rgba(0,0,0,.1);transition:all 0.3s ease;}
th{background:linear-gradient(90deg, var(--primary), var(--primary-dark));color:#fff;}
td,th{text-align:center;padding:12px;transition:all 0.2s ease;}
tr:hover td{background:rgba(13,202,240,0.1);}
.search-export{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-bottom:20px;}
.search-export input{padding:10px 16px;border-radius:12px;border:1px solid #ccc;width:200px;transition:all 0.3s ease;}
.search-export input:focus{border-color:var(--primary);box-shadow:0 0 10px rgba(13,202,240,0.3);outline:none;}
.search-export button{padding:10px 28px;border-radius:20px;border:none;background:var(--primary);color:#fff;cursor:pointer;font-weight:600;transition:all 0.3s ease;}
.search-export button:hover{background:var(--primary-dark);transform:scale(1.05);}
.modal{display:none;position:fixed;z-index:1000;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);backdrop-filter:blur(3px);justify-content:center;align-items:center;}
.modal-content{background:var(--card);padding:30px 40px;border-radius:20px;text-align:center;box-shadow:0 15px 50px rgba(0,0,0,.2);animation:fadeIn 0.3s ease;}
.modal-content p{font-size:1.2em;font-weight:500;color:var(--text);}
.close{position:absolute;top:10px;right:15px;font-size:1.5em;cursor:pointer;color:var(--text);}
@keyframes fadeIn{from{opacity:0;transform:translateY(-20px);}to{opacity:1;transform:translateY(0);}}
</style>
</head>
<body>

<h1>📊 Dashboard & Report</h1>
<button id="darkToggle">🌙 / ☀️</button>

<!-- ---------------------- Filters ---------------------- -->
<form class="filter" method="GET">
    <input type="date" name="date" value="<?=htmlspecialchars($filter_date)?>" placeholder="Select Date">

    <input type="number" name="month" placeholder="Month" value="<?=htmlspecialchars($filter_month)?>" min="1" max="12">

    <input type="number" name="year" placeholder="Year" value="<?=htmlspecialchars($filter_year)?>" min="2000" max="<?=date('Y')?>">

    <select name="branch">
        <option value="">All Branches</option>
        <?php foreach($all_branches as $b): ?>
            <option value="<?=htmlspecialchars($b)?>" <?= $selected_branch == $b ? 'selected' : '' ?>>
                <?=htmlspecialchars($b)?>
            </option>
        <?php endforeach; ?>
    </select>

    <!-- Add a submit button so filters work reliably -->
    <button type="submit">Filter</button>
</form>

<!-- ---------------------- Totals Cards ---------------------- -->
<div class="cards">
    <div class="card">
        <h3>Total KHR ៛</h3>
        <p><?=number_format($total_res['total_khr'])?></p>
    </div>
    <div class="card">
        <h3>Total USD $</h3>
        <p><?=number_format($total_res['total_usd'],2)?></p>
    </div>

    <?php foreach($branch_data as $b): ?>
        <div class="card">
            <h3><?=htmlspecialchars($b['branch'])?></h3>
            <p>KHR: ៛ <?=number_format($b['total_khr'])?></p>
            <p>USD: $ <?=number_format($b['total_usd'],2)?></p>
        </div>
    <?php endforeach; ?>
</div>

<!-- ---------------------- Search & Export ---------------------- -->
<div class="controls">
    <div class="search-export">
        <input type="text" id="searchInput" placeholder="🔎 Search...">
        <button type="button" id="exportExcel">Export Excel</button>
        <button type="button" id="exportPDF">Export PDF</button>
    </div>
</div>

<!-- ---------------------- Orders Table ---------------------- -->
<table id="salesTable">
    <thead>
        <tr>
            <th>Date</th>
            <th>Branch</th>
            <th>Item</th>
            <th>Qty</th>
            <th>Price KHR ៛</th>
            <th>Price USD $</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($table_data as $r): ?>
        <tr>
            <td><?=htmlspecialchars($r['sale_date'])?></td>
            <td><?=htmlspecialchars($r['branch'])?></td>
            <td><?=htmlspecialchars($r['item_name'])?></td>
            <td><?=intval($r['qty'])?></td>
            <td><?=number_format($r['total_khr'])?></td>
            <td><?=number_format($r['total_usd'],2)?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- ---------------------- Chart ---------------------- -->
<div class="chart-box">
    <canvas id="salesChart"></canvas>
</div>

<!-- ---------------------- Modal ---------------------- -->
<div id="exportModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <p>Export in progress...</p>
    </div>
</div>

<script>
$(document).ready(function(){

    // ---------------------- DataTable ----------------------
    const table = $('#salesTable').DataTable({ dom: 'rtip', order:[[0,'desc']] });
    $('#searchInput').on('keyup', function(){ table.search(this.value).draw(); });

    // ---------------------- Dark Mode Toggle ----------------------
    const darkToggle = document.getElementById('darkToggle');
    if(darkToggle){
        darkToggle.onclick = () => {
            document.body.classList.toggle('dark');
            localStorage.theme = document.body.classList.contains('dark') ? 'dark' : 'light';
        }
    }
    if(localStorage.theme === 'dark' || (!localStorage.theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.body.classList.add('dark');
    }

    // ---------------------- Chart ----------------------
    const ctx = document.getElementById('salesChart');
    if(ctx){
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?=json_encode(array_column($branch_data,'branch') ?: [])?>,
                datasets: [
                    { label: 'KHR', data: <?=json_encode(array_column($branch_data,'total_khr') ?: [])?>, yAxisID:'y', backgroundColor:'#0ff' },
                    { label: 'USD', data: <?=json_encode(array_column($branch_data,'total_usd') ?: [])?>, yAxisID:'y1', backgroundColor:'#ff0' }
                ]
            },
            options: { 
                responsive: true, 
                scales: { 
                    y: { position:'left', title:{display:true,text:'KHR'} }, 
                    y1:{ position:'right', grid:{drawOnChartArea:false}, title:{display:true,text:'USD'} } 
                } 
            }
        });
    }

    // ---------------------- Modal ----------------------
    const modal = document.getElementById("exportModal");
    const close = document.querySelector(".close");
    if(close && modal){
        close.onclick = () => modal.style.display = "none";
        window.onclick = e => { if(e.target === modal) modal.style.display = "none"; }
    }

    // ---------------------- Export ----------------------
    $('#exportExcel').on('click', ()=> {
        if(modal) modal.style.display = "flex";
        if(typeof XLSX !== 'undefined'){
            XLSX.writeFile(XLSX.utils.table_to_book(document.getElementById('salesTable')),"sales_report.xlsx");
        } else {
            alert("SheetJS not loaded");
        }
        setTimeout(()=>{ if(modal) modal.style.display='none'; },1000);
    });

    $('#exportPDF').on('click', ()=> {
        if(modal) modal.style.display = "flex";
        if(typeof window.jspdf !== 'undefined'){
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF();
            pdf.text("Sales Report",14,20);
            pdf.autoTable({ html:'#salesTable', startY:30 });
            pdf.save("sales_report.pdf");
        } else {
            alert("jsPDF not loaded");
        }
        setTimeout(()=>{ if(modal) modal.style.display='none'; },1000);
    });

    // ---------------------- Datepicker ----------------------
    if(typeof flatpickr !== 'undefined'){
        flatpickr("input[type=date]", { dateFormat:"Y-m-d" });
    }

});
</script>
<script>
function resetAndSubmit(el){
    const form = el.form;
    form.submit(); // just submit current selected values
}
</script>
</body>
</html>
