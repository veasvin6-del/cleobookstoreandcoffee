<?php
include "db.php";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="orders.csv"');

$output = fopen("php://output","w");
fputcsv($output, ['ID','Order No','Staff','Branch','Total','Date']);

$sql="SELECT o.id,o.order_no,o.total,o.date_time,u.name as staff_name,b.branch_name 
      FROM orders o 
      LEFT JOIN users u ON o.user_id=u.id 
      LEFT JOIN branches b ON o.branch_id=b.id";

$orders=$conn->query($sql);
while($o=$orders->fetch_assoc()){
    fputcsv($output, [$o['id'],$o['order_no'],$o['staff_name'],$o['branch_name'],$o['total'],$o['date_time']]);
}
fclose($output);
exit;
