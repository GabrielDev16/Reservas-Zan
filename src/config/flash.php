<?php
// mensagens rápidas: gravadas antes de um redirect e mostradas na próxima página
// (aparecem como "toast" no canto da tela, pelo footer.php)

// guarda uma mensagem. $tipo: 'success', 'danger', 'warning' ou 'info'
function setFlash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

// lê todas as mensagens e apaga da sessão, para aparecerem uma vez só
function getFlashes(): array
{
    $lista = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $lista;
}
