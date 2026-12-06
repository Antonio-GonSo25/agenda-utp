<?php
/**
 * Sesión para la API (necesaria para crear, editar y eliminar).
 *
 *   GET    /api/sesion.php   Usuario de la sesión actual
 *   POST   /api/sesion.php   Inicia sesión con {"email", "password"}
 *   DELETE /api/sesion.php   Cierra la sesión
 *
 * La API usa la misma cookie de sesión que la aplicación web.
 */
class ApiSesionController
{
    public function manejar(): void
    {
        match ($_SERVER['REQUEST_METHOD']) {
            'GET'    => $this->actual(),
            'POST'   => $this->iniciar(),
            'DELETE' => $this->cerrar(),
            default  => Api::metodoNoPermitido(['GET', 'POST', 'DELETE']),
        };
    }

    private function actual(): void
    {
        $usuario = Auth::usuario() ?? Api::error(401, 'no_autenticado', 'No hay una sesión iniciada.');
        Api::responder(200, ['datos' => $this->publico($usuario)]);
    }

    private function iniciar(): void
    {
        $entrada  = Api::leerJson();
        $email    = is_string($entrada['email'] ?? null) ? strtolower(trim($entrada['email'])) : '';
        $password = is_string($entrada['password'] ?? null) ? $entrada['password'] : '';

        if ($email === '' || $password === '') {
            Api::error(422, 'validacion', 'Faltan datos.', array_filter([
                'email'    => $email === '' ? 'El correo es obligatorio.' : null,
                'password' => $password === '' ? 'La contraseña es obligatoria.' : null,
            ]));
        }

        $usuario = Usuario::buscarPorEmail($email);
        if (!$usuario || !password_verify($password, $usuario['password_hash']) || !$usuario['activo']) {
            Api::error(401, 'credenciales_invalidas', 'Correo o contraseña incorrectos.');
        }

        Auth::iniciar($usuario);
        Api::responder(200, ['datos' => $this->publico(Auth::usuario())]);
    }

    private function cerrar(): void
    {
        Auth::cerrar();
        Api::responder(204);
    }

    /** Solo datos públicos: NUNCA el hash de la contraseña. */
    private function publico(array $u): array
    {
        return ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'email' => $u['email'], 'rol' => $u['rol']];
    }
}
