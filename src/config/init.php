<?php
// ------------------------------------------------------------------
// Inicialização: TODA página começa com require deste arquivo.
// Carrega a configuração, a sessão, o banco e as funções de apoio.
// ------------------------------------------------------------------

// evita carregar duas vezes
if (defined('NAMESA_INIT')) {
    return;
}
define('NAMESA_INIT', true);

// pasta raiz do projeto (onde fica o index.php)
define('RAIZ', dirname(__DIR__, 2));

// configuração: valores padrão + config.php (se existir)
$padrao = require __DIR__ . '/config.example.php';
$local = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
$CONFIG = array_merge($padrao, is_array($local) ? $local : []);

// erros: na tela só em debug; em produção vão para o log do servidor
ini_set('display_errors', $CONFIG['debug'] ? '1' : '0');
error_reporting(E_ALL);

// fuso horário do restaurante. Sem isso, num servidor em UTC
// as reservas de "hoje" virariam as de "amanhã" depois das 21h.
date_default_timezone_set('America/Sao_Paulo');

// BASE_URL: detecta a pasta do projeto dentro do servidor
// (ex.: "/namesa/" no XAMPP ou "/" na hospedagem)
function detectarBaseUrl(): string
{
    $raiz = str_replace('\\', '/', (string) realpath(RAIZ));
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

    if ($docRoot !== '' && stripos($raiz, $docRoot) === 0) {
        $caminho = trim(substr($raiz, strlen($docRoot)), '/');
        return $caminho === '' ? '/' : '/' . $caminho . '/';
    }
    return '/';
}
define('BASE_URL', $CONFIG['base_url'] ?: detectarBaseUrl());

// sessão com cookie protegido
if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('namesa_sessao');
    session_set_cookie_params([
        'lifetime' => 0,          // expira ao fechar o navegador
        'path' => BASE_URL,
        'httponly' => true,       // JavaScript não lê o cookie
        'secure' => $https,       // só trafega em HTTPS quando houver
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/flash.php';
require_once RAIZ . '/src/helpers/funcoes.php';
require_once RAIZ . '/src/helpers/validacao.php';
