<?php
// Convierte "2026-12-20 14:30:00" al formato de <input type="datetime-local">: "2026-12-20T14:30"
$fechaInput = fn($v) => ($v && strtotime($v) && !str_contains($v, 'T')) ? date('Y-m-d\TH:i', strtotime($v)) : (string) $v;
$error = fn(string $campo) => isset($errores[$campo])
    ? '<p class="error-campo">' . e($errores[$campo]) . '</p>' : '';
$invalido = fn(string $campo) => isset($errores[$campo]) ? 'aria-invalid="true"' : '';
?>
<nav class="migas" aria-label="Ruta de navegación">
    <a href="<?= url('admin/index.php') ?>">Administración</a> ›
    <a href="<?= url('admin/eventos.php') ?>">Eventos</a> ›
    <span aria-current="page"><?= $actual ? e($actual['titulo']) : 'Nuevo evento' ?></span>
</nav>

<h1><?= $actual ? 'Editar evento' : 'Nuevo evento' ?></h1>

<?php if ($errores): ?>
    <div class="alerta alerta--error" role="alert">Revisa los campos marcados en rojo.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate
      action="<?= url('admin/evento-form.php' . ($actual ? '?id=' . $actual['id'] : '')) ?>">
    <?= campo_csrf() ?>

    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Información general</h2>

        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" maxlength="150" value="<?= e($datos['titulo']) ?>" <?= $invalido('titulo') ?>>
        <?= $error('titulo') ?>

        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="5" <?= $invalido('descripcion') ?>><?= e($datos['descripcion']) ?></textarea>
        <?= $error('descripcion') ?>

        <div class="rejilla-campos">
            <div>
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" <?= $invalido('tipo') ?>>
                    <option value="">Selecciona…</option>
                    <?php foreach (Evento::TIPOS as $valor => $texto): ?>
                        <option value="<?= $valor ?>" <?= $datos['tipo'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $error('tipo') ?>
            </div>
            <div>
                <label for="categoria_id">Categoría</label>
                <select id="categoria_id" name="categoria_id" <?= $invalido('categoria_id') ?>>
                    <option value="">Selecciona…</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int) $datos['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $error('categoria_id') ?>
            </div>
            <div>
                <label for="facilitador">Facilitador</label>
                <input type="text" id="facilitador" name="facilitador" maxlength="120" value="<?= e($datos['facilitador']) ?>" <?= $invalido('facilitador') ?>>
                <?= $error('facilitador') ?>
            </div>
            <div>
                <label for="modalidad">Modalidad</label>
                <select id="modalidad" name="modalidad" <?= $invalido('modalidad') ?>>
                    <?php foreach (Evento::MODALIDADES as $valor => $texto): ?>
                        <option value="<?= $valor ?>" <?= $datos['modalidad'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $error('modalidad') ?>
            </div>
        </div>

        <label for="lugar">Lugar</label>
        <input type="text" id="lugar" name="lugar" maxlength="150" value="<?= e($datos['lugar']) ?>"
               placeholder="Ej.: Salón 3-402, Edificio 3 o Microsoft Teams" <?= $invalido('lugar') ?>>
        <?= $error('lugar') ?>
    </section>

    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Fechas y cupo</h2>
        <div class="rejilla-campos">
            <div>
                <label for="fecha_inicio">Inicio</label>
                <input type="datetime-local" id="fecha_inicio" name="fecha_inicio" value="<?= e($fechaInput($datos['fecha_inicio'])) ?>" <?= $invalido('fecha_inicio') ?>>
                <?= $error('fecha_inicio') ?>
            </div>
            <div>
                <label for="fecha_fin">Fin</label>
                <input type="datetime-local" id="fecha_fin" name="fecha_fin" value="<?= e($fechaInput($datos['fecha_fin'])) ?>" <?= $invalido('fecha_fin') ?>>
                <?= $error('fecha_fin') ?>
            </div>
            <div>
                <label for="fecha_limite_inscripcion">Fecha límite de inscripción</label>
                <input type="datetime-local" id="fecha_limite_inscripcion" name="fecha_limite_inscripcion"
                       value="<?= e($fechaInput($datos['fecha_limite_inscripcion'])) ?>" <?= $invalido('fecha_limite_inscripcion') ?>>
                <?= $error('fecha_limite_inscripcion') ?>
            </div>
            <div>
                <label for="cupo">Cupo</label>
                <input type="number" id="cupo" name="cupo" min="1" max="1000" value="<?= e($datos['cupo']) ?>" <?= $invalido('cupo') ?>>
                <?php if ($actual): ?><p class="ayuda">Inscritos actuales: <?= (int) $actual['inscritos'] ?></p><?php endif; ?>
                <?= $error('cupo') ?>
            </div>
        </div>
    </section>

    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Imagen y publicación</h2>

        <?php if (!empty($datos['imagen'])): ?>
            <img src="<?= e(url($datos['imagen'])) ?>" alt="Imagen actual del evento" class="miniatura">
        <?php endif; ?>
        <label for="imagen"><?= !empty($datos['imagen']) ? 'Reemplazar imagen' : 'Imagen (opcional)' ?></label>
        <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" <?= $invalido('imagen') ?>>
        <p class="ayuda">JPG, PNG o WEBP de hasta 2 MB. Si no subes ninguna, se usa la portada de color de la categoría.</p>
        <?= $error('imagen') ?>

        <label class="casilla">
            <input type="checkbox" name="publicado" value="1" <?= $datos['publicado'] ? 'checked' : '' ?>>
            Publicar en el catálogo (si no lo marcas, queda como borrador)
        </label>
    </section>

    <div class="acciones">
        <button type="submit" class="boton"><?= $actual ? 'Guardar cambios' : 'Crear evento' ?></button>
        <a href="<?= url('admin/eventos.php') ?>" class="boton boton--secundario">Cancelar</a>
    </div>
</form>
