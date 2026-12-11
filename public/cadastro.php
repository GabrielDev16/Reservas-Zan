<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../src/config/init.php";

// lê os erros e os dados digitados vindos da validação (e limpa da sessão)
$erros = $_SESSION['erros_cadastro'] ?? [];
$dados = $_SESSION['dados_cadastro'] ?? [];
unset($_SESSION['erros_cadastro'], $_SESSION['dados_cadastro']);

// cabeçalho da página
include("../views/layout/header.php");
?>

<!-- div que ocupa todo o espaço da tela -->
<main class="divLoginBg">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row h-100 d-flex justify-content-center g-4 w-100">

            <!-- coluna de apresentação (mesma do login) -->
            <div class="col-12 col-md-5 cardLogo">
                <div class="card bg-dark h-100 cardBG">
                    <div class="card-body w-100 d-flex justify-content-center flex-column text-center">
                        <img class="imgLogoLogin" src="<?php echo BASE_URL ?>public/assets/img/logonamesa.jpeg" alt="Logo do sistema">

                        <h2 class="titleCardIMG">Gestão de reservas</h2>

                        <p class="pCardIMG">
                            Crie sua conta para acessar o painel de reservas,
                            as comandas e o check-in da recepção.
                        </p>
                    </div>
                </div>
            </div>

            <!-- coluna do formulário de cadastro -->
            <div class="col-12 col-md-5">
                <div class="card h-100">
                    <div class="card-body">

                        <!-- method POST: os dados vão no corpo da requisição, não na URL -->
                        <form method="POST" action="<?php echo BASE_URL ?>src/models/validaCadastro.php">

                            <h4>Criar Conta</h4>
                            <p>Preencha os dados abaixo para começar a usar o sistema.</p>

                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome completo:</label>
                                <!-- o valor volta preenchido se houve erro na validação -->
                                <input type="text" class="form-control" id="nome" name="nome" maxlength="100" required
                                       value="<?= htmlspecialchars($dados['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <input type="email" class="form-control" id="email" name="email" maxlength="150" required
                                       value="<?= htmlspecialchars($dados['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <!-- a senha nunca volta preenchida, por segurança -->
                            <div class="mb-3">
                                <label for="senha" class="form-label">Senha:</label>
                                <input type="password" class="form-control" id="senha" name="senha"
                                       minlength="8" required>
                                <div class="form-text">Mínimo de 8 caracteres.</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="colorBTN btn w-100">
                                        <i class="bi bi-person-plus"></i> Criar conta
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <a href="<?php echo BASE_URL ?>public/login.php" class="btn btn-outline-secondary w-100">
                                        Já tenho conta
                                    </a>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- toast de erros de validação (um por erro, empilhados) -->
    <?php if (!empty($erros)): ?>
        <div class="toast-container position-fixed top-0 end-0 p-3">
            <?php foreach ($erros as $i => $erro): ?>
                <div class="toast text-bg-danger border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true"
                     id="toastErro<?= $i ?>">
                    <div class="d-flex">
                        <div class="toast-body">
                            <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto"
                                data-bs-dismiss="toast" aria-label="Fechar"></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<!-- o footer carrega o bootstrap.bundle.js; este script precisa vir depois dele -->
<?php
// rodapé da página
include("../views/layout/footer.php");
?>

<script>
    // exibe todos os toasts de erro, se existirem
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.toast').forEach(function (toastEl) {
            new bootstrap.Toast(toastEl, { delay: 5000 }).show();
        });
    });
</script>