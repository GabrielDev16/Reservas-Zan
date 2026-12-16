<?php
// preview da comanda em 80mm. Espera a variável $comanda (montarComanda()).
?>
<div class="comanda" id="comanda">
    <?php if (!empty($comanda['logo'])): ?>
        <img src="<?= e(url('public/' . $comanda['logo'])) ?>" alt="Logo">
    <?php endif; ?>

    <div class="grande"><?= e($comanda['empresa']) ?></div>
    <div class="centro">Comanda de reserva</div>
    <?php if ($comanda['telefone'] !== ''): ?>
        <div class="centro">Tel: <?= e($comanda['telefone']) ?></div>
    <?php endif; ?>
    <hr>

    <div class="centro">RESERVADO PARA</div>
    <div class="grande"><?= e($comanda['cliente']) ?></div>
    <hr>

    <div class="linha"><span>RESERVA</span><span><?= e($comanda['codigo']) ?></span></div>
    <div class="linha"><span>DATA</span><span><?= e($comanda['data']) ?></span></div>
    <div class="linha"><span>HORÁRIO</span><span><?= e($comanda['horario']) ?></span></div>
    <div class="linha"><span>PESSOAS</span><span><?= e($comanda['pessoas']) ?></span></div>
    <div class="linha"><span>TELEFONE</span><span><?= e($comanda['telefone_cliente']) ?></span></div>
    <?php if ($comanda['observacao'] !== ''): ?>
        <div class="obs">OBS: <?= e($comanda['observacao']) ?></div>
    <?php endif; ?>
    <hr>

    <div class="centro">Seja bem-vindo ao <?= e($comanda['empresa']) ?>!</div>
    <div class="centro">Impresso em <?= e($comanda['impresso']) ?></div>
</div>
