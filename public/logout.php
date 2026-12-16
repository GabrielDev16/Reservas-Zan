<?php
require_once __DIR__ . "/../src/config/init.php";

// sair só por POST (com token), para um link malicioso não deslogar ninguém
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('public/reservas/reserva.php');
}
exigirCsrf();

// apaga os dados do usuário e troca o ID da sessão (o antigo deixa de valer)
$_SESSION = [];
session_regenerate_id(true);

setFlash('info', 'Você saiu do sistema.');
redirecionar('public/login.php');
