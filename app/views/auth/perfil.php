<h1>Mi perfil</h1>

<div class="rejilla-2">
    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Mis datos</h2>
        <form method="post" action="<?= url('perfil.php') ?>" novalidate>
            <?= campo_csrf() ?>
            <input type="hidden" name="accion" value="datos">

            <label for="email">Correo</label>
            <input type="email" id="email" value="<?= e($usuario['email']) ?>" disabled>
            <p class="ayuda">El correo no se puede cambiar.</p>

            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($usuario['nombre']) ?>" maxlength="100"
                   <?= isset($errores['nombre']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errores['nombre'])): ?><p class="error-campo"><?= e($errores['nombre']) ?></p><?php endif; ?>

            <label for="facultad">Facultad</label>
            <select id="facultad" name="facultad" <?= isset($errores['facultad']) ? 'aria-invalid="true"' : '' ?>>
                <option value="">Selecciona tu facultad</option>
                <?php foreach ($facultades as $f): ?>
                    <option value="<?= e($f) ?>" <?= $usuario['facultad'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['facultad'])): ?><p class="error-campo"><?= e($errores['facultad']) ?></p><?php endif; ?>

            <button type="submit" class="boton">Guardar cambios</button>
        </form>
    </section>

    <section class="tarjeta">
        <h2 class="tarjeta__titulo">Cambiar contraseña</h2>
        <form method="post" action="<?= url('perfil.php') ?>" novalidate>
            <?= campo_csrf() ?>
            <input type="hidden" name="accion" value="password">

            <label for="password_actual">Contraseña actual</label>
            <input type="password" id="password_actual" name="password_actual" autocomplete="current-password"
                   <?= isset($errores['password_actual']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errores['password_actual'])): ?><p class="error-campo"><?= e($errores['password_actual']) ?></p><?php endif; ?>

            <label for="password">Nueva contraseña</label>
            <input type="password" id="password" name="password" autocomplete="new-password"
                   <?= isset($errores['password']) ? 'aria-invalid="true"' : '' ?>>
            <p class="ayuda">Mínimo 8 caracteres, con letras y números.</p>
            <?php if (isset($errores['password'])): ?><p class="error-campo"><?= e($errores['password']) ?></p><?php endif; ?>

            <label for="password_confirmacion">Repite la nueva contraseña</label>
            <input type="password" id="password_confirmacion" name="password_confirmacion" autocomplete="new-password"
                   <?= isset($errores['password_confirmacion']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errores['password_confirmacion'])): ?><p class="error-campo"><?= e($errores['password_confirmacion']) ?></p><?php endif; ?>

            <button type="submit" class="boton">Cambiar contraseña</button>
        </form>
    </section>
</div>
