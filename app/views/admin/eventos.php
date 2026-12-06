<h1>Administración</h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="seccion__encabezado">
    <nav class="filtro-estado" aria-label="Filtrar por estado">
        <?php foreach (['' => 'Todos', 'publicados' => 'Publicados', 'borradores' => 'Borradores', 'desactivados' => 'Desactivados'] as $valor => $texto): ?>
            <a href="<?= url('admin/eventos.php' . ($valor ? "?estado=$valor" : '')) ?>"
               class="<?= $estado === $valor ? 'activo' : '' ?>"><?= $texto ?></a>
        <?php endforeach; ?>
    </nav>
    <a href="<?= url('admin/evento-form.php') ?>" class="boton">+ Nuevo evento</a>
</div>

<section class="tarjeta">
    <?php if ($eventos): ?>
        <table class="tabla">
            <thead>
                <tr><th>Evento</th><th>Fecha</th><th>Inscritos</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($eventos as $ev): ?>
                    <?php $terminado = strtotime($ev['fecha_fin']) < time(); ?>
                    <tr>
                        <td data-titulo="Evento">
                            <a href="<?= url('evento.php?id=' . $ev['id']) ?>"><?= e($ev['titulo']) ?></a>
                            <span class="tabla__nota"><?= e($ev['categoria_nombre']) ?> · <?= e(Evento::TIPOS[$ev['tipo']]) ?></span>
                        </td>
                        <td data-titulo="Fecha"><?= e(fecha_corta($ev['fecha_inicio'])) ?> · <?= e(hora($ev['fecha_inicio'])) ?></td>
                        <td data-titulo="Inscritos"><?= (int) $ev['inscritos'] ?> / <?= (int) $ev['cupo'] ?></td>
                        <td data-titulo="Estado">
                            <?php if (!$ev['activo']): ?>
                                <span class="insignia insignia--error">Desactivado</span>
                            <?php elseif (!$ev['publicado']): ?>
                                <span class="insignia insignia--gris">Borrador</span>
                            <?php else: ?>
                                <span class="insignia insignia--exito">Publicado</span>
                            <?php endif; ?>
                            <?php if ($terminado): ?><span class="insignia insignia--azul">Finalizado</span><?php endif; ?>
                        </td>
                        <td data-titulo="Acciones">
                            <div class="acciones-tabla">
                                <a href="<?= url('admin/evento-form.php?id=' . $ev['id']) ?>" class="boton boton--secundario boton--pequeno">Editar</a>
                                <a href="<?= url('admin/inscritos.php?id=' . $ev['id']) ?>" class="boton boton--secundario boton--pequeno">Inscritos</a>

                                <form method="post" action="<?= url('admin/evento-accion.php') ?>">
                                    <?= campo_csrf() ?>
                                    <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                    <?php if ($ev['activo'] && !$ev['publicado']): ?>
                                        <button name="accion" value="publicar" class="boton boton--pequeno">Publicar</button>
                                    <?php elseif ($ev['activo']): ?>
                                        <button name="accion" value="despublicar" class="boton boton--secundario boton--pequeno">Despublicar</button>
                                    <?php endif; ?>
                                </form>

                                <form method="post" action="<?= url('admin/evento-accion.php') ?>"
                                      <?php if ($ev['activo']): ?>data-confirmar="¿Desactivar «<?= e($ev['titulo']) ?>»? Dejará de mostrarse y no aceptará inscripciones."<?php endif; ?>>
                                    <?= campo_csrf() ?>
                                    <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                    <?php if ($ev['activo']): ?>
                                        <button name="accion" value="desactivar" class="boton boton--peligro boton--pequeno">Desactivar</button>
                                    <?php else: ?>
                                        <button name="accion" value="activar" class="boton boton--secundario boton--pequeno">Reactivar</button>
                                    <?php endif; ?>
                                </form>

                                <?php if ((int) $ev['historial'] === 0): ?>
                                    <form method="post" action="<?= url('admin/evento-accion.php') ?>"
                                          data-confirmar="¿Eliminar definitivamente «<?= e($ev['titulo']) ?>»? Esta acción no se puede deshacer.">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                        <button name="accion" value="eliminar" class="boton boton--peligro boton--pequeno">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="ayuda">«Eliminar» solo aparece en eventos sin inscripciones. Los que tienen historial se desactivan (RN-05).</p>
    <?php else: ?>
        <p class="vacio">No hay eventos en esta sección.</p>
    <?php endif; ?>
</section>
