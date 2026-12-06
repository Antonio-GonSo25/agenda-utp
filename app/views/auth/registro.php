<h1 class="acceso__titulo">Crear nueva cuenta</h1>

<form method="post" action="<?= url('registro.php') ?>" class="acceso__form acceso__form--etiquetas" novalidate>
    <?= campo_csrf() ?>

    <label for="nombre">Nombre completo</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>"
           maxlength="100" autocomplete="name" <?= isset($errores['nombre']) ? 'aria-invalid="true"' : '' ?>>
    <?php if (isset($errores['nombre'])): ?><p class="error-campo"><?= e($errores['nombre']) ?></p><?php endif; ?>

    <label for="email">Correo institucional</label>
    <input type="email" id="email" name="email" value="<?= e($datos['email']) ?>"
           placeholder="nombre.apellido@utp.ac.pa" maxlength="150" autocomplete="email"
           <?= isset($errores['email']) ? 'aria-invalid="true"' : '' ?>>
    <?php if (isset($errores['email'])): ?><p class="error-campo"><?= e($errores['email']) ?></p><?php endif; ?>

    <label for="facultad">Facultad</label>
    <select id="facultad" name="facultad" <?= isset($errores['facultad']) ? 'aria-invalid="true"' : '' ?>>
        <option value="">Selecciona tu facultad</option>
        <?php foreach ($facultades as $f): ?>
            <option value="<?= e($f) ?>" <?= $datos['facultad'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errores['facultad'])): ?><p class="error-campo"><?= e($errores['facultad']) ?></p><?php endif; ?>

    <label for="password">Contraseña</label>
    <input type="password" id="password" name="password" autocomplete="new-password"
           <?= isset($errores['password']) ? 'aria-invalid="true"' : '' ?>>
    <p class="ayuda">Mínimo 8 caracteres, con letras y números.</p>
    <?php if (isset($errores['password'])): ?><p class="error-campo"><?= e($errores['password']) ?></p><?php endif; ?>

    <label for="password_confirmacion">Repite la contraseña</label>
    <input type="password" id="password_confirmacion" name="password_confirmacion" autocomplete="new-password"
           <?= isset($errores['password_confirmacion']) ? 'aria-invalid="true"' : '' ?>>
    <?php if (isset($errores['password_confirmacion'])): ?><p class="error-campo"><?= e($errores['password_confirmacion']) ?></p><?php endif; ?>

    <div class="acciones">
        <button type="submit" class="boton">Crear cuenta</button>
        <a href="<?= url('login.php') ?>" class="boton boton--secundario">Cancelar</a>
    </div>
</form>
