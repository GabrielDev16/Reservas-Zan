<?php
require_once __DIR__ . "/../src/config/init.php";

// Segurança: com o sistema na internet, qualquer pessoa poderia criar conta.
// Regra: só cria usuário quem já está logado. A única exceção é o
// PRIMEIRO usuário, quando o banco ainda não tem nenhum.
$totalUsuarios = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$primeiroAcesso = $totalUsuarios === 0;

if (!$primeiroAcesso) {
    exigirLogin();
}

$dados = ['nome' => '', 'email' => ''];

// ---------- processamento do formulário ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();

    $dados['nome'] = trim($_POST['nome'] ?? '');
    $dados['email'] = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar_senha'] ?? '';

    $erros = [];
    if ($dados['nome'] === '') {
        $erros[] = 'Informe o nome.';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido.';
    }
    if (strlen($senha) < 8) {
        $erros[] = 'A senha deve ter 8 ou mais caracteres.';
    } elseif ($senha !== $confirmar) {
        $erros[] = 'As senhas não conferem.';
    }

    if (!$erros) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$dados['email']]);
        if ($stmt->fetch()) {
            $erros[] = 'Esse e-mail já está cadastrado.';
        }
    }

    if ($erros) {
        foreach ($erros as $erro) {
            setFlash('danger', $erro);
        }
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, criado_em) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$dados['nome'], $dados['email'], password_hash($senha, PASSWORD_DEFAULT)]);

            if ($primeiroAcesso) {
                $_SESSION['email_login'] = $dados['email'];
                setFlash('success', 'Conta criada! Faça login para continuar.');
                redirecionar('public/login.php');
            }

            setFlash('success', 'Usuário ' . $dados['nome'] . ' criado.');
            redirecionar('public/reservas/reserva.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            setFlash('danger', 'Não foi possível criar a conta. Tente novamente.');
        }
    }
}

$titulo = 'Novo usuário';
$semMenu = $primeiroAcesso;
include __DIR__ . "/../views/layout/header.php";
?>

<?php if ($primeiroAcesso): ?><main class="auth-wrap"><?php else: ?><main class="container-xl py-4 py-lg-5"><?php endif; ?>
    <div class="<?= $primeiroAcesso ? 'auth-card auth-card-simples' : 'card painel mx-auto' ?>" style="max-width: 520px">
        <section class="<?= $primeiroAcesso ? 'auth-form' : 'card-body p-4' ?>">
            <h2 class="h4 mb-1"><i class="bi bi-person-plus"></i> <?= $primeiroAcesso ? 'Criar primeiro acesso' : 'Novo usuário' ?></h2>
            <p class="text-body-secondary mb-4">
                <?= $primeiroAcesso
                    ? 'Esse será o usuário do gerente. Depois, novos acessos são criados de dentro do sistema.'
                    : 'Crie um acesso para alguém da equipe (recepção, gerência).' ?>
            </p>

            <form method="POST" action="" novalidate class="needs-validation">
                <?= csrfCampo() ?>

                <div class="mb-3">
                    <label for="nome" class="form-label">Nome completo</label>
                    <input type="text" class="form-control" id="nome" name="nome" maxlength="100" required
                        autocomplete="name" value="<?= e($dados['nome']) ?>">
                    <div class="invalid-feedback">Informe o nome.</div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" required
                        autocomplete="off" value="<?= e($dados['email']) ?>">
                    <div class="invalid-feedback">Informe um e-mail válido.</div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha" minlength="8" required autocomplete="new-password">
                        <div class="form-text">Mínimo de 8 caracteres.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="confirmar_senha" class="form-label">Confirmar senha</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" minlength="8" required autocomplete="new-password">
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-check-lg"></i> Criar usuário
                    </button>
                    <a href="<?= url($primeiroAcesso ? 'public/login.php' : 'public/reservas/reserva.php') ?>" class="btn btn-outline-secondary flex-fill">
                        Voltar
                    </a>
                </div>
            </form>
        </section>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
