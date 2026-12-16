<?php
// cancela ou reativa uma reserva (a reserva não é apagada: fica no histórico)
require_once __DIR__ . "/../../src/config/init.php";
exigirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('public/reservas/reserva.php');
}
exigirCsrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$acao = $_POST['acao'] ?? '';

$reserva = $pdo->prepare(
    "SELECT r.id, r.status, c.id AS checkin_id
       FROM reservas r LEFT JOIN checkin c ON c.reserva_id = r.id
      WHERE r.id = ?"
);
$reserva->execute([$id]);
$reserva = $reserva->fetch();

if (!$reserva) {
    setFlash('danger', 'Reserva não encontrada.');
} elseif ($acao === 'cancelar') {
    if ($reserva['checkin_id']) {
        setFlash('warning', 'Essa reserva já tem check-in. Desfaça o check-in antes de cancelar.');
    } else {
        $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ?")->execute([$id]);
        setFlash('success', 'Reserva ' . codigoReserva($id) . ' cancelada.');
    }
} elseif ($acao === 'reativar') {
    $pdo->prepare("UPDATE reservas SET status = 'ativa' WHERE id = ?")->execute([$id]);
    setFlash('success', 'Reserva ' . codigoReserva($id) . ' reativada.');
}

voltar();
