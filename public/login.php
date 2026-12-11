<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../src/config/init.php";
// cabeçalho da página
include("../views/layout/header.php")
?>

<!-- div que ocupa todo o espaço da tela -->
<main class="divLoginBg">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row h-100 d-flex justify-content-center g-4 w-100">
            <div class="col-12 col-md-5 cardLogo ">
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
            <div class="col-12 col-md-5">
                <div class="card h-100">
                    <div class="card-body">
                        <form method="POST" action="#">

                            <h4>Acesse Sua Conta</h4>

                            <p>Entre para gerenciar reservas, comandas e check-in.</p>

                            <div class="mb-3">
                                <label for="email" class="form-label" >Email:</label>
                                <input type="email" class="form-control" id="email" aria-describedby="emailHelp" name="email" required >
                            </div>
                            <div class="mb-3">
                                <label for="senha" class="form-label">Senha:</label>
                                <input type="password" class="form-control" id="senha" name="senha" >
                            </div>
                            <div class="mb-3 d-flex justify-content-between align-items-center">

                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" id="exampleCheck1">
                                    <label class="form-check-label" for="exampleCheck1">Manter conectado</label>
                                </div>

                                <a href="#" class="text-decoration-none">Esqueci a senha</a>


                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="colorBTN btn  w-100 "><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
                                </div>
                                <div class="col-md-6">
                                    <a href="#" class="btn btn-danger w-100">Criar Conta</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// rodapé dá página
include("../views/layout/footer.php")
?>