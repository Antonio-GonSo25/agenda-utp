<h1>Administración</h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="cifras">
    <div class="cifra"><span class="cifra__numero"><?= (int) $cifras['proximos'] ?></span><span>Eventos publicados próximos</span></div>
    <div class="cifra"><span class="cifra__numero"><?= (int) $cifras['borradores'] ?></span><span>Borradores</span></div>
    <div class="cifra"><span class="cifra__numero"><?= (int) $cifras['inscripciones'] ?></span><span>Inscripciones activas</span></div>
    <div class="cifra"><span class="cifra__numero"><?= (int) $cifras['usuarios'] ?></span><span>Usuarios registrados</span></div>
</div>

<section class="tarjeta">
    <div class="seccion__encabezado">
        <h2 class="tarjeta__titulo">Próximos eventos</h2>
        <a href="<?= url('admin/evento-form.php') ?>" class="boton boton--pequeno">+ Nuevo evento</a>
    </div>

    <?php if ($proximos): ?>
        <table class="tabla">
            <thead><tr><th>Evento</th><th>Fecha</th><th>Inscritos</th><th><span class="solo-lector">Acción</span></th></tr></thead>
            <tbody>
                <?php foreach ($proximos as $ev): ?>
                    <tr>
                        <td data-titulo="Evento"><?= e($ev['titulo']) ?><span class="tabla__nota"><?= e($ev['categoria_nombre']) ?></span></td>
                        <td data-titulo="Fecha"><?= e(fecha_corta($ev['fecha_inicio'])) ?> · <?= e(hora($ev['fecha_inicio'])) ?></td>
                        <td data-titulo="Inscritos"><?= (int) $ev['inscritos'] ?> / <?= (int) $ev['cupo'] ?></td>
                        <td data-titulo="Acción"><a href="<?= url('admin/inscritos.php?id=' . $ev['id']) ?>">Ver inscritos</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="vacio">No hay eventos publicados próximos.</p>
    <?php endif; ?>
</section>
