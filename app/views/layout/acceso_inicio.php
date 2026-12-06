<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? '') ?> · <?= e(config('app')['name']) ?></title>
    <link rel="icon" href="<?= logo_url() ?>">
    <link rel="stylesheet" href="<?= url('css/estilos.css') ?>">
</head>
<body class="acceso">
<main class="acceso__tarjeta">
    <a href="<?= url('index.php') ?>" class="acceso__logo">
        <img src="<?= logo_url() ?>" alt="" width="110" height="110">
        <span>Agenda UTP</span>
    </a>
    <p class="acceso__etiqueta">Proyecto académico · No es un sitio oficial de la UTP</p>

    <?php foreach (obtener_flash() as $f): ?>
        <div class="alerta alerta--<?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
    <?php endforeach; ?>
