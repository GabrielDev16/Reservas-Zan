<?php
// configuração da impressora térmica de rede + teste + preview da comanda
require_once __DIR__ . "/../src/config/init.php";
require_once RAIZ . "/src/helpers/comanda.php";
exigirLogin();

$empresa = buscarEmpresa($pdo);
$impressora = buscarImpressora($pdo);

// reservas de hoje, para escolher qual aparece no preview
$stmt = $pdo->prepare(
    "SELECT id, reservista, horario FROM reservas
      WHERE data_reserva = ? AND status = 'ativa' ORDER BY horario"
);
$stmt->execute([hoje()]);
$reservasHoje = $stmt->fetchAll();

// reserva do preview: a escolhida (GET ou POST) ou a primeira de hoje
$reservaId = (int) ($_POST['reserva_id'] ?? $_GET['reserva_id'] ?? 0);
if ($reservaId === 0 && $reservasHoje) {
    $reservaId = (int) $reservasHoje[0]['id'];
}
$reserva = $reservaId ? buscarReserva($pdo, $reservaId) : null;

// ---------- processamento ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $ip = trim($_POST['ip'] ?? '');
        $porta = (int) ($_POST['porta'] ?? 0);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            setFlash('danger', 'IP inválido. Exemplo: 192.168.0.100');
        } elseif ($porta < 1 || $porta > 65535) {
            setFlash('danger', 'Porta inválida (a padrão das térmicas é 9100).');
        } else {
            // cria a linha se ainda não existir (antes, o UPDATE não fazia nada)
            $pdo->prepare(
                "INSERT INTO config_impressora (id, ip, porta) VALUES (1, ?, ?)
                 ON DUPLICATE KEY UPDATE ip = VALUES(ip), porta = VALUES(porta)"
            )->execute([$ip, $porta]);
            setFlash('success', 'Configuração da impressora salva.');
        }
    }

    if ($acao === 'teste') {
        try {
            imprimirComanda($impressora, montarComanda($empresa, $reserva));
            setFlash('success', 'Comanda de teste enviada para a impressora.');
        } catch (Throwable $e) {
            error_log('Erro ao imprimir teste: ' . $e->getMessage());
            setFlash('danger', 'Não foi possível imprimir. Confira se a impressora está ligada e na mesma rede do servidor. (' . $e->getMessage() . ')');
        }
    }

    redirecionar('public/impressora.php?reserva_id=' . $reservaId);
}

$comanda = montarComanda($empresa, $reserva);

$titulo = 'Impressora';
$menu = 'impressora';
include __DIR__ . "/../views/layout/header.php";
?>

<main class="container-xl py-4">
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-printer"></i> Impressora e comanda</h1>
        <p class="text-body-secondary mb-0">Configure a térmica de rede e confira como a comanda sai.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <!-- conexão -->
            <div class="card painel mb-4" id="conexao">
                <div class="card-body">
                    <h2 class="h5"><i class="bi bi-ethernet"></i> Conexão de rede</h2>
                    <p class="text-body-secondary small">O IP aparece na folha de status da impressora (segure o botão FEED ao ligar).</p>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <?= csrfCampo() ?>
                        <input type="hidden" name="acao" value="salvar">
                        <input type="hidden" name="reserva_id" value="<?= $reservaId ?>">

                        <div class="row g-2 mb-3">
                            <div class="col-8">
                                <label for="ip" class="form-label">IP da impressora</label>
                                <input type="text" class="form-control" id="ip" name="ip" inputmode="decimal"
                                    placeholder="192.168.0.100" required value="<?= e($impressora['ip']) ?>">
                            </div>
                            <div class="col-4">
                                <label for="porta" class="form-label">Porta</label>
                                <input type="number" class="form-control" id="porta" name="porta"
                                    min="1" max="65535" required value="<?= e($impressora['porta']) ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save"></i> Salvar conexão
                        </button>
                    </form>
                </div>
            </div>

            <!-- teste -->
            <div class="card painel mb-4" id="teste">
                <div class="card-body">
                    <h2 class="h5"><i class="bi bi-receipt"></i> Teste de impressão</h2>
                    <p class="text-body-secondary small">Envia para a impressora de rede a comanda mostrada ao lado.</p>
                    <div class="d-grid gap-2">
                        <form method="POST" action="">
                            <?= csrfCampo() ?>
                            <input type="hidden" name="acao" value="teste">
                            <input type="hidden" name="reserva_id" value="<?= $reservaId ?>">
                            <button type="submit" class="btn btn-dark w-100">
                                <i class="bi bi-ethernet"></i> Imprimir teste na rede
                            </button>
                        </form>
                        <button type="button" class="btn btn-outline-dark" onclick="window.print()">
                            <i class="bi bi-printer"></i> Imprimir teste pelo navegador
                        </button>
                    </div>
                </div>
            </div>

            <div class="alert alert-warning small mb-0">
                <i class="bi bi-info-circle"></i>
                <strong>Sistema hospedado na internet?</strong> O servidor não enxerga a rede do restaurante,
                então a impressão "na rede" não alcança a térmica. Nesse caso, instale a térmica no computador
                da recepção e use <strong>Imprimir pelo navegador</strong>.
            </div>
        </div>

        <!-- preview -->
        <div class="col-lg-7" id="preview">
            <div class="card painel">
                <div class="card-body">
                    <h2 class="h5"><i class="bi bi-eye"></i> Preview</h2>

                    <form method="GET" action="" class="mb-3">
                        <label for="reserva_id" class="form-label">Reserva de hoje</label>
                        <select class="form-select" id="reserva_id" name="reserva_id" onchange="this.form.submit()">
                            <?php if (!$reservasHoje): ?>
                                <option value="0">Nenhuma reserva hoje (dados de exemplo)</option>
                            <?php endif; ?>
                            <?php foreach ($reservasHoje as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $reservaId ? 'selected' : '' ?>>
                                    <?= e(horaCurta($r['horario'])) ?> · <?= e($r['reservista']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <div class="area-comanda">
                        <?php include __DIR__ . "/../views/comanda/comanda.php"; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
