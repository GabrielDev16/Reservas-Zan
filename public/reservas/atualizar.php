<?php
// edita uma reserva (recebe o POST do modal "Editar reserva")
require_once __DIR__ . "/../../src/config/init.php";
exigirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('public/reservas/reserva.php');
}
exigirCsrf();

// a reserva existe?
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT id, data_reserva FROM reservas WHERE id = ?");
$stmt->execute([$id ?: 0]);
$atual = $stmt->fetch();

if (!$atual) {
    setFlash('danger', 'Reserva não encontrada.');
    voltar();
}

// passa a data original: editar uma reserva antiga sem mudar a data é permitido
[$dados, $erros] = validarReserva($_POST, $atual['data_reserva']);

if ($erros) {
    foreach ($erros as $erro) {
        setFlash('danger', $erro);
    }
    voltar();
}

try {
    $stmt = $pdo->prepare(
        "UPDATE reservas
            SET reservista = ?, telefone = ?, data_reserva = ?, horario = ?,
                quantidade_pessoas = ?, observacao = ?
          WHERE id = ?"
    );
    $stmt->execute([
        $dados['reservista'],
        $dados['telefone'],
        $dados['data_reserva'],
        $dados['horario'],
        $dados['quantidade_pessoas'],
        $dados['observacao'] ?: null,
        $id,
    ]);

    setFlash('success', 'Reserva ' . codigoReserva($id) . ' atualizada.');
} catch (PDOException $e) {
    error_log('Erro ao atualizar reserva: ' . $e->getMessage());
    setFlash('danger', 'Não foi possível atualizar a reserva.');
}

voltar();
