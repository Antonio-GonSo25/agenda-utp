<?php
/**
 * Lógica de registro, inicio/cierre de sesión y perfil (RF-03, RF-04, RF-05).
 * Recibe los datos del formulario, los VALIDA en el servidor, llama al modelo
 * y decide qué vista mostrar o a dónde redirigir.
 */
class AuthController
{
    /* ===================== RF-03 Registro ===================== */

    public function registro(): void
    {
        if (Auth::usuario()) {
            redirigir('index.php');
        }

        $datos = ['nombre' => '', 'email' => '', 'facultad' => ''];
        $errores = [];

        if (es_post()) {
            verificar_csrf();

            $datos = [
                'nombre'   => trim($_POST['nombre'] ?? ''),
                'email'    => strtolower(trim($_POST['email'] ?? '')),
                'facultad' => $_POST['facultad'] ?? '',
            ];
            $password     = $_POST['password'] ?? '';
            $confirmacion = $_POST['password_confirmacion'] ?? '';

            $errores = $this->validarDatosPerfil($datos['nombre'], $datos['facultad']);

            if ($datos['email'] === '') {
                $errores['email'] = 'El correo es obligatorio.';
            } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['email']) > 150) {
                $errores['email'] = 'Escribe un correo válido.';
            } elseif (!str_ends_with($datos['email'], '@utp.ac.pa')) {
                $errores['email'] = 'Usa tu correo institucional (@utp.ac.pa).';           // RN-06
            } elseif (Usuario::existeEmail($datos['email'])) {
                $errores['email'] = 'Ya existe una cuenta con este correo.';
            }

            $errores += $this->validarPassword($password, $confirmacion);

            if (!$errores) {
                $id = Usuario::crear($datos['nombre'], $datos['email'], $datos['facultad'], $password);
                Auth::iniciar(['id' => $id]);
                flash('exito', '¡Bienvenido/a, ' . $datos['nombre'] . '! Tu cuenta fue creada.');
                redirigir('index.php');
            }
        }

        vista('auth/registro', [
            'titulo'     => 'Crear cuenta',
            'datos'      => $datos,
            'errores'    => $errores,
            'facultades' => Usuario::FACULTADES,
        ], 'acceso');
    }

    /* ===================== RF-04 Iniciar sesión ===================== */

    public function login(): void
    {
        if (Auth::usuario()) {
            redirigir('index.php');
        }

        $email = '';
        $error = null;

        if (es_post()) {
            verificar_csrf();

            $email    = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                $error = 'Escribe tu correo y tu contraseña.';
            } else {
                $usuario = Usuario::buscarPorEmail($email);

                // Mismo mensaje si el correo no existe o la clave es incorrecta:
                // así no se revela qué correos están registrados.
                if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
                    $error = 'Correo o contraseña incorrectos.';
                } elseif (!$usuario['activo']) {
                    $error = 'Tu cuenta está desactivada. Contacta al administrador.';
                } else {
                    Auth::iniciar($usuario);
                    $this->redirigirDespuesDeLogin($usuario['rol']);
                }
            }
        }

        vista('auth/login', [
            'titulo' => 'Iniciar sesión',
            'email'  => $email,
            'error'  => $error,
        ], 'acceso');
    }

    /* ===================== RF-04 Cerrar sesión ===================== */

    public function logout(): void
    {
        if (!es_post()) {                 // solo por formulario POST con token
            redirigir('index.php');
        }
        verificar_csrf();
        Auth::cerrar();
        flash('info', 'Cerraste sesión correctamente.');
        redirigir('index.php');
    }

    /* ===================== RF-05 Perfil ===================== */

    public function perfil(): void
    {
        Auth::requerirLogin();
        $usuario = Auth::usuario();
        $errores = [];
        $accion  = $_POST['accion'] ?? '';

        if (es_post()) {
            verificar_csrf();

            if ($accion === 'datos') {
                $nombre   = trim($_POST['nombre'] ?? '');
                $facultad = $_POST['facultad'] ?? '';
                $errores  = $this->validarDatosPerfil($nombre, $facultad);

                if (!$errores) {
                    Usuario::actualizarPerfil($usuario['id'], $nombre, $facultad);
                    flash('exito', 'Tus datos se actualizaron.');
                    redirigir('perfil.php');
                }
                $usuario['nombre']   = $nombre;     // conserva lo escrito
                $usuario['facultad'] = $facultad;
            } elseif ($accion === 'password') {
                $actual = $_POST['password_actual'] ?? '';
                if (!Usuario::verificarPassword($usuario['id'], $actual)) {
                    $errores['password_actual'] = 'La contraseña actual no es correcta.';
                }
                $errores += $this->validarPassword(
                    $_POST['password'] ?? '',
                    $_POST['password_confirmacion'] ?? ''
                );

                if (!$errores) {
                    Usuario::cambiarPassword($usuario['id'], $_POST['password']);
                    session_regenerate_id(true);
                    flash('exito', 'Tu contraseña se cambió correctamente.');
                    redirigir('perfil.php');
                }
            }
        }

        vista('auth/perfil', [
            'titulo'     => 'Mi perfil',
            'usuario'    => $usuario,
            'errores'    => $errores,
            'accion'     => $accion,
            'facultades' => Usuario::FACULTADES,
        ]);
    }

    /* ===================== Validaciones compartidas ===================== */

    private function validarDatosPerfil(string $nombre, string $facultad): array
    {
        $errores = [];
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres.';
        }
        if (!in_array($facultad, Usuario::FACULTADES, true)) {
            $errores['facultad'] = 'Selecciona una facultad de la lista.';
        }
        return $errores;
    }

    private function validarPassword(string $password, string $confirmacion): array
    {
        $errores = [];
        if (strlen($password) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif (strlen($password) > 72) {
            $errores['password'] = 'La contraseña no puede superar 72 caracteres.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errores['password'] = 'La contraseña debe incluir letras y números.';
        } elseif ($password !== $confirmacion) {
            $errores['password_confirmacion'] = 'Las contraseñas no coinciden.';
        }
        return $errores;
    }

    /** Vuelve a la página que pidió el login (si es de este sitio) o al inicio. */
    private function redirigirDespuesDeLogin(string $rol): never
    {
        $destino = $_SESSION['volver_a'] ?? null;
        unset($_SESSION['volver_a']);

        if (is_string($destino) && str_starts_with($destino, '/') && !str_starts_with($destino, '//')) {
            header('Location: ' . $destino);
            exit;
        }
        redirigir($rol === 'admin' ? 'admin/index.php' : 'index.php');
    }
}
