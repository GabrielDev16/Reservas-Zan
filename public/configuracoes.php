<?php
require_once __DIR__ . "/../src/config/init.php";
require_once __DIR__ . "/../src/config/database.php";
require_once __DIR__ . "/../src/config/flash.php";

// Pasta física da logo e caminho salvo no banco (relativo a public/)
$pastaLogo = __DIR__ . "/assets/uploads";
$caminhoBanco = "assets/uploads/";
$tiposPermitidos = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
$tamanhoMaximo = 2 * 1024 * 1024; // 2 MB

$erro = null;

// Busca a configuração atual
$stmt = $pdo->query("SELECT nome_empresa, telefone, logo_caminho FROM configuracoes WHERE id = 1");
$form = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['nome_empresa' => '', 'telefone' => '', 'logo_caminho' => null];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST['nome_empresa'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    // Mantém o que foi digitado se houver erro
    $form['nome_empresa'] = $nome;
    $form['telefone'] = $telefone;

    if ($nome === '' || $telefone === '') {
        $erro = "Preencha o nome e o telefone.";
    }

    $novoCaminhoLogo = $form['logo_caminho'];

    // A logo é opcional: só processa se um arquivo foi escolhido
    if (!$erro && isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $arquivo = $_FILES['logo'];

        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            $erro = "Não foi possível enviar a logo.";
        } elseif ($arquivo['size'] > $tamanhoMaximo) {
            $erro = "A logo deve ter no máximo 2 MB.";
        } else {
            // Confere o conteúdo real do arquivo, não só a extensão
            $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);

            if (!isset($tiposPermitidos[$tipo])) {
                $erro = "A logo deve ser PNG ou JPG.";
            } else {
                if (!is_dir($pastaLogo)) {
                    mkdir($pastaLogo, 0755, true);
                }

                $nomeArquivo = "logo_empresa." . $tiposPermitidos[$tipo];
                $destino = $pastaLogo . "/" . $nomeArquivo;

                if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                    // Se a logo antiga tinha outra extensão, apaga o arquivo antigo
                    $antiga = $form['logo_caminho'];
                    if ($antiga && $antiga !== $caminhoBanco . $nomeArquivo && is_file(__DIR__ . "/" . $antiga)) {
                        unlink(__DIR__ . "/" . $antiga);
                    }
                    $novoCaminhoLogo = $caminhoBanco . $nomeArquivo;
                } else {
                    $erro = "Não foi possível salvar a logo.";
                }
            }
        }
    }

    if (!$erro) {
        $stmt = $pdo->prepare("UPDATE configuracoes SET nome_empresa = ?, telefone = ?, logo_caminho = ? WHERE id = 1");
        $stmt->execute([$nome, $telefone, $novoCaminhoLogo]);

        // Redireciona após salvar, para o F5 não reenviar o formulário
        header("Location: configuracoes.php?salvo=1");
        exit;
    }
}

include("../views/layout/header.php");
include("../views/layout/navbar.php");
?>
<main class="bgColor">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row w-100 justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">

                        <h2><i class="bi bi-gear-fill"></i> Configurações da empresa</h2>
                        <p>Esses dados aparecem na comanda impressa.</p>

                        <?php if (isset($_GET['salvo'])): ?>
                            <div class="alert alert-success">Configurações salvas.</div>
                        <?php endif; ?>
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="nome_empresa" class="form-label">Nome da empresa:</label>
                                <input type="text" class="form-control" id="nome_empresa" name="nome_empresa"
                                       maxlength="100" required
                                       value="<?= htmlspecialchars($form['nome_empresa']) ?>">
                            </div>

                            <div class="mb-3">
                                <label for="telefone" class="form-label">Telefone de contato:</label>
                                <input type="text" class="form-control" id="telefone" name="telefone"
                                       maxlength="20" required
                                       value="<?= htmlspecialchars($form['telefone']) ?>">
                            </div>

                            <div class="mb-3">
                                <label for="logo" class="form-label">Logo (PNG ou JPG, até 2 MB):</label>
                                <?php if (!empty($form['logo_caminho'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= htmlspecialchars($form['logo_caminho']) ?>?v=<?= time() ?>"
                                             alt="Logo atual" style="max-height: 100px;" class="border rounded p-1">
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="logo" name="logo" accept="image/png, image/jpeg">
                            </div>

                            <button type="submit" class="btn button-reserva w-100"><i class="bi bi-save"></i> Salvar</button>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</main>