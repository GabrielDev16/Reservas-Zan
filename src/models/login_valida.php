<?php
// inicialização do sistema (session_start e BASE_URL)
require_once __DIR__ . "/../config/init.php";
// conexão PDO com o banco
require_once __DIR__ . "/../config/database.php";

// só aceita envio por POST; acesso direto pela URL volta ao login
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . BASE_URL . "public/login.php");
    exit;
}

// coleta e limpa os dados do formulário
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

// validação básica no servidor
if ($email === '' || $senha === '') {
    $_SESSION['erros_login'] = ["Preencha e-mail e senha."];
    $_SESSION['email_login'] = $email; // devolve o e-mail (nunca a senha)
    header("Location: " . BASE_URL . "public/login.php");
    exit;
}

try {
    // busca o usuário pelo e-mail (prepared statement evita SQL injection)
    $stmt = $pdo->prepare("SELECT id, nome, senha FROM usuarios WHERE email = :email");
    $stmt->execute([":email" => $email]);
    $usuario = $stmt->fetch();

    // confere a senha com o hash salvo no cadastro
    // a mesma mensagem para e-mail inexistente ou senha errada:
    // assim ninguém descobre quais e-mails estão cadastrados
    if (!$usuario || !password_verify($senha, $usuario['senha'])) {
        $_SESSION['erros_login'] = ["E-mail ou senha incorretos."];
        $_SESSION['email_login'] = $email;
        header("Location: " . BASE_URL . "public/login.php");
        exit;
    }

    // login correto: troca o ID da sessão para evitar roubo de sessão
    session_regenerate_id(true);

    $_SESSION['usuario_id']   = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];

    header("Location: " . BASE_URL . "public/reservas/reserva.php");
    exit;

} catch (PDOException $e) {
    // registra o erro técnico no log, sem mostrar detalhes ao usuário
    error_log($e->getMessage());

    $_SESSION['erros_login'] = ["Não foi possível fazer login agora. Tente novamente."];
    header("Location: " . BASE_URL . "public/login.php");
    exit;
}