<?php
// rodapé de todas as páginas: mostra as mensagens (toasts) e carrega os scripts
$icones = ['success' => 'check-circle-fill', 'danger' => 'x-circle-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'];
?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts">
    <?php foreach (getFlashes() as $f):
        $tipo = isset($icones[$f['tipo']]) ? $f['tipo'] : 'info'; ?>
        <div class="toast align-items-center text-bg-<?= $tipo ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-<?= $icones[$tipo] ?> me-1"></i> <?= e($f['mensagem']) ?>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
<script src="<?= url('public/assets/js/app.js') ?>?v=2"></script>
</body>

</html>
