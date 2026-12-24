<?php 

$host = "localhost";
$user = "oielin";
$pass = "1qJXviKLVWj3";
$db   = "oielin_cee_db";
$conn = null;

try {
  $conn = new PDO("mysql:host={$host};dbname={$db};",$user,$pass);
} catch (Exception $e) {
  
}


 ?>