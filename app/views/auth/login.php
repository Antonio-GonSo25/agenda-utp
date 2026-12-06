<?php if ($error): ?>
    <div class="alerta alerta--error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('login.php') ?>" class="acceso__form" novalidate>
    <?= campo_csrf() ?>

    <label for="email" class="solo-lector">Correo institucional</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>"
           placeholder="Correo institucional" autocomplete="email" autofocus>

    <label for="password" class="solo-lector">Contraseña</label>
    <input type="password" id="password" name="password" placeholder="Contraseña"
           autocomplete="current-password">

    <button type="submit" class="boton">Acceder</button>
</form>

<hr>

<section>
    <h2>Registrarse como usuario</h2>
    <p class="texto-pequeno">
        Regístrate con tu correo institucional (@utp.ac.pa) y crea una contraseña
        <strong>nueva</strong>: esta cuenta es independiente de tu correo y de Virtual UTP.
    </p>
    <a href="<?= url('registro.php') ?>" class="boton boton--secundario">Crear nueva cuenta</a>
</section>
