<?php
header('Content-Type: application/json');

$ordersFile = __DIR__ . "/assets/orders.csv";

$totals = ['total_qty'=>0,'total_khr'=>0,'total_usd'=>0];
$branch_data = [];
$table_rows = [];

// Filters
$filter_date  = $_GET['date'] ?? '';
$filter_from  = $_GET['from'] ?? '';
$filter_to    = $_GET['to'] ?? '';
$filter_month = $_GET['month'] ?? '';
$filter_year  = $_GET['year'] ?? '';
$selected_branch = $_GET['branch'] ?? '';

if(file_exists($ordersFile)){
    if(($f = fopen($ordersFile,'r')) !== FALSE){
        $header = fgetcsv($f);
        while(($row = fgetcsv($f)) !== FALSE){
            $date   = $row[0] ?? '';
            $branch = $row[1] ?? 'Main';
            $book   = $row[2] ?? '';
            $khr    = floatval($row[3] ?? 0);
            $usd    = floatval($row[4] ?? 0);
            $qty    = intval($row[5] ?? 0);
            $subtotal_khr = $khr * $qty;
            $subtotal_usd = $usd * $qty;

            if($book==='' || $qty<=0) continue;

            // Apply filters
            $saleDate = strtotime($date);
            if($selected_branch && $branch !== $selected_branch) continue;
            if($filter_date && date('Y-m-d',$saleDate) !== $filter_date) continue;
            if($filter_from && $filter_to){
                $from = strtotime($filter_from);
                $to   = strtotime($filter_to);
                if($saleDate < $from || $saleDate > $to) continue;
            }
            if($filter_month && $filter_year){
                if(intval(date('m',$saleDate)) !== intval($filter_month) || intval(date('Y',$saleDate)) !== intval($filter_year)) continue;
            } elseif($filter_year){
                if(intval(date('Y',$saleDate)) !== intval($filter_year)) continue;
            }

            // Table row
            $table_rows[] = [
                'sale_date' => $date,
                'branch'    => $branch,
                'item_name' => $book,
                'qty'       => $qty,
                'total_khr' => $subtotal_khr,
                'total_usd' => $subtotal_usd
            ];

            // Totals
            $totals['total_qty'] += $qty;
            $totals['total_khr'] += $subtotal_khr;
            $totals['total_usd'] += $subtotal_usd;

            // Branch aggregation
            if(!isset($branch_data[$branch])){
                $branch_data[$branch] = ['branch'=>$branch,'total_qty'=>0,'total_khr'=>0,'total_usd'=>0];
            }
            $branch_data[$branch]['total_qty'] += $qty;
            $branch_data[$branch]['total_khr'] += $subtotal_khr;
            $branch_data[$branch]['total_usd'] += $subtotal_usd;
        }
        fclose($f);
    }
}

$branch_data = array_values($branch_data);

echo json_encode([
    'totals' => $totals,
    'branch_data' => $branch_data,
    'table_rows'  => $table_rows
], JSON_UNESCAPED_UNICODE|JSON_NUMERIC_CHECK);
?>
