<?php 

$host = 'localhost'; 
$dbname = 'estágio'; 
$username = 'root'; 
$password = ''; 

try { 

    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password); 
    
    } 
    catch (PDOException $e) { 

        die('Erro ao conectar: '.$e->getMessage()); 
    } 
  
?>

