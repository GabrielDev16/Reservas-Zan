<?php
// cabeçalho de todas as páginas.
// Antes do include, a página pode definir:
//   $titulo  -> texto da aba do navegador
//   $menu    -> item ativo do menu ('reservas', 'checkin', 'impressora', 'config')
//   $semMenu -> true nas telas de login/cadastro (sem a barra de navegação)
$titulo = isset($titulo) ? $titulo . ' · NaMesa' : 'NaMesa';
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0D0B09">
    <title><?= e($titulo) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="icon" href="<?= url('public/assets/img/logonamesa.jpeg') ?>" type="image/jpeg">
    <link rel="stylesheet" href="<?= url('public/assets/css/style.css') ?>?v=3">
</head>

<body class="<?= empty($semMenu) ? 'app' : 'auth' ?>">
<?php if (empty($semMenu)) include __DIR__ . '/navbar.php'; ?>
