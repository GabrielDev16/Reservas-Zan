<?php
require_once __DIR__ . "/../src/config/init.php";
require_once __DIR__ . "/../src/config/database.php";
require_once __DIR__ . "/../src/config/flash.php";
require_once __DIR__ . "/../vendor/autoload.php";

use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\Printer;

// Evita erro de HTML ao exibir textos vindos do banco
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// ---------- Leitura dos dados ----------

function buscarEmpresa(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT nome_empresa, telefone, logo_caminho FROM configuracoes WHERE id = 1");
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['nome_empresa' => '', 'telefone' => '', 'logo_caminho' => null];
}

function buscarImpressora(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT ip, porta FROM config_impressora WHERE id = 1");
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['ip' => '', 'porta' => 9100];
}

function buscarReserva(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, reservista, telefone,data_reserva, horario, quantidade_pessoas FROM reservas WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Uma única fonte de dados: preview e impressão usam esta função
function montarComanda(array $empresa, ?array $reserva): array
{
    return [
        'empresa'  => $empresa['nome_empresa'],
        'telefone' => $empresa['telefone'],
        'logo'     => $empresa['logo_caminho'],
        'codigo'   => $reserva ? 'ZN-' . str_pad($reserva['id'], 4, '0', STR_PAD_LEFT) : 'ZN-0000',
        'cliente'  => $reserva['reservista'] ?? 'CLIENTE TESTE',
        'telefone_cliente' => formatarTelefone($reserva['telefone'] ?? ''),
        'data'     => $reserva ? date('d/m/Y', strtotime($reserva['data_reserva'])) : date('d/m/Y'),
        'horario'  => $reserva ? substr($reserva['horario'], 0, 5) : '--:--',
        'pessoas'  => $reserva['quantidade_pessoas'] ?? 0,
        'impresso' => date('d/m/Y H:i'),
    ];
}

// ---------- Impressão ----------

function imprimirComanda(array $impressora, array $comanda): void
{
    if ($impressora['ip'] === '') {
        throw new Exception("Configure o IP da impressora antes de imprimir.");
    }

    $connector = new NetworkPrintConnector($impressora['ip'], (int) $impressora['porta'], 3);
    $p = new Printer($connector);

    try {
        $p->setJustification(Printer::JUSTIFY_CENTER);

        // Logo (só imprime se o arquivo existir)
        if (!empty($comanda['logo']) && is_file(__DIR__ . '/' . $comanda['logo'])) {
            $p->bitImage(EscposImage::load(__DIR__ . '/' . $comanda['logo'], false));
            $p->feed();
        }

        $p->setEmphasis(true);
        $p->text($comanda['empresa'] . "\n");
        $p->setEmphasis(false);
        $p->text("Comanda de reserva\n");
        $p->text("Tel: " . $comanda['telefone'] . "\n");
        $p->feed();

        $p->text("RESERVADO PARA\n");
        $p->setEmphasis(true);
        $p->setTextSize(2, 2);
        $p->text($comanda['cliente'] . "\n");
        $p->setTextSize(1, 1);
        $p->setEmphasis(false);
        $p->text("------------------------------------------\n");

        $p->setJustification(Printer::JUSTIFY_LEFT);
        $p->text(str_pad('RESERVA', 14) . $comanda['codigo'] . "\n");
        $p->text(str_pad('DATA', 14) . $comanda['data'] . "\n");
        $p->text(str_pad('HORARIO', 14) . $comanda['horario'] . "\n");
        $p->text(str_pad('PESSOAS', 14) . $comanda['pessoas'] . "\n");
        $p->text(str_pad('TELEFONE', 14) . $comanda['telefone_cliente'] . "\n");
        $p->text("------------------------------------------\n");

        $p->setJustification(Printer::JUSTIFY_CENTER);
        $p->text("Seja bem-vindo ao " . $comanda['empresa'] . "!\n");
        $p->text("Impresso em " . $comanda['impresso'] . "\n");

        $p->feed(3);
        $p->cut();
    } finally {
        $p->close();
    }
}

// função de formatar o telefone
function formatarTelefone(?string $telefone): string
{
    // Deixa só os números: "(11) 2229-6430" vira "1122296430"
    $numeros = preg_replace('/\D/', '', (string) $telefone);

    // Remove o código do Brasil (55), se a pessoa digitou junto
    if (strlen($numeros) === 13 && str_starts_with($numeros, '55')) {
        $numeros = substr($numeros, 2);
    }

    // Celular: 11 dígitos -> (11) 98412-3310
    if (strlen($numeros) === 11) {
        return sprintf('(%s) %s-%s', substr($numeros, 0, 2), substr($numeros, 2, 5), substr($numeros, 7));
    }

    // Fixo: 10 dígitos -> (11) 2229-6430
    if (strlen($numeros) === 10) {
        return sprintf('(%s) %s-%s', substr($numeros, 0, 2), substr($numeros, 2, 4), substr($numeros, 6));
    }

    // Formato desconhecido: mostra como foi digitado, ou "-" se estiver vazio
    return $telefone ?: '-';
}

// ---------- Processamento ----------

$erro = null;
$status = $_GET['status'] ?? '';

$empresa = buscarEmpresa($pdo);
$impressora = buscarImpressora($pdo);

// Lista das reservas de hoje, para escolher o preview
$reservasHoje = $pdo->query(
    "SELECT id, reservista, horario FROM reservas WHERE data_reserva = CURDATE() ORDER BY horario"
)->fetchAll(PDO::FETCH_ASSOC);

// Reserva do preview: a escolhida pelo usuário ou a primeira de hoje
$reservaId = (int) ($_GET['reserva_id'] ?? 0);
if ($reservaId === 0 && !empty($reservasHoje)) {
    $reservaId = (int) $reservasHoje[0]['id'];
}
$reserva = $reservaId ? buscarReserva($pdo, $reservaId) : null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST['acao'] ?? '';

    // Salvar conexão
    if ($acao === 'salvar') {
        $ip = trim($_POST['ip'] ?? '');
        $porta = (int) ($_POST['porta'] ?? 0);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $erro = "IP inválido. Exemplo: 192.168.0.100";
        } elseif ($porta < 1 || $porta > 65535) {
            $erro = "Porta inválida.";
        } else {
            $stmt = $pdo->prepare("UPDATE config_impressora SET ip = ?, porta = ? WHERE id = 1");
            $stmt->execute([$ip, $porta]);
            header("Location: impressora.php?status=salva#conexao");
            exit;
        }

        // Mantém o que foi digitado quando há erro
        $impressora = ['ip' => $ip, 'porta' => $porta];
    }

    // Imprimir teste
    if ($acao === 'teste') {
        try {
            imprimirComanda($impressora, montarComanda($empresa, $reserva));
            header("Location: impressora.php?status=teste_ok&reserva_id=" . $reservaId . "#teste");
            exit;
        } catch (Exception $e) {
            $erro = "Não foi possível imprimir. Confira se a impressora está ligada e na mesma rede. Detalhe: " . $e->getMessage();
        }
    }
}

$comanda = montarComanda($empresa, $reserva);

include("../views/layout/header.php");
include("../views/layout/navbar.php");
?>

<style>
    .comanda {
        width: 80mm;
        max-width: 100%;
        margin: 0 auto;
        padding: 4mm;
        background: #fff;
        color: #000;
        font-family: "Courier New", Courier, monospace;
        font-size: 12px;
        border: 1px dashed #999;
    }

    .comanda .centro {
        text-align: center;
    }

    .comanda .linha {
        display: flex;
        justify-content: space-between;
    }

    .comanda .grande {
        font-size: 20px;
        font-weight: bold;
        text-align: center;
    }

    .comanda hr {
        border-top: 1px dashed #000;
        margin: 2mm 0;
    }

    /* Simula a impressão térmica: a logo vira preto e branco */
    .comanda img {
        filter: grayscale(1) contrast(4);
        display: block;
        margin: 0 auto 2mm;
        max-height: 25mm;
    }
</style>

<main class="bgColor">
    <div class="container py-4">
        <h2 class="mb-4"><i class="bi bi-printer"></i> Impressora e comanda</h2>

        <?php if ($status === 'salva'): ?>
            <div class="alert alert-success">Configuração da impressora salva.</div>
        <?php elseif ($status === 'teste_ok'): ?>
            <div class="alert alert-success">Comanda de teste enviada para a impressora.</div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="alert alert-danger"><?= e($erro) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">

                <!-- Conexão -->
                <div class="card" id="conexao">
                    <div class="card-body">
                        <h4><i class="bi bi-ethernet"></i> Conexão de rede</h4>
                        <p class="text-muted small">Veja o IP na folha de status da Epson (ou no painel da impressora).</p>

                        <form method="POST" action="impressora.php#conexao">
                            <input type="hidden" name="acao" value="salvar">

                            <div class="mb-3">
                                <label for="ip" class="form-label">IP da impressora:</label>
                                <input type="text" class="form-control" id="ip" name="ip"
                                    placeholder="192.168.0.100" required value="<?= e($impressora['ip']) ?>">
                            </div>

                            <div class="mb-3">
                                <label for="porta" class="form-label">Porta:</label>
                                <input type="number" class="form-control" id="porta" name="porta"
                                    min="1" max="65535" required value="<?= e($impressora['porta']) ?>">
                            </div>

                            <button type="submit" class="btn button-reserva w-100">
                                <i class="bi bi-save"></i> Salvar conexão
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Teste -->
                <div class="card mt-4" id="teste">
                    <div class="card-body">
                        <h4><i class="bi bi-receipt"></i> Teste de impressão</h4>
                        <p class="text-muted small">Imprime a comanda da reserva mostrada no preview.</p>

                        <form method="POST" action="impressora.php#teste">
                            <input type="hidden" name="acao" value="teste">
                            <input type="hidden" name="reserva_id" value="<?= $reservaId ?>">
                            <button type="submit" class="btn btn-dark w-100">
                                <i class="bi bi-printer"></i> Imprimir comanda teste
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Preview -->
            <div class="col-lg-7" id="preview">
                <div class="card">
                    <div class="card-body">
                        <h4><i class="bi bi-eye"></i> Preview</h4>

                        <form method="GET" action="impressora.php#preview" class="mb-3">
                            <label for="reserva_id" class="form-label">Reserva de hoje:</label>
                            <div class="input-group">
                                <select class="form-select" id="reserva_id" name="reserva_id">
                                    <?php if (empty($reservasHoje)): ?>
                                        <option value="0">Nenhuma reserva hoje (usando dados de exemplo)</option>
                                    <?php endif; ?>
                                    <?php foreach ($reservasHoje as $r): ?>
                                        <option value="<?= (int) $r['id'] ?>" <?= $r['id'] == $reservaId ? 'selected' : '' ?>>
                                            <?= e(substr($r['horario'], 0, 5)) ?> · <?= e($r['reservista']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline-secondary">Atualizar</button>
                            </div>
                        </form>

                        <div class="comanda">
                            <?php if (!empty($comanda['logo'])): ?>
                                <img src="<?= e($comanda['logo']) ?>?v=<?= time() ?>" alt="Logo">
                            <?php endif; ?>

                            <div class="grande"><?= e($comanda['empresa']) ?></div>
                            <div class="centro">Comanda de reserva</div>
                            <div class="centro">Tel: <?= e($comanda['telefone']) ?></div>
                            <hr>

                            <div class="centro">RESERVADO PARA</div>
                            <div class="grande"><?= e($comanda['cliente']) ?></div>
                            <hr>

                            <div class="linha"><span>RESERVA</span><span><?= e($comanda['codigo']) ?></span></div>
                            <div class="linha"><span>DATA</span><span><?= e($comanda['data']) ?></span></div>
                            <div class="linha"><span>HORARIO</span><span><?= e($comanda['horario']) ?></span></div>
                            <div class="linha"><span>PESSOAS</span><span><?= e($comanda['pessoas']) ?></span></div>
                            <div class="linha"><span>TELEFONE</span><span><?= e($comanda['telefone_cliente']) ?></span></div>
                            <hr>

                            <div class="centro">Seja bem-vindo ao <?= e($comanda['empresa']) ?>!</div>
                            <div class="centro">Impresso em <?= e($comanda['impresso']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>