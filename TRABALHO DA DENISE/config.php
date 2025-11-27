<?php
// CONFIGURAÇÃO DE CONEXÃO COM O BANCO DE DADOS (PARA login.php)

$host = "localhost";
$user = "root"; 
$pass = "";
$db   = "estagio";  // <-- coloque aqui o nome do SEU banco

$conn = new mysqli($host, $user, $pass, $db);

// Verifica erro de conexão
if ($conn->connect_error) {
    die("Erro na conexão com o banco: " . $conn->connect_error);
}

// Forçar charset para UTF-8
$conn->set_charset("utf8");
?>
