<?php 

$host = "localhost";
$user = "skil3775";
$pass = "Srishti#0308";
$db   = "skil3775_skillam_test";
$conn = null;

try {
  $conn = new PDO("mysql:host={$host};dbname={$db};",$user,$pass);
} catch (Exception $e) {
  
}


 ?>