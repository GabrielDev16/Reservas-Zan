<?php
// ------------------------------------------------------------------
// Funções de apoio usadas em todo o sistema
// ------------------------------------------------------------------

// escapa texto para exibir no HTML (evita XSS)
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// monta um link a partir da raiz do projeto: url('public/checkin.php')
function url(string $caminho = ''): string
{
    return BASE_URL . ltrim($caminho, '/');
}

// redireciona e encerra o script
function redirecionar(string $caminho): void
{
    header('Location: ' . url($caminho));
    exit;
}

// volta para a página anterior (só se for do próprio sistema)
function voltar(string $padrao = 'public/reservas/reserva.php'): void
{
    $anterior = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($anterior !== '' && parse_url($anterior, PHP_URL_HOST) === $host) {
        header('Location: ' . $anterior);
        exit;
    }
    redirecionar($padrao);
}

// ---------------- Login ----------------

function usuarioLogado(): bool
{
    return !empty($_SESSION['usuario_id']);
}

// coloque no topo de toda página que exige login
function exigirLogin(): void
{
    if (!usuarioLogado()) {
        setFlash('warning', 'Faça login para continuar.');
        redirecionar('public/login.php');
    }
}

// ---------------- CSRF ----------------
// Token secreto em cada formulário: impede que outro site
// envie um formulário "em nome" do usuário logado.

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

// chame no início de todo processamento de POST
function exigirCsrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrfToken(), $enviado)) {
        setFlash('danger', 'A página expirou. Tente de novo.');
        voltar();
    }
}

// ---------------- Formatação ----------------

// 12 -> "ZN-0012"
function codigoReserva(int $id): string
{
    return 'ZN-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

// "ZN-0012", "#zn-12", "12" -> 12 (ou null se não for um código)
function idDoCodigo(string $codigo): ?int
{
    if (preg_match('/^\s*#?\s*(?:ZN\s*-?\s*)?0*(\d{1,9})\s*$/i', $codigo, $m)) {
        return (int) $m[1] ?: null;
    }
    return null;
}

// só os números do telefone, sem o 55 do Brasil
function telefoneDigitos(?string $telefone): string
{
    $numeros = preg_replace('/\D/', '', (string) $telefone);
    if (strlen($numeros) >= 12 && str_starts_with($numeros, '55')) {
        $numeros = substr($numeros, 2);
    }
    return $numeros;
}

// "11984123310" -> "(11) 98412-3310"
function formatarTelefone(?string $telefone): string
{
    $n = telefoneDigitos($telefone);
    if (strlen($n) === 11) {
        return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 5), substr($n, 7));
    }
    if (strlen($n) === 10) {
        return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 4), substr($n, 6));
    }
    return $telefone ?: '-';
}

// link para abrir conversa no WhatsApp
function linkWhatsapp(?string $telefone): string
{
    return 'https://wa.me/55' . telefoneDigitos($telefone);
}

// "2026-12-16" -> "16/12/2026"
function dataBr(?string $data): string
{
    return $data ? date('d/m/Y', strtotime($data)) : '';
}

// "19:30:00" -> "19:30"
function horaCurta(?string $hora): string
{
    return substr((string) $hora, 0, 5);
}

// "2026-12-16" -> "quarta-feira, 16 de dezembro"
function dataPorExtenso(string $data): string
{
    $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho',
        'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    $t = strtotime($data);
    return $dias[(int) date('w', $t)] . ', ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t)];
}

function hoje(): string
{
    return date('Y-m-d');
}
