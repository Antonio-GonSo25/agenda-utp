<h1>Agenda UTP - Universidad Tecnológica de Panamá</h1>

<?php if ($usuario): ?>
    <p class="saludo">¡Hola, <?= e(explode(' ', $usuario['nombre'])[0]) ?>! 👋</p>
<?php endif; ?>

<section class="tarjeta">
    <div class="bienvenida">
        <img src="<?= logo_url() ?>" alt="" width="96" height="96">
        <div>
            <h2>Talleres, clases y eventos en un solo lugar</h2>
            <p>Descubre las actividades extracurriculares de la universidad e inscríbete en línea,
               con cupos actualizados al momento.</p>
            <div class="acciones">
                <a href="<?= url('eventos.php') ?>" class="boton">Ver eventos</a>
                <?php if (!$usuario): ?>
                    <a href="<?= url('registro.php') ?>" class="boton boton--secundario">Crear nueva cuenta</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="seccion">
    <div class="seccion__encabezado">
        <h2>Próximos eventos</h2>
        <a href="<?= url('eventos.php') ?>">Ver todos →</a>
    </div>

    <?php if ($proximos): ?>
        <div class="rejilla-eventos">
            <?php foreach ($proximos as $ev): ?>
                <?php require __DIR__ . '/eventos/_tarjeta.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="tarjeta vacio"><p>Por ahora no hay eventos programados.</p></section>
    <?php endif; ?>
</section>
