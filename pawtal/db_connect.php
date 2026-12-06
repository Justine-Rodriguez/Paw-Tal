<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "pawtal_db";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Paw-tal is having trouble opening the database. Please ask the group member handling setup to check the MySQL connection.");
}

mysqli_set_charset($conn, "utf8mb4");
?>