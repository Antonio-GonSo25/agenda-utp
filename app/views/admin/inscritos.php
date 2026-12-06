<?php
$conteo = array_count_values(array_column($inscritos, 'estado'));
$activos = ($conteo['inscrito'] ?? 0) + ($conteo['asistio'] ?? 0);
?>
<nav class="migas" aria-label="Ruta de navegación">
    <a href="<?= url('admin/index.php') ?>">Administración</a> ›
    <a href="<?= url('admin/eventos.php') ?>">Eventos</a> ›
    <span aria-current="page">Inscritos</span>
</nav>

<h1><?= e($evento['titulo']) ?></h1>
<p class="subtitulo">
    <?= e(fecha_larga($evento['fecha_inicio'])) ?>, <?= e(hora($evento['fecha_inicio'])) ?> · <?= e($evento['lugar']) ?>
</p>

<div class="cifras">
    <div class="cifra"><span class="cifra__numero"><?= $activos ?> / <?= (int) $evento['cupo'] ?></span><span>Cupos ocupados</span></div>
    <div class="cifra"><span class="cifra__numero"><?= $conteo['asistio'] ?? 0 ?></span><span>Asistieron</span></div>
    <div class="cifra"><span class="cifra__numero"><?= $conteo['cancelado'] ?? 0 ?></span><span>Cancelaciones</span></div>
</div>

<section class="tarjeta">
    <h2 class="tarjeta__titulo">Lista de inscritos</h2>

    <?php if (!$puedeMarcar): ?>
        <div class="alerta alerta--info">Podrás registrar la asistencia a partir del inicio del evento.</div>
    <?php endif; ?>

    <?php if ($inscritos): ?>
        <form method="post" action="<?= url('admin/inscritos.php?id=' . $evento['id']) ?>">
            <?= campo_csrf() ?>
            <table class="tabla">
                <thead>
                    <tr><th>Asistió</th><th>Nombre</th><th>Correo</th><th>Facultad</th><th>Inscripción</th><th>Estado</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($inscritos as $i): ?>
                        <tr class="<?= $i['estado'] === 'cancelado' ? 'fila-apagada' : '' ?>">
                            <td data-titulo="Asistió">
                                <?php if ($i['estado'] !== 'cancelado'): ?>
                                    <input type="checkbox" name="asistio[]" value="<?= $i['id'] ?>" class="casilla-tabla"
                                           aria-label="Asistió <?= e($i['nombre']) ?>"
                                           <?= $i['estado'] === 'asistio' ? 'checked' : '' ?> <?= $puedeMarcar ? '' : 'disabled' ?>>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td data-titulo="Nombre"><?= e($i['nombre']) ?></td>
                            <td data-titulo="Correo"><?= e($i['email']) ?></td>
                            <td data-titulo="Facultad"><?= e($i['facultad'] ?? '—') ?></td>
                            <td data-titulo="Inscripción"><?= e(fecha_corta($i['fecha_inscripcion'])) ?></td>
                            <td data-titulo="Estado">
                                <span class="insignia insignia--<?= ['inscrito' => 'azul', 'asistio' => 'exito', 'cancelado' => 'gris'][$i['estado']] ?>">
                                    <?= e(Inscripcion::ESTADOS[$i['estado']]) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($puedeMarcar): ?>
                <div class="acciones"><button type="submit" class="boton">Guardar asistencia</button></div>
            <?php endif; ?>
        </form>
    <?php else: ?>
        <p class="vacio">Todavía no hay inscritos en este evento.</p>
    <?php endif; ?>
</section>
