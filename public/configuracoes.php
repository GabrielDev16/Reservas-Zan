<?php
// dados da loja que aparecem na comanda (nome, telefone e logo)
require_once __DIR__ . "/../src/config/init.php";
exigirLogin();

// pasta física da logo e caminho salvo no banco (relativo a public/)
$pastaLogo = __DIR__ . "/assets/uploads";
$caminhoBanco = "assets/uploads/";
$tiposPermitidos = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
$tamanhoMaximo = 2 * 1024 * 1024; // 2 MB

$form = $pdo->query("SELECT nome_empresa, telefone, logo_caminho FROM configuracoes WHERE id = 1")->fetch()
    ?: ['nome_empresa' => '', 'telefone' => '', 'logo_caminho' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();

    $form['nome_empresa'] = trim($_POST['nome_empresa'] ?? '');
    $form['telefone'] = trim($_POST['telefone'] ?? '');
    $erro = null;

    if ($form['nome_empresa'] === '' || $form['telefone'] === '') {
        $erro = 'Preencha o nome e o telefone.';
    }

    $novoCaminhoLogo = $form['logo_caminho'];

    // a logo é opcional: só processa se um arquivo foi escolhido
    if (!$erro && isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $arquivo = $_FILES['logo'];

        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            $erro = 'Não foi possível enviar a logo.';
        } elseif ($arquivo['size'] > $tamanhoMaximo) {
            $erro = 'A logo deve ter no máximo 2 MB.';
        } else {
            // confere o conteúdo real do arquivo, não só a extensão
            $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);

            if (!isset($tiposPermitidos[$tipo])) {
                $erro = 'A logo deve ser PNG ou JPG.';
            } else {
                if (!is_dir($pastaLogo)) {
                    mkdir($pastaLogo, 0755, true);
                }
                $nomeArquivo = 'logo_empresa.' . $tiposPermitidos[$tipo];

                if (move_uploaded_file($arquivo['tmp_name'], $pastaLogo . '/' . $nomeArquivo)) {
                    // se a logo antiga tinha outra extensão, apaga o arquivo antigo
                    $antiga = $form['logo_caminho'];
                    if ($antiga && $antiga !== $caminhoBanco . $nomeArquivo && is_file(__DIR__ . '/' . $antiga)) {
                        unlink(__DIR__ . '/' . $antiga);
                    }
                    $novoCaminhoLogo = $caminhoBanco . $nomeArquivo;
                } else {
                    $erro = 'Não foi possível salvar a logo.';
                }
            }
        }
    }

    if ($erro) {
        setFlash('danger', $erro);
    } else {
        // cria a linha se ainda não existir (antes, o UPDATE não fazia nada)
        $pdo->prepare(
            "INSERT INTO configuracoes (id, nome_empresa, telefone, logo_caminho) VALUES (1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE nome_empresa = VALUES(nome_empresa), telefone = VALUES(telefone),
                                     logo_caminho = VALUES(logo_caminho)"
        )->execute([$form['nome_empresa'], $form['telefone'], $novoCaminhoLogo]);

        setFlash('success', 'Dados da loja salvos.');
        redirecionar('public/configuracoes.php'); // evita reenviar o formulário no F5
    }
}

$titulo = 'Dados da loja';
$menu = 'config';
include __DIR__ . "/../views/layout/header.php";
?>

<main class="container-xl py-4">
    <div class="card painel mx-auto" style="max-width: 620px">
        <div class="card-body p-4">
            <h1 class="h4"><i class="bi bi-shop"></i> Dados da loja</h1>
            <p class="text-body-secondary">Esses dados aparecem no topo da comanda impressa.</p>

            <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                <?= csrfCampo() ?>

                <div class="mb-3">
                    <label for="nome_empresa" class="form-label">Nome da loja</label>
                    <input type="text" class="form-control" id="nome_empresa" name="nome_empresa"
                        maxlength="100" required value="<?= e($form['nome_empresa']) ?>">
                    <div class="invalid-feedback">Informe o nome da loja.</div>
                </div>

                <div class="mb-3">
                    <label for="telefone" class="form-label">Telefone de contato</label>
                    <input type="tel" class="form-control" id="telefone" name="telefone" inputmode="numeric"
                        maxlength="20" required data-mascara-telefone value="<?= e($form['telefone']) ?>">
                    <div class="invalid-feedback">Informe o telefone.</div>
                </div>

                <div class="mb-4">
                    <label for="logo" class="form-label">Logo <span class="text-body-secondary">(PNG ou JPG, até 2 MB)</span></label>
                    <div class="d-flex align-items-center gap-3">
                        <?php if (!empty($form['logo_caminho'])): ?>
                            <img src="<?= e(url('public/' . $form['logo_caminho'])) ?>?v=<?= @filemtime(__DIR__ . '/' . $form['logo_caminho']) ?>"
                                alt="Logo atual" class="logo-atual" id="previewLogo">
                        <?php else: ?>
                            <img src="" alt="" class="logo-atual d-none" id="previewLogo">
                        <?php endif; ?>
                        <input type="file" class="form-control" id="logo" name="logo" accept="image/png, image/jpeg" data-preview="#previewLogo">
                    </div>
                    <div class="form-text">Dica: logos em preto e branco ficam mais nítidas na térmica.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save"></i> Salvar</button>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . "/../views/layout/footer.php"; ?>
