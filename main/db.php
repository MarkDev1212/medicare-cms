<?php
// db.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "CMS_db";


$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database Connection failed: " . mysqli_connect_error());
}
?>