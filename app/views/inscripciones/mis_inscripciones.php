<h1>Mis inscripciones</h1>
<p class="subtitulo">Consulta el estado de tus inscripciones. Puedes cancelar hasta 24 horas antes del inicio del evento.</p>

<section class="tarjeta">
    <h2 class="tarjeta__titulo">Próximas</h2>

    <?php if ($proximas): ?>
        <table class="tabla">
            <thead>
                <tr><th>Evento</th><th>Fecha</th><th>Lugar</th><th>Estado</th><th><span class="solo-lector">Acción</span></th></tr>
            </thead>
            <tbody>
                <?php foreach ($proximas as $i): ?>
                    <tr>
                        <td data-titulo="Evento">
                            <a href="<?= url('evento.php?id=' . $i['evento_id']) ?>"><?= e($i['titulo']) ?></a>
                            <span class="tabla__nota"><?= e($i['categoria_nombre']) ?></span>
                        </td>
                        <td data-titulo="Fecha"><?= e(fecha_corta($i['fecha_inicio'])) ?> · <?= e(hora($i['fecha_inicio'])) ?></td>
                        <td data-titulo="Lugar"><?= e($i['lugar']) ?></td>
                        <td data-titulo="Estado"><span class="insignia insignia--exito">Inscrito</span></td>
                        <td data-titulo="Acción">
                            <?php if ($i['puede_cancelar']): ?>
                                <form method="post" action="<?= url('cancelar.php?id=' . $i['evento_id']) ?>"
                                      data-confirmar="¿Seguro que quieres cancelar tu inscripción en «<?= e($i['titulo']) ?>»?">
                                    <?= campo_csrf() ?>
                                    <button type="submit" class="boton boton--secundario boton--pequeno">Cancelar</button>
                                </form>
                            <?php else: ?>
                                <span class="tabla__nota" title="RN-04">Ya no se puede cancelar (menos de 24 h)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="vacio">
            <p>No tienes inscripciones próximas.</p>
            <a href="<?= url('eventos.php') ?>" class="boton">Explorar eventos</a>
        </div>
    <?php endif; ?>
</section>

<?php if ($historial): ?>
    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Historial</h2>
        <table class="tabla">
            <thead>
                <tr><th>Evento</th><th>Fecha</th><th>Lugar</th><th>Estado</th></tr>
            </thead>
            <tbody>
                <?php foreach ($historial as $i): ?>
                    <?php
                    $claseEstado = ['asistio' => 'exito', 'cancelado' => 'gris', 'inscrito' => 'azul'][$i['estado']];
                    $textoEstado = Inscripcion::ESTADOS[$i['estado']];
                    if ($i['estado'] === 'inscrito' && !$i['evento_activo']) {
                        $textoEstado = 'Evento cancelado';
                        $claseEstado = 'error';
                    } elseif ($i['estado'] === 'inscrito') {
                        $textoEstado = 'Finalizado';
                    }
                    ?>
                    <tr>
                        <td data-titulo="Evento">
                            <?= e($i['titulo']) ?>
                            <span class="tabla__nota"><?= e($i['categoria_nombre']) ?></span>
                        </td>
                        <td data-titulo="Fecha"><?= e(fecha_corta($i['fecha_inicio'])) ?> · <?= e(hora($i['fecha_inicio'])) ?></td>
                        <td data-titulo="Lugar"><?= e($i['lugar']) ?></td>
                        <td data-titulo="Estado"><span class="insignia insignia--<?= $claseEstado ?>"><?= e($textoEstado) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
