<?php
include "db.php";

$sql = "
SELECT 
    SUM(total_khr) AS total_khr,
    SUM(total_usd) AS total_usd,
    MAX(created_at) AS last_update
FROM sales
";

$result = $conn->query($sql);
$data = $result->fetch_assoc();

echo json_encode($data);
