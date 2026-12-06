<?php
/**
 * Utilidades comunes de la API: respuestas JSON, errores con su código HTTP,
 * lectura del cuerpo JSON y verificación de permisos.
 */
class Api
{
    private const OPCIONES_JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT;

    /** Prepara la respuesta: todo lo que salga de aquí en adelante es JSON. */
    public static function iniciar(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        // Un error inesperado también responde en JSON (y sin detalles internos)
        set_exception_handler(function (Throwable $e) {
            error_log((string) $e);
            self::error(500, 'error_interno', 'Ocurrió un error inesperado en el servidor.');
        });
    }

    /** Envía el código HTTP, las cabeceras extra y el cuerpo en JSON, y termina. */
    public static function responder(int $codigo, ?array $cuerpo = null, array $cabeceras = []): never
    {
        http_response_code($codigo);
        foreach ($cabeceras as $cabecera) {
            header($cabecera);
        }
        if ($cuerpo !== null) {
            echo json_encode($cuerpo, self::OPCIONES_JSON);
        }
        exit;
    }

    /** Respuesta de error con un formato fijo: {"error": {"codigo", "mensaje", "detalles"?}} */
    public static function error(int $codigo, string $clave, string $mensaje, array $detalles = []): never
    {
        $error = ['codigo' => $clave, 'mensaje' => $mensaje];
        if ($detalles) {
            $error['detalles'] = $detalles;
        }
        self::responder($codigo, ['error' => $error]);
    }

    public static function metodoNoPermitido(array $permitidos): never
    {
        self::responder(405, ['error' => [
            'codigo'  => 'metodo_no_permitido',
            'mensaje' => 'Método no permitido en esta ruta. Usa: ' . implode(', ', $permitidos) . '.',
        ]], ['Allow: ' . implode(', ', $permitidos)]);
    }

    /** Lee el cuerpo de la petición como un objeto JSON. */
    public static function leerJson(): array
    {
        $tipo = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        if (!str_starts_with($tipo, 'application/json')) {
            self::error(415, 'tipo_no_soportado', 'El cuerpo debe enviarse en JSON (cabecera Content-Type: application/json).');
        }
        try {
            $datos = json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::error(400, 'json_invalido', 'El cuerpo de la petición no es un JSON válido.');
        }
        if (!is_array($datos) || array_is_list($datos)) {
            self::error(400, 'json_invalido', 'Se esperaba un objeto JSON, por ejemplo {"titulo": "..."}.');
        }
        return $datos;
    }

    /** 401 si no hay sesión; 403 si hay sesión pero no es administrador. */
    public static function requerirAdmin(): void
    {
        if (!Auth::usuario()) {
            self::error(401, 'no_autenticado', 'Inicia sesión para usar esta operación (POST /api/sesion.php).');
        }
        if (!Auth::esAdmin()) {
            self::error(403, 'sin_permiso', 'Solo un administrador puede realizar esta operación.');
        }
    }

    /** Lee ?id= de la URL. Devuelve null si no viene; responde 400 si no es un entero positivo. */
    public static function idDeLaUrl(): ?int
    {
        if (!isset($_GET['id'])) {
            return null;
        }
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            self::error(400, 'id_invalido', 'El parámetro id debe ser un número entero positivo.');
        }
        return $id;
    }
}
