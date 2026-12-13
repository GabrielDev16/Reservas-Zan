<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../../src/config/init.php";
require_once __DIR__ . "/../../src/config/flash.php";
// cabeçalho da página

include("../../views/layout/header.php");
include("../../views/layout/navbar.php");

?>

<!-- criando o contador de errors -->
<?php
require_once __DIR__ . "/../../src/config/database.php";

$reservas = [];
$error = null;

try {
    $sql = "SELECT id, reservista, telefone, data_reserva, horario, quantidade_pessoas
            FROM reservas
            ORDER BY data_reserva, horario";

    $stmt = $pdo->query($sql);

    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao listar as reservas " . $e->getMessage());

    $error = "Não foi possivel carregar as reservas";
}
?>

<?php $flash = getFlash(); ?>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] ?> alert-dismissible fade show" role="alert">
        <?= $flash['mensagem'] ?>
    </div>
<?php endif; ?>

<body class="bgColor">
    <!-- conteudo principal da página -->
    <main class="container ">


        <!-- Modal -->
        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Cadastro de Reserva</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="nova.php">
                            <div class="mb-3">
                                <label for="cliente" class="form-label">Cliente</label>
                                <input type="text" class="form-control" id="cliente" aria-describedby="emailHelp" name="reservista" required>

                            </div>
                            <div class="mb-3">
                                <label for="telefone" class="form-label">WhatsApp</label>
                                <input type="tel" class="form-control" id="telefone" name="telefone" required>
                            </div>
                            <div class="mb-3 d-flex gap-1">
                                <div class="date-form w-50">
                                    <label for="data" class="form-label">Data:</label>
                                    <input type="date" class="form-control" id="data" name="data_reserva" required>
                                </div>

                                <div class="time-form w-50">
                                    <label for="horario" class="form-label">Horario:</label>
                                    <input type="time" class="form-control" id="horario" name="horario" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="pessoas" class="form-label">Pessoas:</label>
                                <input type="number" class="form-control" id="pessoas" name="quantidade_pessoas" required>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                                <button type="submit" class="btn btn-primary">Cadastrar Reserva</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>


        <!-- linha do cabeçalho -->
        <div class="row mt-3">
            <div class="header-main w-100 d-flex justify-content-between align-items-center">

                <h2>Painel de Reservas</h2>
                <div class="button-painel ">
                    <a href="../checkin.php" class="btn btn-light"><i class="bi bi-qr-code-scan"></i> Check-In</a>

                    <!-- Button trigger modal -->
                    <button type="button" class="btn button-reserva" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
                        <i class="bi bi-plus-circle"></i> Nova Reserva
                    </button>
                </div>
            </div>
        </div>

        <!-- linha dos cards -->
        <div class="row mt-4">
            <!-- card 01 -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <div class="header-card d-flex justify-content-between w-100 align-items-center">
                            <span class="title-card">Reservas Hoje</span>
                            <i class="bi bi-calendar"></i>
                        </div>
                        <h3 class="number-card"></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <!-- card 02 -->

                <div class="card">
                    <div class="card-body">
                        <div class="header-card d-flex justify-content-between w-100 align-items-center">
                            <span class="title-card">Aviso 30 min antes</span>
                            <i class="bi bi-bell"></i>
                        </div>
                        <h3 class="number-card"></h3>
                    </div>
                </div>

            </div>
            <div class="col-md-3">
                <!-- card 03 -->

                <div class="card">
                    <div class="card-body">
                        <div class="header-card d-flex justify-content-between w-100 align-items-center">
                            <span class="title-card">Check-In Realizado</span>
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                        <h3 class="number-card"></h3>
                    </div>
                </div>

            </div>
            <div class="col-md-3">
                <!-- card 04 -->

                <div class="card">
                    <div class="card-body">
                        <div class="header-card d-flex justify-content-between w-100 align-items-center">
                            <span class="title-card">Canceladas</span>
                            <i class="bi bi-calendar-x"></i>
                        </div>
                        <h3 class="number-card"></h3>
                    </div>
                </div>

            </div>
        </div>

        <!-- mensagem de erro ao carregar a tabela -->
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error); ?>
            </div>

        <?php elseif (empty($reservas)): ?>
            <div class="alert alert-info mt-4" role="alert">
                Nenhuma Reserva Cadastrada
            </div>

            <!-- tabela de listagem -->
        <?php else: ?>

            <div class="border rounded-3 overflow-auto mt-5">
                <table class="table table-striped mb-0 text-center">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Telefone</th>
                            <th scope="col">Data</th>
                            <th scope="col">Horario</th>
                            <th scope="col">Quantidade de pessoas</th>
                            <th scope="col">Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($reservas as $r) : ?>
                            <tr>
                                <td><?= sprintf("#ZN-%04d", $r['id']) ?></td>
                                <td><?= htmlspecialchars($r['reservista']) ?></td>
                                <td><?= htmlspecialchars($r['telefone']) ?></td>
                                <td><?= date('d/m/y', strtotime($r['data_reserva'])) ?></td>
                                <td><?= substr($r['horario'], 0, 5) ?>h</td>
                                <td><?= $r['quantidade_pessoas'] ?> Pessoas</td>
                                <td>
                                    <div class="button-painel ">
                                        <a href="#" class="btn btn-light"> Editar</a>
                                        <a href="#" class="btn button-reserva">Comanda</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </main>
</body>

<?php
include("../../views/layout/footer.php")
?>