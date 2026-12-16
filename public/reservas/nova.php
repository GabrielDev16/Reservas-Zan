<?php
// cria uma reserva (recebe o POST do modal "Nova reserva")
require_once __DIR__ . "/../../src/config/init.php";
exigirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('public/reservas/reserva.php');
}
exigirCsrf();

[$dados, $erros] = validarReserva($_POST);

if ($erros) {
    foreach ($erros as $erro) {
        setFlash('danger', $erro);
    }
    // devolve o que foi digitado para o modal reabrir preenchido
    $_SESSION['form_reserva'] = $_POST;
    voltar();
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO reservas (usuario_id, reservista, telefone, data_reserva, horario, quantidade_pessoas, observacao)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $_SESSION['usuario_id'],
        $dados['reservista'],
        $dados['telefone'],
        $dados['data_reserva'],
        $dados['horario'],
        $dados['quantidade_pessoas'],
        $dados['observacao'] ?: null,
    ]);

    $id = (int) $pdo->lastInsertId();
    setFlash('success', 'Reserva ' . codigoReserva($id) . ' criada para ' . $dados['reservista'] . '.');

    // abre o painel no dia da reserva criada
    redirecionar('public/reservas/reserva.php?data=' . $dados['data_reserva']);
} catch (PDOException $e) {
    // o erro técnico vai para o log; o usuário vê uma mensagem simples
    error_log('Erro ao criar reserva: ' . $e->getMessage());
    setFlash('danger', 'Não foi possível criar a reserva. Tente novamente.');
    $_SESSION['form_reserva'] = $_POST;
    voltar();
}
