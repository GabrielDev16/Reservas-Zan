<?php
// inicialização do sistema (BASE_URL e, se possível, session_start)
require_once __DIR__ . "/../config/init.php";
// conexão PDO com o banco
require_once __DIR__ . "/../config/database.php";

// garante que a sessão esteja iniciada (caso o init.php não tenha iniciado)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// só aceita envio por POST; acesso direto pela URL volta ao formulário
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . BASE_URL . "public/cadastro.php");
    exit;
}

// coleta e limpa os dados
$nome  = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

// validação no servidor
$errors = [];

if ($nome === '' || $email === '') {
    $errors[] = "Preencha nome e e-mail.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "E-mail inválido.";
}
if (strlen($senha) < 8) {
    $errors[] = "A senha deve ter 8 ou mais caracteres.";
}

// verifica se o e-mail já existe
if (empty($errors)) {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmt->execute([":email" => $email]);

    if ($stmt->fetch()) {
        $errors[] = "Esse e-mail já está cadastrado.";
    }
}

// se houver erro, guarda na sessão e volta ao formulário
if (!empty($errors)) {
    $_SESSION['erros_cadastro'] = $errors;
    // guarda nome e e-mail para não o usuário precisar digitar de novo (nunca a senha)
    $_SESSION['dados_cadastro'] = ['nome' => $nome, 'email' => $email];

    header("Location: " . BASE_URL . "public/cadastro.php");
    exit;
}

// protege a senha antes de salvar
$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO usuarios (nome, email, senha, criado_em)
            VALUES (:nome, :email, :senha, NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":nome"  => $nome,
        ":email" => $email,
        ":senha" => $senha_hash,
    ]);

    // sucesso: manda para o login, com o e-mail já preenchido e uma mensagem
    $_SESSION['email_login']     = $email;
    $_SESSION['sucesso_cadastro'] = "Conta criada! Faça login para continuar.";

    header("Location: " . BASE_URL . "public/login.php");
    exit;

} catch (PDOException $e) {
    // registra o erro técnico no log, sem mostrar detalhes ao usuário
    error_log($e->getMessage());

    $_SESSION['erros_cadastro'] = ["Não foi possível criar a conta. Tente novamente."];
    header("Location: " . BASE_URL . "public/cadastro.php");
    exit;
}