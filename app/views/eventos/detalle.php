<?php
$mismoDia = substr($evento['fecha_inicio'], 0, 10) === substr($evento['fecha_fin'], 0, 10);
$ocupados = $evento['cupo'] - max(0, $evento['cupos_disponibles']);
$porcentaje = $evento['cupo'] > 0 ? min(100, round($ocupados / $evento['cupo'] * 100)) : 100;
?>
<nav class="migas" aria-label="Ruta de navegación">
    <a href="<?= url('index.php') ?>">Página principal</a> ›
    <a href="<?= url('eventos.php') ?>">Eventos</a> ›
    <span aria-current="page"><?= e($evento['titulo']) ?></span>
</nav>

<?php if (!$visible): ?>
    <div class="alerta alerta--aviso">
        Vista de administrador: este evento
        <?= !$evento['activo'] ? 'está desactivado' : 'es un borrador' ?> y no es visible para el público.
    </div>
<?php endif; ?>

<div class="detalle">
    <div class="detalle__principal">
        <div class="portada portada--grande portada--cat-<?= ($evento['categoria_id'] - 1) % 5 + 1 ?>"
             <?php if ($evento['imagen']): ?>style="background-image: url('<?= e(url($evento['imagen'])) ?>')"<?php endif; ?>>
        </div>

        <p class="evento-tarjeta__categoria"><?= e($evento['categoria_nombre']) ?></p>
        <h1><?= e($evento['titulo']) ?></h1>
        <p>
            <span class="insignia insignia--azul"><?= e(Evento::TIPOS[$evento['tipo']]) ?></span>
            <span class="insignia insignia--gris"><?= e(Evento::MODALIDADES[$evento['modalidad']]) ?></span>
        </p>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo">Descripción</h2>
            <p><?= nl2br(e($evento['descripcion'])) ?></p>
        </section>
    </div>

    <aside class="detalle__lateral tarjeta">
        <h2 class="tarjeta__titulo">Información</h2>
        <dl class="datos">
            <dt>Fecha</dt>
            <dd><?= e(fecha_larga($evento['fecha_inicio'])) ?></dd>

            <dt>Horario</dt>
            <dd>
                <?php if ($mismoDia): ?>
                    <?= e(hora($evento['fecha_inicio'])) ?> – <?= e(hora($evento['fecha_fin'])) ?>
                <?php else: ?>
                    Del <?= e(fecha_corta($evento['fecha_inicio'])) ?>, <?= e(hora($evento['fecha_inicio'])) ?>
                    al <?= e(fecha_corta($evento['fecha_fin'])) ?>, <?= e(hora($evento['fecha_fin'])) ?>
                <?php endif; ?>
            </dd>

            <dt>Lugar</dt>
            <dd><?= e($evento['lugar']) ?></dd>

            <dt>Facilitador</dt>
            <dd><?= e($evento['facilitador']) ?></dd>

            <dt>Inscripción hasta</dt>
            <dd><?= e(fecha_corta($evento['fecha_limite_inscripcion'])) ?>, <?= e(hora($evento['fecha_limite_inscripcion'])) ?></dd>
        </dl>

        <div class="cupos">
            <div class="cupos__texto">
                <strong><?= max(0, (int) $evento['cupos_disponibles']) ?></strong> de <?= (int) $evento['cupo'] ?> cupos disponibles
            </div>
            <div class="cupos__barra" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?= $porcentaje ?>" aria-label="Cupos ocupados">
                <span style="width: <?= $porcentaje ?>%"></span>
            </div>
        </div>

        <?php if ($miInscripcion && $miInscripcion['estado'] === 'inscrito'): ?>
            <div class="alerta alerta--exito sin-margen">
                ✔ Ya estás inscrito en este evento.
                <a href="<?= url('mis-inscripciones.php') ?>">Ver mis inscripciones</a>
            </div>
        <?php elseif ($miInscripcion && $miInscripcion['estado'] === 'asistio'): ?>
            <div class="alerta alerta--exito sin-margen">✔ Asististe a este evento.</div>
        <?php elseif ($estado['codigo'] === 'abierto' && Auth::esAdmin()): ?>
            <div class="alerta alerta--info sin-margen">Inscripción abierta. Las cuentas de administrador no se inscriben.</div>
        <?php elseif ($estado['codigo'] === 'abierto'): ?>
            <form method="post" action="<?= url('inscribir.php?id=' . $evento['id']) ?>">
                <?= campo_csrf() ?>
                <button type="submit" class="boton boton--ancho">Inscribirme</button>
            </form>
            <?php if (!Auth::usuario()): ?>
                <p class="ayuda centrado">Necesitas iniciar sesión para inscribirte.</p>
            <?php elseif ($miInscripcion && $miInscripcion['estado'] === 'cancelado'): ?>
                <p class="ayuda centrado">Cancelaste una inscripción anterior; puedes volver a inscribirte.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="alerta alerta--<?= $estado['codigo'] === 'lleno' ? 'error' : 'aviso' ?> sin-margen">
                <?= e($estado['mensaje']) ?>
            </div>
        <?php endif; ?>
    </aside>
</div>
