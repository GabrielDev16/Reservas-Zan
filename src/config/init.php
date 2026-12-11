<?php
// inicia a sessão uma única vez, antes de qualquer uso de $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL para ajudar na navegação do sistema
define('BASE_URL', 'http://localhost/namesa/');