<?php
require_once __DIR__ . "/../../src/config/init.php";
require_once __DIR__ . "/../../src/config/database.php";
require_once __DIR__ . "/../../src/config/flash.php";

// 1. só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reserva.php');
    exit;
}

// 2. lê os dados
$id         = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$reservista = trim($_POST['reservista'] ?? '');
$telefone   = trim($_POST['telefone'] ?? '');
$data       = trim($_POST['data_reserva'] ?? '');
$horario    = trim($_POST['horario'] ?? '');
$quantidade = filter_input(INPUT_POST, 'quantidade_pessoas', FILTER_VALIDATE_INT);

// 3. valida
$erros = [];

if (!$id) {
    $erros[] = 'Reserva inválida.';
}
if ($reservista === '') {
    $erros[] = 'O nome é obrigatório.';
}
if ($telefone === '') {
    $erros[] = 'O telefone é obrigatório.';
}

$dataObj = DateTime::createFromFormat('Y-m-d', $data);
if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
    $erros[] = 'Data inválida.';
}

$horarioObj = DateTime::createFromFormat('H:i', $horario);
if (!$horarioObj || $horarioObj->format('H:i') !== $horario) {
    $erros[] = 'Horário inválido.';
}

if (!$quantidade || $quantidade < 1) {
    $erros[] = 'A quantidade de pessoas deve ser maior que zero.';
}

if (!empty($erros)) {
    setFlash('danger', implode(' ', $erros));
    header('Location: reserva.php');
    exit;
}

// 4. atualiza no banco
try {
    $sql = "UPDATE reservas
               SET reservista        = :reservista,
                   telefone          = :telefone,
                   data_reserva      = :data_reserva,
                   horario           = :horario,
                   quantidade_pessoas = :quantidade
             WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'           => $id,
        ':reservista'   => $reservista,
        ':telefone'     => $telefone,
        ':data_reserva' => $data,
        ':horario'      => $horario,
        ':quantidade'   => $quantidade,
    ]);

    // 5. sucesso
    setFlash('success', 'Reserva atualizada com sucesso!');
} catch (PDOException $e) {
    error_log("Erro ao atualizar reserva: " . $e->getMessage());
    setFlash('danger', 'Não foi possível atualizar a reserva.');
}

header('Location: reserva.php');
exit;