<?php
// barra de navegação. Marca como ativo o item de $menu.
$menu = $menu ?? '';
$ativo = fn(string $item) => $menu === $item ? ' active" aria-current="page' : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container-xl">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('public/reservas/reserva.php') ?>">
            <img src="<?= url('public/assets/img/logonamesa.jpeg') ?>" alt="" width="34" height="34" class="rounded-2 object-fit-cover">
            <span>NaMesa</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
            aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto ms-lg-4 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link<?= $ativo('reservas') ?>" href="<?= url('public/reservas/reserva.php') ?>">
                        <i class="bi bi-calendar3"></i> Reservas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $ativo('checkin') ?>" href="<?= url('public/checkin.php') ?>">
                        <i class="bi bi-person-check"></i> Check-in
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $ativo('impressora') ?>" href="<?= url('public/impressora.php') ?>">
                        <i class="bi bi-printer"></i> Impressora
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $ativo('config') ?>" href="<?= url('public/configuracoes.php') ?>">
                        <i class="bi bi-shop"></i> Dados da loja
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i> <?= e($_SESSION['usuario_nome'] ?? '') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="<?= url('public/cadastro.php') ?>">
                                <i class="bi bi-person-plus"></i> Novo usuário
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="<?= url('public/logout.php') ?>">
                                <?= csrfCampo() ?>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right"></i> Sair
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
