<?php
// painel de reservas: resumo do dia, lista e modais de criar/editar
require_once __DIR__ . "/../../src/config/init.php";
exigirLogin();

// ---------- filtros ----------
// data escolhida (padrão: hoje)
$data = $_GET['data'] ?? hoje();
$dataObj = DateTime::createFromFormat('!Y-m-d', $data);
if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
    $data = hoje();
}
$anterior = date('Y-m-d', strtotime($data . ' -1 day'));
$proximo = date('Y-m-d', strtotime($data . ' +1 day'));
$ehHoje = $data === hoje();

// busca por nome, telefone ou código (procura em todas as datas)
$busca = trim($_GET['q'] ?? '');

$reservas = [];
$resumo = ['ativas' => 0, 'pessoas' => 0, 'checkins' => 0, 'canceladas' => 0];
$erro = null;

try {
    if ($busca !== '') {
        $digitos = preg_replace('/\D/', '', $busca);
        $stmt = $pdo->prepare(
            "SELECT r.*, c.data_hora_checkin
               FROM reservas r
               LEFT JOIN checkin c ON c.reserva_id = r.id
              WHERE r.reservista LIKE ?
                 OR (? <> '' AND REGEXP_REPLACE(r.telefone, '[^0-9]', '') LIKE ?)
                 OR r.id = ?
              ORDER BY r.data_reserva DESC, r.horario
              LIMIT 100"
        );
        $stmt->execute(['%' . $busca . '%', $digitos, '%' . $digitos . '%', idDoCodigo($busca) ?? 0]);
        $reservas = $stmt->fetchAll();
    } else {
        // reservas do dia: ativas primeiro (por horário), canceladas no fim
        $stmt = $pdo->prepare(
            "SELECT r.*, c.data_hora_checkin
               FROM reservas r
               LEFT JOIN checkin c ON c.reserva_id = r.id
              WHERE r.data_reserva = ?
              ORDER BY r.status = 'cancelada', r.horario, r.id"
        );
        $stmt->execute([$data]);
        $reservas = $stmt->fetchAll();

        foreach ($reservas as $r) {
            if ($r['status'] === 'cancelada') {
                $resumo['canceladas']++;
                continue;
            }
            $resumo['ativas']++;
            $resumo['pessoas'] += (int) $r['quantidade_pessoas'];
            if ($r['data_hora_checkin']) {
                $resumo['checkins']++;
            }
        }
    }
} catch (PDOException $e) {
    error_log('Erro ao listar reservas: ' . $e->getMessage());
    $erro = str_contains($e->getMessage(), 'Unknown column')
        ? 'Banco desatualizado: faça um backup e rode database/migracao_v2.sql no DBeaver.'
        : 'Não foi possível carregar as reservas.';
}

// dados digitados antes de um erro de validação (reabre o modal preenchido)
$formAnterior = $_SESSION['form_reserva'] ?? null;
unset($_SESSION['form_reserva']);

// situação de cada reserva, para o selo colorido
function situacao(array $r): array
{
    if ($r['status'] === 'cancelada') {
        return ['Cancelada', 'cancelada'];
    }
    if ($r['data_hora_checkin']) {
        return ['Chegou ' . date('H:i', strtotime($r['data_hora_checkin'])), 'presente'];
    }
    if ($r['data_reserva'] < hoje()) {
        return ['Não veio', 'faltou'];
    }
    return ['Aguardando', 'aguardando'];
}

// botões de ação de uma reserva (usado na tabela e nos cards do celular)
function acoes(array $r): void
{
    $id = (int) $r['id'];
    $cancelada = $r['status'] === 'cancelada';
    $podeCheckin = !$cancelada && !$r['data_hora_checkin'] && $r['data_reserva'] === hoje();
    // dados da reserva para o modal de edição (lidos pelo app.js)
    $json = e(json_encode([
        'id' => $id,
        'codigo' => codigoReserva($id),
        'reservista' => $r['reservista'],
        'telefone' => $r['telefone'],
        'data_reserva' => $r['data_reserva'],
        'horario' => horaCurta($r['horario']),
        'quantidade_pessoas' => (int) $r['quantidade_pessoas'],
        'observacao' => $r['observacao'] ?? '',
    ]));
    ?>
    <div class="acoes">
        <?php if ($podeCheckin): ?>
            <form method="POST" action="<?= url('public/checkin.php') ?>">
                <?= csrfCampo() ?>
                <input type="hidden" name="reserva_id" value="<?= $id ?>">
                <input type="hidden" name="voltar" value="1">
                <button type="submit" class="btn btn-sm btn-success" title="Confirmar chegada">
                    <i class="bi bi-person-check"></i><span class="d-lg-none d-xl-inline"> Check-in</span>
                </button>
            </form>
        <?php endif; ?>

        <?php if (!$cancelada): ?>
            <a href="<?= url('public/comanda.php?id=' . $id) ?>" class="btn btn-sm btn-outline-dark" title="Comanda">
                <i class="bi bi-receipt"></i><span class="d-lg-none d-xl-inline"> Comanda</span>
            </a>
        <?php endif; ?>

        <div class="dropdown">
            <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mais ações">
                <i class="bi bi-three-dots"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <button class="dropdown-item" type="button" data-editar-reserva="<?= $json ?>">
                        <i class="bi bi-pencil"></i> Editar
                    </button>
                </li>
                <li>
                    <a class="dropdown-item" href="<?= e(linkWhatsapp($r['telefone'])) ?>" target="_blank" rel="noopener">
                        <i class="bi bi-whatsapp"></i> Abrir WhatsApp
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="<?= url('public/reservas/status.php') ?>"
                        <?= $cancelada ? '' : 'data-confirmar="Cancelar a reserva de ' . e($r['reservista']) . '?"' ?>>
                        <?= csrfCampo() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <?php if ($cancelada): ?>
                            <button class="dropdown-item" type="submit" name="acao" value="reativar">
                                <i class="bi bi-arrow-counterclockwise"></i> Reativar
                            </button>
                        <?php else: ?>
                            <button class="dropdown-item text-danger" type="submit" name="acao" value="cancelar">
                                <i class="bi bi-x-circle"></i> Cancelar reserva
                            </button>
                        <?php endif; ?>
                    </form>
                </li>
            </ul>
        </div>
    </div>
<?php
}

$titulo = 'Reservas';
$menu = 'reservas';
include __DIR__ . "/../../views/layout/header.php";
?>

<main class="container-xl py-4">

    <!-- cabeçalho da página -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0">Painel de reservas</h1>
            <p class="text-body-secondary mb-0">
                <?= $busca !== '' ? 'Resultados da busca' : ucfirst(dataPorExtenso($data)) . ($ehHoje ? ' · hoje' : '') ?>
            </p>
        </div>
        <div class="d-flex gap-2 w-100 w-sm-auto">
            <a href="<?= url('public/checkin.php') ?>" class="btn btn-outline-dark flex-fill">
                <i class="bi bi-person-check"></i> Check-in
            </a>
            <button type="button" class="btn btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#modalNova">
                <i class="bi bi-plus-lg"></i> Nova reserva
            </button>
        </div>
    </div>

    <!-- filtros: navegação por dia + busca -->
    <div class="card painel mb-4">
        <div class="card-body d-flex flex-column flex-md-row gap-2 align-items-md-center">
            <form method="GET" action="" class="d-flex gap-2 align-items-center">
                <a href="?data=<?= $anterior ?>" class="btn btn-light border" aria-label="Dia anterior"><i class="bi bi-chevron-left"></i></a>
                <input type="date" name="data" value="<?= e($data) ?>" class="form-control" style="max-width: 180px"
                    onchange="this.form.submit()" aria-label="Escolher data">
                <a href="?data=<?= $proximo ?>" class="btn btn-light border" aria-label="Próximo dia"><i class="bi bi-chevron-right"></i></a>
                <?php if (!$ehHoje || $busca !== ''): ?>
                    <a href="?" class="btn btn-link text-decoration-none">Hoje</a>
                <?php endif; ?>
            </form>

            <form method="GET" action="" class="ms-md-auto flex-grow-1" style="max-width: 420px">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="<?= e($busca) ?>" class="form-control"
                        placeholder="Buscar nome, telefone ou código">
                    <?php if ($busca !== ''): ?>
                        <a href="?" class="btn btn-light border" aria-label="Limpar busca"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- resumo do dia -->
    <?php if ($busca === ''): ?>
        <div class="row g-3 mb-4">
            <?php
            $cartoes = [
                ['Reservas', $resumo['ativas'], 'calendar-check', 'primario'],
                ['Pessoas esperadas', $resumo['pessoas'], 'people', 'azul'],
                ['Check-ins', $resumo['checkins'] . ($resumo['ativas'] ? ' / ' . $resumo['ativas'] : ''), 'person-check', 'verde'],
                ['Canceladas', $resumo['canceladas'], 'calendar-x', 'vermelho'],
            ];
            foreach ($cartoes as [$rotulo, $valor, $icone, $cor]): ?>
                <div class="col-6 col-lg-3">
                    <div class="card painel stat h-100">
                        <div class="card-body">
                            <span class="stat-icone stat-<?= $cor ?>"><i class="bi bi-<?= $icone ?>"></i></span>
                            <div>
                                <div class="stat-rotulo"><?= $rotulo ?></div>
                                <div class="stat-valor"><?= e($valor) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- lista -->
    <?php if ($erro): ?>
        <div class="alert alert-danger"><?= e($erro) ?></div>

    <?php elseif (!$reservas): ?>
        <div class="card painel">
            <div class="card-body text-center py-5 vazio">
                <i class="bi bi-calendar2-x"></i>
                <p class="mb-3"><?= $busca !== '' ? 'Nenhuma reserva encontrada.' : 'Nenhuma reserva para este dia.' ?></p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNova">
                    <i class="bi bi-plus-lg"></i> Criar reserva
                </button>
            </div>
        </div>

    <?php else: ?>
        <!-- tabela (tablet e computador) -->
        <div class="card painel d-none d-md-block">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 tabela-reservas">
                    <thead>
                        <tr>
                            <th>Horário</th>
                            <th>Cliente</th>
                            <th class="text-center">Pessoas</th>
                            <?php if ($busca !== ''): ?><th>Data</th><?php endif; ?>
                            <th>Situação</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservas as $r):
                            [$rotulo, $classe] = situacao($r); ?>
                            <tr class="<?= $r['status'] === 'cancelada' ? 'linha-cancelada' : '' ?>">
                                <td class="fw-semibold fs-5"><?= horaCurta($r['horario']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($r['reservista']) ?></div>
                                    <div class="small text-body-secondary">
                                        <?= codigoReserva((int) $r['id']) ?> · <?= e(formatarTelefone($r['telefone'])) ?>
                                    </div>
                                    <?php if (!empty($r['observacao'])): ?>
                                        <div class="small obs-texto"><i class="bi bi-chat-left-text"></i> <?= e($r['observacao']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><span class="pessoas"><i class="bi bi-people"></i> <?= (int) $r['quantidade_pessoas'] ?></span></td>
                                <?php if ($busca !== ''): ?><td><?= dataBr($r['data_reserva']) ?></td><?php endif; ?>
                                <td><span class="selo selo-<?= $classe ?>"><?= e($rotulo) ?></span></td>
                                <td class="text-end"><?php acoes($r); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- cards (celular) -->
        <div class="d-md-none d-flex flex-column gap-2">
            <?php foreach ($reservas as $r):
                [$rotulo, $classe] = situacao($r); ?>
                <div class="card painel reserva-card <?= $r['status'] === 'cancelada' ? 'linha-cancelada' : '' ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold fs-4 lh-1"><?= horaCurta($r['horario']) ?></div>
                                <?php if ($busca !== ''): ?><div class="small text-body-secondary"><?= dataBr($r['data_reserva']) ?></div><?php endif; ?>
                            </div>
                            <span class="selo selo-<?= $classe ?>"><?= e($rotulo) ?></span>
                        </div>
                        <div class="fw-semibold"><?= e($r['reservista']) ?></div>
                        <div class="small text-body-secondary mb-2">
                            <?= codigoReserva((int) $r['id']) ?> · <i class="bi bi-people"></i> <?= (int) $r['quantidade_pessoas'] ?> pessoas
                        </div>
                        <?php if (!empty($r['observacao'])): ?>
                            <div class="small obs-texto mb-2"><i class="bi bi-chat-left-text"></i> <?= e($r['observacao']) ?></div>
                        <?php endif; ?>
                        <?php acoes($r); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- botão flutuante de nova reserva (só no celular) -->
<button type="button" class="btn btn-primary fab d-md-none" data-bs-toggle="modal" data-bs-target="#modalNova" aria-label="Nova reserva">
    <i class="bi bi-plus-lg"></i>
</button>

<!-- modal: nova reserva -->
<div class="modal fade" id="modalNova" tabindex="-1" aria-labelledby="modalNovaTitulo" aria-hidden="true"
    data-data-padrao="<?= e(max($data, hoje())) ?>"
    <?= $formAnterior ? 'data-reabrir="' . e(json_encode($formAnterior)) . '"' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form class="modal-content needs-validation" method="POST" action="<?= url('public/reservas/nova.php') ?>" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalNovaTitulo"><i class="bi bi-calendar-plus"></i> Nova reserva</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <?= csrfCampo() ?>
                <?php $p = 'nova'; include __DIR__ . "/../../views/reservas/form.php"; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Salvar reserva</button>
            </div>
        </form>
    </div>
</div>

<!-- modal: editar reserva (um só, preenchido pelo app.js com os dados da linha clicada) -->
<div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form class="modal-content needs-validation" method="POST" action="<?= url('public/reservas/atualizar.php') ?>" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalEditarTitulo"><i class="bi bi-pencil-square"></i> Editar reserva <span data-campo="codigo" class="text-body-secondary"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <?= csrfCampo() ?>
                <input type="hidden" name="id">
                <?php $p = 'edit'; include __DIR__ . "/../../views/reservas/form.php"; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Salvar alterações</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . "/../../views/layout/footer.php"; ?>
