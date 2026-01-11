<?php
include "db.php";
<link rel="stylesheet" href="assets/style.css">


$user = $_SESSION['user'] ?? null;
if(!$user || $user['role']!=='Admin'){ die('Access denied'); }

// Backup database
$filename = "backup_bookstore_".date("Ymd_His").".sql";
$command = "mysqldump --user=root --password= --databases bookstore > ".$filename;
exec($command, $output, $result_code);

if($result_code===0){
    echo "Backup successful! <a href='$filename'>Download</a>";
}else{
    echo "Backup failed!";
}
