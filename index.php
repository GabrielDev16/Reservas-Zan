<?php
// porta de entrada: logado vai para o painel, senão para o login
require_once __DIR__ . "/src/config/init.php";
redirecionar(usuarioLogado() ? 'public/reservas/reserva.php' : 'public/login.php');
