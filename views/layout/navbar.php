<?php
require_once __DIR__ . "/../../src/config/init.php";
?>

<nav class="navbar navbar-expand-lg navbar-custom">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= BASE_URL ?>public/reservas/reserva.php">
      <img src="<?= BASE_URL ?>public/assets/img/logonamesa.jpeg" alt="Logo" width="30" height="24" class="d-inline-block align-text-top">
      NaMesa
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
            aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="menuPrincipal">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-gear-fill"></i> Configurações
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li>
              <a class="dropdown-item" href="<?= BASE_URL ?>public/configuracoes.php">
                <i class="bi bi-shop"></i> Dados da loja
              </a>
            </li>
            <li>
              <a class="dropdown-item" href="<?= BASE_URL ?>public/impressora.php">
                <i class="bi bi-printer"></i> Impressora
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item" href="<?= BASE_URL ?>public/impressora.php#preview">
                <i class="bi bi-eye"></i> Preview da comanda
              </a>
            </li>
            <li>
              <a class="dropdown-item" href="<?= BASE_URL ?>public/impressora.php#teste">
                <i class="bi bi-receipt"></i> Imprimir comanda teste
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>