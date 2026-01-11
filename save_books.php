<?php
session_start();
if(!isset($_SESSION['user'])){
    http_response_code(403);
    exit('Unauthorized');
}

$data = json_decode(file_get_contents('php://input'), true);
if(!is_array($data)){
    http_response_code(400);
    exit('Invalid data');
}

$file = __DIR__ . '/assets/books.csv';
$fp = fopen($file, 'w');

// header
fputcsv($fp, ['Book Name','Price KHR']);

foreach($data as $b){
    fputcsv($fp, [
        $b['name'],
        $b['khr']
    ]);
}

fclose($fp);
echo 'OK';
