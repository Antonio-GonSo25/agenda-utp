<nav class="pestanas" aria-label="Secciones de administración">
    <a href="<?= url('admin/index.php') ?>" class="<?= activo('admin/index.php') ?>">Panel</a>
    <a href="<?= url('admin/eventos.php') ?>"
       class="<?= activo('admin/eventos.php') ?: activo('admin/evento-form.php') ?: activo('admin/inscritos.php') ?>">Eventos</a>
    <a href="<?= url('admin/categorias.php') ?>" class="<?= activo('admin/categorias.php') ?>">Categorías</a>
</nav>
