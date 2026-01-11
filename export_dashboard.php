<?php
include "db.php";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_dashboard.csv"');

$output = fopen("php://output","w");
fputcsv($output, ['Branch','Total Sales']);

$sales = $conn->query("SELECT b.branch_name, SUM(o.total) as total_sales
                       FROM orders o
                       LEFT JOIN branches b ON o.branch_id=b.id
                       GROUP BY o.branch_id");

while($row=$sales->fetch_assoc()){
    fputcsv($output, [$row['branch_name'],$row['total_sales']]);
}
fclose($output);
exit;
