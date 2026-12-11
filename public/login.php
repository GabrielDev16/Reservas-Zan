<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../src/config/init.php";
// cabeçalho da página
include("../views/layout/header.php");

// guarda o e-mail vindo do cadastro (se existir) e limpa da sessão para não repetir
$emailPreenchido = $_SESSION['email_login'] ?? '';
unset($_SESSION['email_login']);

// guarda a mensagem de sucesso e limpa da sessão para o toast aparecer só uma vez
$mensagemSucesso = $_SESSION['sucesso_cadastro'] ?? '';
unset($_SESSION['sucesso_cadastro']);
?>

<!-- div que ocupa todo o espaço da tela -->
<main class="divLoginBg">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row h-100 d-flex justify-content-center g-4 w-100">

            <!-- coluna de apresentação -->
            <div class="col-12 col-md-5 cardLogo">
                <div class="card bg-dark h-100 cardBG">
                    <div class="card-body w-100 d-flex justify-content-center flex-column text-center">
                        <img class="imgLogoLogin" src="<?php echo BASE_URL ?>public/assets/img/logonamesa.jpeg" alt="Logo do sistema">

                        <h2 class="titleCardIMG">Gestão de reservas</h2>

                        <p class="pCardIMG">
                            Organize agendamentos, imprima comandas na
                            hora, envie confirmações automáticas 30
                            minutos antes e agilize o check-in na recepção.
                        </p>
                    </div>
                </div>
            </div>

            <!-- coluna do formulário de login -->
            <div class="col-12 col-md-5">
                <div class="card h-100">
                    <div class="card-body">
                        <form method="POST" action="<?php echo BASE_URL ?>src/models/login_valida.php">

                            <h4>Acesse Sua Conta</h4>
                            <p>Entre para gerenciar reservas, comandas e check-in.</p>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <!-- o e-mail vem preenchido se o usuário acabou de se cadastrar -->
                                <input type="email" class="form-control" id="email" name="email" required
                                       value="<?= htmlspecialchars($emailPreenchido, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="senha" class="form-label">Senha:</label>
                                <input type="password" class="form-control" id="senha" name="senha" required>
                            </div>

                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" id="manterConectado">
                                    <label class="form-check-label" for="manterConectado">Manter conectado</label>
                                </div>

                                <a href="#" class="text-decoration-none">Esqueci a senha</a>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="colorBTN btn w-100">
                                        <i class="bi bi-box-arrow-in-right"></i> Entrar
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <a href="<?php echo BASE_URL ?>public/cadastro.php" class="btn btn-outline-secondary w-100">
                                        Criar Conta
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- toast de cadastro bem sucedido -->
    <?php if (!empty($mensagemSucesso)): ?>
        <div class="toast-container position-fixed top-0 end-0 p-3">
            <div id="toastSucesso" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <img src="<?php echo BASE_URL ?>public/assets/img/logonamesa.jpeg" class="rounded me-2" width="20" height="20" alt="logo do sistema">
                    <strong class="me-auto">NaMesa</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fechar"></button>
                </div>
                <div class="toast-body">
                    <?= htmlspecialchars($mensagemSucesso, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</main>

<!-- o footer carrega o bootstrap.bundle.js; este script precisa vir depois dele -->
<?php
// rodapé da página
include("../views/layout/footer.php");
?>

<script>
    // espera a página carregar e exibe o toast, se ele existir
    document.addEventListener('DOMContentLoaded', function () {
        const toastEl = document.getElementById('toastSucesso');
        if (toastEl) {
            new bootstrap.Toast(toastEl, { delay: 4000 }).show();
        }
    });
</script>