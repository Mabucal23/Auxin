<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Laragon default is empty
$dbname = 'auxin_db'; // your database name

$mysqli = new mysqli($host, $user, $pass, $dbname);

if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}
?>
