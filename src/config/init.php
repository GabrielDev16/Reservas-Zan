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

// erro não tratado: em vez da tela "HTTP ERROR 500", mostra uma página explicando
set_exception_handler(function (Throwable $e) use ($CONFIG) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    // coluna/tabela que não existe = banco sem a migração
    $bancoDesatualizado = $e instanceof PDOException
        && preg_match('/Unknown column|doesn\'t exist|Base table or view not found/i', $e->getMessage());

    $titulo = $bancoDesatualizado ? 'Banco desatualizado' : 'Algo deu errado';
    $texto = $bancoDesatualizado
        ? 'O banco de dados ainda não tem as colunas novas do sistema. Faça um backup e rode o arquivo '
            . '<code>database/migracao_v2.sql</code> no DBeaver. Depois, recarregue esta página.'
        : 'Não foi possível abrir esta página. Tente novamente; se continuar, avise o responsável pelo sistema.';
    $detalhe = $CONFIG['debug']
        ? '<pre style="white-space:pre-wrap;background:#f4f4f4;padding:12px;border-radius:8px;font-size:13px">'
            . htmlspecialchars($e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>'
        : '';

    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $titulo . '</title></head>'
        . '<body style="font-family:system-ui,sans-serif;background:#f7f2ec;color:#221c15;padding:24px">'
        . '<div style="max-width:560px;margin:10vh auto;background:#fff;padding:28px;border-radius:14px;'
        . 'border:1px solid #e9dfd3"><h1 style="margin-top:0;font-size:22px">' . $titulo . '</h1>'
        . '<p style="line-height:1.5">' . $texto . '</p>' . $detalhe
        . '<p><a href="javascript:history.back()" style="color:#835500">&larr; Voltar</a></p></div></body></html>';
});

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
