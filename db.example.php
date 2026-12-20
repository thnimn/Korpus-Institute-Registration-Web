<?php
$host     = 'localhost';
$port     = '5432';
$dbname   = 'korpus_institute_web'; 
$user     = 'postgres';
$password = 'PAKAI PASSWORD KALIAN';


$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");


if (!$conn) {
    die("Koneksi database Korpus gagal: " . pg_last_error());
}


pg_query($conn, "SET search_path TO public");
?>