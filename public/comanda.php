<?php
// comanda de uma reserva: preview + impressão
// Duas formas de imprimir:
//  1) "Imprimir pelo navegador": usa a impressora instalada no computador da recepção
//     (funciona com o sistema hospedado na internet).
//  2) "Impressora de rede": o servidor envia direto para o IP da térmica
//     (só funciona se o servidor estiver na mesma rede da impressora).
require_once __DIR__ . "/../src/config/init.php";
require_once RAIZ . "/src/helpers/comanda.php";
exigirLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$reserva = buscarReserva($pdo, $id);

if (!$reserva) {
    setFlash('danger', 'Reserva não encontrada.');
    redirecionar('public/reservas/reserva.php');
}

$comanda = montarComanda(buscarEmpresa($pdo), $reserva);

// enviar para a impressora de rede
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    try {
        imprimirComanda(buscarImpressora($pdo), $comanda);
        setFlash('success', 'Comanda enviada para a impressora.');
    } catch (Throwable $e) {
        error_log('Erro ao imprimir: ' . $e->getMessage());
        setFlash('danger', 'Não foi possível imprimir na impressora de rede. Use "Imprimir pelo navegador" ou confira a impressora. (' . $e->getMessage() . ')');
    }
    redirecionar('public/comanda.php?id=' . $id);
}

$titulo = 'Comanda ' . $comanda['codigo'];
$menu = 'reservas';
include __DIR__ . "/../views/layout/header.php";
?>

<main class="container-xl py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 nao-imprimir">
        <div>
            <a href="<?= url('public/reservas/reserva.php?data=' . $reserva['data_reserva']) ?>" class="text-decoration-none small">
                <i class="bi bi-arrow-left"></i> Voltar às reservas
            </a>
            <h1 class="h3 mb-0">Comanda <?= e($comanda['codigo']) ?></h1>
        </div>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-md-6 col-lg-5 order-md-2">
            <div class="area-comanda">
                <?php include __DIR__ . "/../views/comanda/comanda.php"; ?>
            </div>
        </div>

        <div class="col-md-6 col-lg-4 order-md-1 nao-imprimir">
            <div class="card painel">
                <div class="card-body d-grid gap-2">
                    <h2 class="h5">Imprimir</h2>
                    <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir pelo navegador
                    </button>
                    <p class="small text-body-secondary mb-2">
                        Use a impressora térmica instalada neste computador. Na janela de impressão,
                        escolha a térmica, margens "Nenhuma" e desmarque "Cabeçalhos e rodapés".
                    </p>

                    <form method="POST" action="">
                        <?= csrfCampo() ?>
                        <button type="submit" class="btn btn-outline-dark w-100">
                            <i class="bi bi-ethernet"></i> Enviar para impressora de rede
                        </button>
                    </form>
                    <p class="small text-body-secondary mb-0">
                        Envia direto para o IP configurado em <a href="<?= url('public/impressora.php') ?>">Impressora</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
