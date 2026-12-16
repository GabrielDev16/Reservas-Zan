<?php
// check-in da recepção: confirma a chegada dos clientes de hoje
require_once __DIR__ . "/../src/config/init.php";
exigirLogin();

// ---------- processamento ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $acao = $_POST['acao'] ?? 'confirmar';

    // a reserva pode vir pelo botão (reserva_id) ou digitada (código ZN-0012)
    $reservaId = filter_input(INPUT_POST, 'reserva_id', FILTER_VALIDATE_INT)
        ?: idDoCodigo((string) ($_POST['codigo'] ?? ''));

    $stmt = $pdo->prepare(
        "SELECT r.id, r.reservista, r.quantidade_pessoas, r.data_reserva, r.status, c.id AS checkin_id
           FROM reservas r LEFT JOIN checkin c ON c.reserva_id = r.id
          WHERE r.id = ?"
    );
    $stmt->execute([$reservaId ?: 0]);
    $r = $stmt->fetch();

    if (!$r) {
        setFlash('danger', 'Reserva não encontrada. Confira o código (ex.: ZN-0012).');
    } elseif ($acao === 'desfazer') {
        $pdo->prepare("DELETE FROM checkin WHERE reserva_id = ?")->execute([$r['id']]);
        setFlash('info', 'Check-in de ' . $r['reservista'] . ' desfeito.');
    } elseif ($r['status'] === 'cancelada') {
        setFlash('warning', 'A reserva de ' . $r['reservista'] . ' está cancelada.');
    } elseif ($r['data_reserva'] !== hoje()) {
        setFlash('warning', 'A reserva de ' . $r['reservista'] . ' é para ' . dataBr($r['data_reserva']) . ', não para hoje.');
    } elseif ($r['checkin_id']) {
        setFlash('info', $r['reservista'] . ' já fez check-in.');
    } else {
        $pdo->prepare(
            "INSERT INTO checkin (reserva_id, codigo_reserva, pessoas_presentes, data_hora_checkin)
             VALUES (?, ?, ?, NOW())"
        )->execute([$r['id'], codigoReserva((int) $r['id']), $r['quantidade_pessoas']]);
        setFlash('success', 'Chegada de ' . $r['reservista'] . ' confirmada!');
    }

    // veio do painel de reservas? volta para lá
    if (!empty($_POST['voltar'])) {
        voltar();
    }
    redirecionar('public/checkin.php');
}

// ---------- reservas de hoje ----------
$stmt = $pdo->prepare(
    "SELECT r.id, r.reservista, r.telefone, r.horario, r.quantidade_pessoas, r.observacao, c.data_hora_checkin
       FROM reservas r
       LEFT JOIN checkin c ON c.reserva_id = r.id
      WHERE r.data_reserva = ? AND r.status = 'ativa'
      ORDER BY c.data_hora_checkin IS NOT NULL, r.horario"
);
$stmt->execute([hoje()]);
$reservas = $stmt->fetchAll();

$total = count($reservas);
$confirmadas = count(array_filter($reservas, fn($r) => $r['data_hora_checkin']));
$percentual = $total ? round($confirmadas / $total * 100) : 0;

$titulo = 'Check-in';
$menu = 'checkin';
include __DIR__ . "/../views/layout/header.php";
?>

<main class="container-xl py-4">
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-person-check"></i> Check-in</h1>
        <p class="text-body-secondary mb-0"><?= ucfirst(dataPorExtenso(hoje())) ?></p>
    </div>

    <div class="row g-4">
        <!-- confirmar pelo código -->
        <div class="col-lg-4">
            <div class="card painel mb-4">
                <div class="card-body">
                    <h2 class="h5">Confirmar pelo código</h2>
                    <p class="text-body-secondary small">Digite o código da reserva. Pode ser só o número: <strong>12</strong> vale como ZN-0012.</p>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <?= csrfCampo() ?>
                        <div class="input-group input-group-lg mb-2">
                            <span class="input-group-text">#</span>
                            <input type="text" class="form-control text-uppercase" id="codigo" name="codigo"
                                placeholder="ZN-0012" required autocomplete="off" autofocus aria-label="Código da reserva">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Confirmar chegada
                        </button>
                    </form>
                </div>
            </div>

            <!-- progresso -->
            <div class="card painel">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline mb-2">
                        <h2 class="h5 mb-0">Chegadas</h2>
                        <span class="fw-semibold"><?= $confirmadas ?> de <?= $total ?></span>
                    </div>
                    <div class="progress" role="progressbar" aria-label="Chegadas confirmadas" aria-valuenow="<?= $percentual ?>" aria-valuemin="0" aria-valuemax="100" style="height: 10px">
                        <div class="progress-bar bg-success" style="width: <?= $percentual ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- lista de hoje -->
        <div class="col-lg-8">
            <div class="card painel">
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                        <h2 class="h5 mb-0 align-self-sm-center">Chegadas previstas</h2>
                        <input type="search" class="form-control" style="max-width: 260px" placeholder="Filtrar por nome"
                            data-filtro="#listaCheckin .item-checkin" aria-label="Filtrar por nome">
                    </div>

                    <?php if ($total === 0): ?>
                        <div class="text-center py-5 vazio">
                            <i class="bi bi-calendar2"></i>
                            <p class="mb-0">Nenhuma reserva para hoje.</p>
                        </div>
                    <?php endif; ?>

                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3" id="listaCheckin">
                        <?php foreach ($reservas as $r):
                            $presente = (bool) $r['data_hora_checkin']; ?>
                            <div class="col item-checkin" data-busca="<?= e(mb_strtolower($r['reservista'] . ' ' . codigoReserva((int) $r['id']))) ?>">
                                <div class="card h-100 checkin-card <?= $presente ? 'presente' : '' ?>">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold fs-5"><?= horaCurta($r['horario']) ?></span>
                                            <?php if ($presente): ?>
                                                <span class="selo selo-presente">Chegou <?= date('H:i', strtotime($r['data_hora_checkin'])) ?></span>
                                            <?php else: ?>
                                                <span class="selo selo-aguardando">Aguardando</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="fw-semibold"><?= e($r['reservista']) ?></div>
                                        <div class="small text-body-secondary mb-2">
                                            <?= codigoReserva((int) $r['id']) ?> · <i class="bi bi-people"></i> <?= (int) $r['quantidade_pessoas'] ?> pessoas
                                        </div>
                                        <?php if (!empty($r['observacao'])): ?>
                                            <div class="small obs-texto mb-2"><i class="bi bi-chat-left-text"></i> <?= e($r['observacao']) ?></div>
                                        <?php endif; ?>

                                        <div class="mt-auto d-flex gap-2">
                                            <?php if ($presente): ?>
                                                <a href="<?= url('public/comanda.php?id=' . (int) $r['id']) ?>" class="btn btn-sm btn-outline-dark flex-fill">
                                                    <i class="bi bi-receipt"></i> Comanda
                                                </a>
                                                <form method="POST" action="" data-confirmar="Desfazer o check-in de <?= e($r['reservista']) ?>?">
                                                    <?= csrfCampo() ?>
                                                    <input type="hidden" name="reserva_id" value="<?= (int) $r['id'] ?>">
                                                    <button type="submit" name="acao" value="desfazer" class="btn btn-sm btn-light border" title="Desfazer check-in">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" action="" class="flex-fill">
                                                    <?= csrfCampo() ?>
                                                    <input type="hidden" name="reserva_id" value="<?= (int) $r['id'] ?>">
                                                    <button type="submit" class="btn btn-success w-100">
                                                        <i class="bi bi-check-lg"></i> Confirmar chegada
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
