<?php
require_once __DIR__ . "/../src/config/init.php";

// já está logado? vai direto para o painel
if (usuarioLogado()) {
    redirecionar('public/reservas/reserva.php');
}

$email = '';

// ---------- processamento do formulário ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        setFlash('danger', 'Preencha e-mail e senha.');
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            // mesma mensagem para e-mail inexistente ou senha errada:
            // assim ninguém descobre quais e-mails estão cadastrados
            if ($usuario && password_verify($senha, $usuario['senha'])) {
                // troca o ID da sessão para evitar roubo de sessão
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];

                setFlash('success', 'Bem-vindo, ' . explode(' ', $usuario['nome'])[0] . '!');
                redirecionar('public/reservas/reserva.php');
            }

            sleep(1); // atrasa quem tenta adivinhar senhas
            setFlash('danger', 'E-mail ou senha incorretos.');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            setFlash('danger', 'Não foi possível fazer login agora. Tente novamente.');
        }
    }
}

// se ainda não existe nenhum usuário, mostra o link para criar o primeiro
$semUsuarios = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn() === 0;
$email = $email ?: ($_SESSION['email_login'] ?? '');
unset($_SESSION['email_login']);

$titulo = 'Entrar';
$semMenu = true;
include __DIR__ . "/../views/layout/header.php";
?>

<main class="auth-wrap">
    <div class="auth-card">
        <!-- lado da marca (no celular vira só um cabeçalho compacto) -->
        <section class="auth-marca">
            <img src="<?= url('public/assets/img/logonamesa.jpeg') ?>" alt="Logo NaMesa" class="auth-logo">
            <div>
                <h1 class="h4 mb-1">Gestão de reservas</h1>
                <p class="mb-0 d-none d-md-block">
                    Organize as reservas do dia, faça o check-in na recepção
                    e imprima a comanda na hora.
                </p>
            </div>
        </section>

        <!-- formulário -->
        <section class="auth-form">
            <h2 class="h4 mb-1">Acesse sua conta</h2>
            <p class="text-body-secondary mb-4">Entre para gerenciar reservas, check-in e comandas.</p>

            <form method="POST" action="" novalidate class="needs-validation">
                <?= csrfCampo() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-control form-control-lg" id="email" name="email" required
                        autocomplete="username" autofocus value="<?= e($email) ?>">
                    <div class="invalid-feedback">Informe um e-mail válido.</div>
                </div>

                <div class="mb-4">
                    <label for="senha" class="form-label">Senha</label>
                    <div class="input-group">
                        <input type="password" class="form-control form-control-lg" id="senha" name="senha" required
                            autocomplete="current-password">
                        <button class="btn btn-outline-secondary" type="button" data-mostrar-senha="#senha" aria-label="Mostrar senha">
                            <i class="bi bi-eye"></i>
                        </button>
                        <div class="invalid-feedback">Informe a senha.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Entrar
                </button>
            </form>

            <?php if ($semUsuarios): ?>
                <div class="alert alert-info mt-4 mb-0 small">
                    Nenhum usuário cadastrado ainda.
                    <a href="<?= url('public/cadastro.php') ?>" class="alert-link">Criar o primeiro acesso</a>.
                </div>
            <?php else: ?>
                <p class="text-body-secondary small mt-4 mb-0 text-center">
                    Esqueceu a senha ou precisa de acesso? Fale com o gerente.
                </p>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
