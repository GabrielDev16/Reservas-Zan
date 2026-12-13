<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../src/config/init.php";
require_once __DIR__ . "/../src/config/database.php";
require_once __DIR__ . "/../src/config/flash.php";
// cabeçalho da página

// logica do processamento de confirmar presença do cliente
if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reserva_id'])){
    $reservaId = (int) $_POST['reserva_id'];

    // a resrva existe e é hj
    $stmt = $pdo->prepare("SELECT id FROM reservas WHERE id = ? AND data_reserva = CURDATE()");
    $stmt->execute([$reservaId]);

    if($stmt->fetch()){
        // ainda não fez o checkin?
        $stmt = $pdo->prepare(
            "INSERT INTO checkin (reserva_id, codigo_reserva, pessoas_presentes)
                 SELECT id, CONCAT('ZN-', LPAD(id, 4, '0')), quantidade_pessoas
                 FROM reservas WHERE id = ?"
        );
        $stmt->execute([$reservaId]);
    }

    // volta a página de checkin
    header("Location: checkin.php");
    exit;
}


include("../views/layout/header.php");
include("../views/layout/navbar.php");

?>
<main class="bgColor">
    <div class="container  min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row h-100 d-flex justify-content-center g-4 w-100">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">

                        <h2><i class="bi bi-person-check-fill"></i> Check-In</h2>

                        <p>Confirme a chegada do cliente pelo código da reserva ou selecione na lista as chegadas de hoje.</p>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="codigo" class="form-label">Código da reserva:</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" placeholder="Digite o código da reserva">
                            </div>
                            <button type="button" class="btn button-reserva w-100"><i class="bi bi-check-circle"></i> Confirmar Check-in</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">

                <!-- buscando as reservas de hoje -->
                <?php
                $sql = "SELECT r.id, r.reservista, r.horario, r.quantidade_pessoas, c.data_hora_checkin
        FROM reservas r
        LEFT JOIN checkin c ON c.reserva_id = r.id
        WHERE r.data_reserva = CURDATE()
        ORDER BY r.horario";

                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // ! controladores para os selo x de y confirmados
                $total = count($reservas);
                $confirmadas = 0;
                foreach ($reservas as $r) {
                    if (!empty($r['data_hora_checkin'])) {
                        $confirmadas++;
                    }
                }
                ?>



                <div class="overflow-y-auto overflow-x-hidden border rounded p-3 bg-light h-100" style="max-height: 450px;">
                    <!-- badger de exibição de reservas confirmadas -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="m-0">Chegadas Previstas</h4>
                        <span class="badge bg-light text-dark border"><?= $confirmadas ?> de <?= $total ?> confirmados</span>
                    </div>
                    <hr>
                    <div class="row row-cols-1 row-cols-md-3 g-3">

                        <?php if ($total === 0): ?>
                            <p class="text-muted text-center">Nenhuma reserva para hoje.</p>
                        <?php endif; ?>

                        <?php foreach ($reservas as $r):
                            $codigo   = 'ZN-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT);
                            $presente = !empty($r['data_hora_checkin']);
                        ?>

                            <div class="col">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <small>#<?= $codigo ?></small>
                                            <?php if ($presente): ?>
                                                <span class="badge bg-success">Presente (<?= date('H:i', strtotime($r['data_hora_checkin'])) ?>)</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Aguardando</span>
                                            <?php endif; ?>
                                        </div>

                                        <h5 class="card-title"><?= htmlspecialchars($r['reservista']) ?></h5>
                                        <p class="card-text"><?= substr($r['horario'], 0, 5) ?>h · <?= $r['quantidade_pessoas'] ?> pessoas</p>

                                        <?php if ($presente): ?>
                                            <button type="button" class="btn btn-secondary w-100" disabled>Check-In Concluído</button>
                                        <?php else: ?>
                                            <form action="checkin.php" method="POST">
                                                <input type="hidden" name="reserva_id" value="<?= $r['id'] ?>">
                                                <button type="submit" class="btn button-reserva w-100">Confirmar Presença</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                        <?php endforeach; ?>


                        <!-- Adiciona mais .col aqui (ou via foreach do PHP) para testar a rolagem vertical -->
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>