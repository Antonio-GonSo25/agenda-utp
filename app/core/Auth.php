<?php
/**
 * Autenticación (¿quién eres?) y autorización (¿qué puedes hacer?).
 * Toda verificación de permisos se hace aquí, EN EL SERVIDOR.
 */
class Auth
{
    private static ?array $usuario = null;
    private static bool $cargado = false;

    /** Inicia la sesión de un usuario ya verificado. */
    public static function iniciar(array $usuario): void
    {
        session_regenerate_id(true);           // nuevo id de sesión: evita la fijación de sesión
        $_SESSION['usuario_id'] = (int) $usuario['id'];
        self::$cargado = false;
    }

    /** Cierra la sesión: borra los datos y cambia el id. */
    public static function cerrar(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$usuario = null;
        self::$cargado = true;
    }

    /**
     * Usuario con sesión iniciada, leído de la BD en cada petición.
     * Si la cuenta se desactivó o se borró, la sesión deja de valer.
     */
    public static function usuario(): ?array
    {
        if (!self::$cargado) {
            self::$cargado = true;
            $id = $_SESSION['usuario_id'] ?? null;
            $usuario = $id ? Usuario::buscarPorId((int) $id) : null;

            if ($usuario && $usuario['activo']) {
                self::$usuario = $usuario;
            } else {
                unset($_SESSION['usuario_id']);
                self::$usuario = null;
            }
        }
        return self::$usuario;
    }

    public static function id(): ?int
    {
        return self::usuario()['id'] ?? null;
    }

    public static function esAdmin(): bool
    {
        return (self::usuario()['rol'] ?? null) === 'admin';
    }

    /** Página solo para usuarios con sesión. Si no hay sesión, va al login. */
    public static function requerirLogin(): void
    {
        if (!self::usuario()) {
            $_SESSION['volver_a'] = $_SERVER['REQUEST_URI'];
            flash('info', 'Inicia sesión para continuar.');
            redirigir('login.php');
        }
    }

    /** Página solo para administradores. Un usuario normal recibe 403. */
    public static function requerirAdmin(): void
    {
        self::requerirLogin();
        if (!self::esAdmin()) {
            http_response_code(403);
            vista('errores/mensaje', [
                'titulo'  => 'Acceso denegado',
                'mensaje' => 'No tienes permisos para ver esta página.',
            ]);
            exit;
        }
    }
}
