<?php
include "db.php";
<link rel="stylesheet" href="assets/style.css">

if(isset($_POST['import'])){
    $file = $_FILES['file']['tmp_name'];
    if($file){
        $handle = fopen($file, "r");
        $first = true;
        while(($data = fgetcsv($handle,1000,",")) !== FALSE){
            if($first){ $first=false; continue; } // skip header
            $title = $data[0];
            $code = $data[1];
            $category = $data[2];
            $cost = $data[3];
            $price = $data[4];

            $stmt = $conn->prepare("INSERT INTO books(title,code,category,cost,price) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sssdd",$title,$code,$category,$cost,$price);
            $stmt->execute();
        }
        fclose($handle);
        echo "Import completed!";
    }
}
?>

<h2>Import Books CSV</h2>
<form method="POST" enctype="multipart/form-data">
<input type="file" name="file" required>
<button type="submit" name="import">Import</button>
</form>
