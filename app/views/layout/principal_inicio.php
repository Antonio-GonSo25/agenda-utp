<?php $yo = Auth::usuario(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? '') ?> · <?= e(config('app')['name']) ?></title>
    <link rel="icon" href="<?= logo_url() ?>">
    <link rel="stylesheet" href="<?= url('css/estilos.css') ?>">
    <script src="<?= url('js/app.js') ?>" defer></script>
</head>
<body>
<header class="barra" id="barra">
    <div class="barra__interior">
        <a href="<?= url('index.php') ?>" class="marca">
            <img src="<?= logo_url() ?>" alt="" width="38" height="38">
            <span>Agenda UTP</span>
        </a>

        <button type="button" class="barra__boton-menu" aria-controls="barra-menu" aria-expanded="false">
            <span aria-hidden="true">☰</span><span class="solo-lector">Abrir menú</span>
        </button>

        <div class="barra__menu" id="barra-menu">
            <nav class="menu" aria-label="Menú principal">
                <a href="<?= url('index.php') ?>" class="<?= activo('index.php') ?>">Página principal</a>
                <a href="<?= url('eventos.php') ?>" class="<?= activo('eventos.php') ?: activo('evento.php') ?>">Eventos</a>
                <?php if ($yo && $yo['rol'] === 'usuario'): ?>
                    <a href="<?= url('mis-inscripciones.php') ?>" class="<?= activo('mis-inscripciones.php') ?>">Mis inscripciones</a>
                <?php endif; ?>
                <?php if ($yo && $yo['rol'] === 'admin'): ?>
                    <a href="<?= url('admin/index.php') ?>" class="<?= activo('admin/') ?>">Administración</a>
                <?php endif; ?>
            </nav>

            <div class="usuario">
                <?php if ($yo): ?>
                    <a href="<?= url('perfil.php') ?>" class="usuario__enlace <?= activo('perfil.php') ?>" title="Mi perfil">
                        <span class="avatar"><?= e(iniciales($yo['nombre'])) ?></span>
                        <span class="usuario__nombre"><?= e($yo['nombre']) ?></span>
                    </a>
                    <form method="post" action="<?= url('logout.php') ?>">
                        <?= campo_csrf() ?>
                        <button type="submit" class="boton boton--contorno-claro">Salir</button>
                    </form>
                <?php else: ?>
                    <a href="<?= url('login.php') ?>" class="boton boton--contorno-claro">Acceder</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main class="pagina <?= activo('admin/') ? 'pagina--ancha' : '' ?>">
    <?php foreach (obtener_flash() as $f): ?>
        <div class="alerta alerta--<?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
    <?php endforeach; ?>
