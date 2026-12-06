<?php
/**
 * Tarjeta de un evento (se reutiliza en el catálogo y en la página principal).
 * Recibe: $ev (fila de v_eventos).
 */
$estadoEv = EventoController::estadoInscripcion($ev);
$enlace   = url('evento.php?id=' . $ev['id']);
?>
<article class="evento-tarjeta">
    <a href="<?= $enlace ?>" class="portada portada--cat-<?= ($ev['categoria_id'] - 1) % 5 + 1 ?>"
       <?php if ($ev['imagen']): ?>style="background-image: url('<?= e(url($ev['imagen'])) ?>')"<?php endif; ?>
       aria-hidden="true" tabindex="-1">
        <span class="insignia insignia--clara"><?= e(Evento::TIPOS[$ev['tipo']]) ?></span>
    </a>

    <div class="evento-tarjeta__cuerpo">
        <p class="evento-tarjeta__categoria"><?= e($ev['categoria_nombre']) ?></p>
        <h3 class="evento-tarjeta__titulo"><a href="<?= $enlace ?>"><?= e($ev['titulo']) ?></a></h3>
        <p class="dato">📅 <?= e(fecha_corta($ev['fecha_inicio'])) ?> · <?= e(hora($ev['fecha_inicio'])) ?></p>
        <p class="dato">📍 <?= e($ev['lugar']) ?></p>
    </div>

    <div class="evento-tarjeta__pie">
        <?php if ($estadoEv['codigo'] === 'abierto'): ?>
            <span class="insignia insignia--exito"><?= (int) $ev['cupos_disponibles'] ?> cupos</span>
        <?php elseif ($estadoEv['codigo'] === 'lleno'): ?>
            <span class="insignia insignia--error">Lleno</span>
        <?php else: ?>
            <span class="insignia insignia--gris">Inscripción cerrada</span>
        <?php endif; ?>
        <a href="<?= $enlace ?>">Ver detalle →</a>
    </div>
</article>
