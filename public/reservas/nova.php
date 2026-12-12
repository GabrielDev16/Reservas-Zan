<?php 
// 1. inicialização: init.php e database.php
require_once __DIR__ . "/../../src/config/init.php";
require_once __DIR__ . "/../../src/config/database.php";
require_once __DIR__ . "/../../src/config/flash.php";


// 2. só processa se for POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location:" . BASE_URL . "public/reservas/reserva.php");
    exit;
}

// 3. pega os campos do $_POST e valida (obrigatórios)
//    se faltar algo: guarda a mensagem de erro e redireciona
$reservista = trim($_POST['reservista'] ?? '');
$telefone = trim($_POST['telefone'] ?? '');
$data = $_POST['data_reserva'] ?? '';
$horario = $_POST['horario'] ?? '';
$quantidade_pessoas = $_POST['quantidade_pessoas'] ?? '';

$erros = [];
if (empty($reservista)) {
    $erros[] = "O campo Cliente é obrigatório";
};

if (empty($telefone)) {
    $erros[] = "Campo WhatsApp é obrigatório";
};

if (empty($data)) {
    $erros[] = "Campo Data é obrigatório";
};

if (empty($horario)) {
    $erros[] = "Campo Horário é obrigatório";
};

if (empty($quantidade_pessoas)) {
    $erros[] = "Campo Quantidade de Pessoas é obrigatório";
};

if (!empty($erros)) {
    setFlash('danger', implode('<br>', $erros));
    header("Location:" . BASE_URL . "public/reservas/reserva.php");
    exit;
}


// 4. prepara o INSERT com placeholders e executa
//    dentro de try/catch (PDOException)
try {
    // variavel de consulta
    $sql = "INSERT INTO reservas (usuario_id ,reservista, telefone, data_reserva, horario, quantidade_pessoas)
            VALUES (:usuario_id, :reservista, :telefone, :data_reserva, :horario, :quantidade_pessoas)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":usuario_id" => $_SESSION['usuario_id'],
        ":reservista" => $reservista,
        ":telefone" => $telefone,
        ":data_reserva" => $data,
        ":horario" => $horario,
        ":quantidade_pessoas" => $quantidade_pessoas
    ]);

    // mensagem de sucesso
    setFlash('success', 'Reserva criada com sucesso!');

    // redireciona para a página de listagem
    header("Location:" . BASE_URL . "public/reservas/reserva.php");
    exit;
} catch (PDOException $e) {
    setFlash('danger', 'Não foi possível criar a reserva. Tente novamente. ' . $e->getMessage());

    header("Location:" . BASE_URL . "public/reservas/reserva.php");
    exit;
};
