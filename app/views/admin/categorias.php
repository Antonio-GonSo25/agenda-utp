<h1>Administración</h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="rejilla-admin">
    <section class="tarjeta">
        <h2 class="tarjeta__titulo"><?= $editando ? 'Editar categoría' : 'Nueva categoría' ?></h2>
        <form method="post" action="<?= url('admin/categorias.php' . ($editando ? '?editar=' . $editando['id'] : '')) ?>" novalidate>
            <?= campo_csrf() ?>
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?><input type="hidden" name="id" value="<?= $editando['id'] ?>"><?php endif; ?>

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= e($datos['nombre']) ?>"
                   <?= isset($errores['nombre']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errores['nombre'])): ?><p class="error-campo"><?= e($errores['nombre']) ?></p><?php endif; ?>

            <label for="descripcion">Descripción (opcional)</label>
            <input type="text" id="descripcion" name="descripcion" maxlength="255" value="<?= e($datos['descripcion']) ?>"
                   <?= isset($errores['descripcion']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errores['descripcion'])): ?><p class="error-campo"><?= e($errores['descripcion']) ?></p><?php endif; ?>

            <div class="acciones">
                <button type="submit" class="boton"><?= $editando ? 'Guardar cambios' : 'Crear categoría' ?></button>
                <?php if ($editando): ?>
                    <a href="<?= url('admin/categorias.php') ?>" class="boton boton--secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Categorías</h2>
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Eventos</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
                <?php foreach ($categorias as $c): ?>
                    <tr>
                        <td data-titulo="Nombre">
                            <?= e($c['nombre']) ?>
                            <?php if ($c['descripcion']): ?><span class="tabla__nota"><?= e($c['descripcion']) ?></span><?php endif; ?>
                        </td>
                        <td data-titulo="Eventos"><?= (int) $c['eventos'] ?></td>
                        <td data-titulo="Estado">
                            <span class="insignia insignia--<?= $c['activo'] ? 'exito' : 'gris' ?>"><?= $c['activo'] ? 'Activa' : 'Desactivada' ?></span>
                        </td>
                        <td data-titulo="Acciones">
                            <div class="acciones-tabla">
                                <a href="<?= url('admin/categorias.php?editar=' . $c['id']) ?>" class="boton boton--secundario boton--pequeno">Editar</a>
                                <form method="post" action="<?= url('admin/categorias.php') ?>">
                                    <?= campo_csrf() ?>
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button name="accion" value="<?= $c['activo'] ? 'desactivar' : 'activar' ?>"
                                            class="boton boton--secundario boton--pequeno"><?= $c['activo'] ? 'Desactivar' : 'Activar' ?></button>
                                </form>
                                <?php if ((int) $c['eventos'] === 0): ?>
                                    <form method="post" action="<?= url('admin/categorias.php') ?>"
                                          data-confirmar="¿Eliminar la categoría «<?= e($c['nombre']) ?>»?">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                        <button name="accion" value="eliminar" class="boton boton--peligro boton--pequeno">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="ayuda">Una categoría con eventos no se puede eliminar; desactívala para que no se ofrezca en eventos nuevos.</p>
    </section>
</div>
