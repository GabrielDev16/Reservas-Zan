<?php
// arquivo de importação da inicialização do sistema
require_once __DIR__ . "/../src/config/init.php";
require_once __DIR__ . "/../src/config/flash.php";
// cabeçalho da página

include("../views/layout/header.php");
include("../views/layout/navbar.php");

?>
<main class="bgColor">
    <div class="container  min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row h-100 d-flex justify-content-center g-4 w-100">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">

                        <h2><i class="bi bi-person-check-fill"></i> Check-In</h2>

                        <p>Confirme a chegada do cliente pelo código da reserva ou selecione na lista as chegadas de hoje.</p>

                        <form>
                            <div class="mb-3">
                                <label for="codigo" class="form-label">Código da reserva:</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" placeholder="Digite o código da reserva">
                            </div>
                            <button type="button" class="btn button-reserva w-100"><i class="bi bi-check-circle"></i> Confirmar Check-in</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="overflow-y: auto">
                            <div class="d-flex flex-nowrap overflow-x-auto gap-3 pb-2">
                                <div class="card flex-shrink-0" style="width: calc((100% - 2rem) / 3); min-width: 240px;">
                                    <div class="card-body">
                                        <h5 class="card-title">Card 1</h5>
                                        <p class="card-text">Conteúdo do card 1.</p>
                                    </div>
                                </div>

                                <div class="card flex-shrink-0" style="width: calc((100% - 2rem) / 3); min-width: 240px;">
                                    <div class="card-body">
                                        <h5 class="card-title">Card 2</h5>
                                        <p class="card-text">Conteúdo do card 2.</p>
                                    </div>
                                </div>

                                <div class="card flex-shrink-0" style="width: calc((100% - 2rem) / 3); min-width: 240px;">
                                    <div class="card-body">
                                        <h5 class="card-title">Card 3</h5>
                                        <p class="card-text">Conteúdo do card 3.</p>
                                    </div>
                                </div>

                                <div class="card flex-shrink-0" style="width: calc((100% - 2rem) / 3); min-width: 240px;">
                                    <div class="card-body">
                                        <h5 class="card-title">Card 4</h5>
                                        <p class="card-text">Rola na horizontal.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>