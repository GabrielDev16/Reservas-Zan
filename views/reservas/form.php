<?php
// campos do formulário de reserva (usado no modal de criar e no de editar)
// $p = prefixo dos ids, para não repetir id na mesma página ('nova' ou 'edit')
?>
<div class="mb-3">
    <label for="<?= $p ?>-cliente" class="form-label">Nome do cliente</label>
    <input type="text" class="form-control" id="<?= $p ?>-cliente" name="reservista" maxlength="100" required autocomplete="off">
    <div class="invalid-feedback">Informe o nome do cliente.</div>
</div>

<div class="mb-3">
    <label for="<?= $p ?>-telefone" class="form-label">WhatsApp</label>
    <input type="tel" class="form-control" id="<?= $p ?>-telefone" name="telefone" required inputmode="numeric"
        placeholder="(11) 98412-3310" data-mascara-telefone pattern="\(\d{2}\) \d{4,5}-\d{4}" autocomplete="off">
    <div class="invalid-feedback">Informe o WhatsApp com DDD.</div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6">
        <label for="<?= $p ?>-data" class="form-label">Data</label>
        <input type="date" class="form-control" id="<?= $p ?>-data" name="data_reserva" required>
        <div class="invalid-feedback">Escolha a data.</div>
    </div>
    <div class="col-6">
        <label for="<?= $p ?>-horario" class="form-label">Horário</label>
        <input type="time" class="form-control" id="<?= $p ?>-horario" name="horario" required>
        <div class="invalid-feedback">Escolha o horário.</div>
    </div>
</div>

<div class="mb-3">
    <label for="<?= $p ?>-pessoas" class="form-label">Pessoas</label>
    <div class="input-group contador">
        <button class="btn btn-outline-secondary" type="button" data-contador="-1" aria-label="Menos uma pessoa"><i class="bi bi-dash-lg"></i></button>
        <input type="number" class="form-control text-center" id="<?= $p ?>-pessoas" name="quantidade_pessoas" min="1" max="200" value="2" required inputmode="numeric">
        <button class="btn btn-outline-secondary" type="button" data-contador="1" aria-label="Mais uma pessoa"><i class="bi bi-plus-lg"></i></button>
    </div>
</div>

<div class="mb-1">
    <label for="<?= $p ?>-obs" class="form-label">Observação <span class="text-body-secondary">(opcional)</span></label>
    <input type="text" class="form-control" id="<?= $p ?>-obs" name="observacao" maxlength="255"
        placeholder="Ex.: aniversário, cadeirinha de bebê, mesa no salão">
</div>
