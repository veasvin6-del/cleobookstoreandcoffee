<?php
$orderFile = __DIR__ . "/assets/orders.csv";

if(file_exists($orderFile)){
    $header = ['date','branch','book','khr','usd','qty','subtotal_khr','subtotal_usd'];
    $f = fopen($orderFile, 'w');
    fputcsv($f, $header);
    fclose($f);
    echo json_encode(['success'=>true,'message'=>'All orders cleared']);
} else {
    echo json_encode(['success'=>false,'message'=>'No orders file found']);
}
