<h1>Eventos</h1>
<p class="subtitulo">Talleres, clases, charlas y eventos de la UTP con inscripción abierta o próxima.</p>

<!-- data-api: el JavaScript usa esta ruta para filtrar sin recargar la página -->
<form method="get" action="<?= url('eventos.php') ?>" class="tarjeta filtros" role="search"
      id="filtros" data-api="<?= url('api/eventos.php') ?>">
    <div class="filtros__campo filtros__campo--ancho">
        <label for="q">Buscar</label>
        <input type="search" id="q" name="q" value="<?= e($filtros['q']) ?>"
               placeholder="Título, descripción o facilitador" maxlength="100">
    </div>

    <div class="filtros__campo">
        <label for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $filtros['categoria'] === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filtros__campo">
        <label for="tipo">Tipo</label>
        <select id="tipo" name="tipo">
            <option value="">Todos</option>
            <?php foreach ($tipos as $valor => $texto): ?>
                <option value="<?= e($valor) ?>" <?= $filtros['tipo'] === $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filtros__campo">
        <label for="desde">Desde</label>
        <input type="date" id="desde" name="desde" value="<?= e($filtros['desde']) ?>">
    </div>

    <div class="filtros__botones">
        <button type="submit" class="boton">Filtrar</button>
        <a href="<?= url('eventos.php') ?>" class="boton boton--secundario">Limpiar</a>
    </div>
</form>

<p class="resultado" id="resultado" aria-live="polite">
    <?= count($eventos) ?> <?= count($eventos) === 1 ? 'evento encontrado' : 'eventos encontrados' ?>
</p>

<div id="resultados">
    <?php if ($eventos): ?>
        <div class="rejilla-eventos">
            <?php foreach ($eventos as $ev): ?>
                <?php require __DIR__ . '/_tarjeta.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="tarjeta vacio">
            <p><strong>No hay eventos que coincidan con tu búsqueda.</strong></p>
            <p>Prueba con otras palabras o quita algunos filtros.</p>
            <a href="<?= url('eventos.php') ?>" class="boton boton--secundario">Ver todos los eventos</a>
        </section>
    <?php endif; ?>
</div>

<script src="<?= url('js/catalogo.js') ?>" defer></script>
