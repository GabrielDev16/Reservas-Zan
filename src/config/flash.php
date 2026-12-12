<?php
// src/config/flash.php

// guarda uma mensagem para ser mostrada na próxima página
function setFlash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,         // 'success', 'danger', 'warning'...
        'mensagem' => $mensagem
    ];
}

// lê a mensagem e apaga da sessão, para ela aparecer só uma vez
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}
