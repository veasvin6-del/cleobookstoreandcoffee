<?php
$servername = "localhost";
$username   = "root";       // XAMPP default
$password   = "";           // XAMPP default
$dbname     = "bookstore";  // local DB name
       // your DB name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
