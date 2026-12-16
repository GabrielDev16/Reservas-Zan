<?php
// conexão PDO com o banco de dados (dados vêm do config.php)
try {
    $pdo = new PDO(
        "mysql:host={$CONFIG['db_host']};dbname={$CONFIG['db_nome']};charset=utf8mb4",
        $CONFIG['db_usuario'],
        $CONFIG['db_senha'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // erro vira exceção
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // retorna arrays associativos
            PDO::ATTR_EMULATE_PREPARES => false,              // prepared statements reais
        ]
    );

    // o banco usa o mesmo fuso do PHP (Brasília), para NOW() bater com date()
    $pdo->exec("SET time_zone = '-03:00'");
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die("Erro de conexão com o banco de dados.");
}
