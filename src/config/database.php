<?php 
    // arquivo de coneção PDO com o banco de dados
    $host = "localhost";
    $db = "namesa";
    $user = "root";
    $pass = "";

    // processamento da conexão
    try{
        $pdo = new PDO(
            "mysql:host=$host;dbname=$db;charset=utf8mb4",
            $user,
            $pass
        );

        // tratamento
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // forma de retorno
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // preparação da consulta
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    
        }
        catch(PDOException $e){
            error_log($e->getMessage());
            die("Erro de conexão com o banco de dados " );
        }
?>

