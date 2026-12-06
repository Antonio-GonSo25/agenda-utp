<?php
/**
 * Reglas de validación de un evento (RF-09).
 * Las usan el formulario del administrador Y la API: así las dos
 * entradas al sistema aplican exactamente las mismas reglas.
 */
class ValidadorEvento
{
    /** Formatos de fecha aceptados: el del formulario (datetime-local) y los habituales en JSON. */
    private const FORMATOS_FECHA = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'];

    /**
     * Valida los datos de entrada. Devuelve [datos limpios, errores por campo].
     * $entrada['publicado'] debe llegar ya como booleano.
     * $actual es el evento que se edita (null si es nuevo).
     */
    public static function validar(array $entrada, ?array $actual): array
    {
        // Acepta textos y números (en JSON el cupo llega como número); ignora arreglos u objetos
        $texto = fn(string $k) => is_scalar($entrada[$k] ?? null) ? trim((string) $entrada[$k]) : '';
        $errores = [];

        $datos = [
            'titulo'       => $texto('titulo'),
            'descripcion'  => $texto('descripcion'),
            'tipo'         => $texto('tipo'),
            'categoria_id' => filter_var($texto('categoria_id'), FILTER_VALIDATE_INT) ?: '',
            'facilitador'  => $texto('facilitador'),
            'lugar'        => $texto('lugar'),
            'modalidad'    => $texto('modalidad'),
            'cupo'         => $texto('cupo'),
            'imagen'       => $actual['imagen'] ?? null,
            'publicado'    => !empty($entrada['publicado']) ? 1 : 0,
        ];

        // Textos obligatorios con su longitud máxima (la misma que en la BD)
        foreach (['titulo' => 150, 'facilitador' => 120, 'lugar' => 150] as $campo => $max) {
            if ($datos[$campo] === '') {
                $errores[$campo] = 'Este campo es obligatorio.';
            } elseif (mb_strlen($datos[$campo]) > $max) {
                $errores[$campo] = "Máximo $max caracteres.";
            }
        }
        if (mb_strlen($datos['descripcion']) < 20) {
            $errores['descripcion'] = 'Escribe una descripción de al menos 20 caracteres.';
        }

        // Listas cerradas
        if (!array_key_exists($datos['tipo'], Evento::TIPOS)) {
            $errores['tipo'] = 'Selecciona un tipo válido: ' . implode(', ', array_keys(Evento::TIPOS)) . '.';
        }
        if (!array_key_exists($datos['modalidad'], Evento::MODALIDADES)) {
            $errores['modalidad'] = 'Selecciona una modalidad válida: ' . implode(', ', array_keys(Evento::MODALIDADES)) . '.';
        }
        $categoria = $datos['categoria_id'] ? Categoria::buscarPorId($datos['categoria_id']) : null;
        $esLaActual = $actual && $categoria && $categoria['id'] == $actual['categoria_id'];
        if (!$categoria || (!$categoria['activo'] && !$esLaActual)) {
            $errores['categoria_id'] = 'Selecciona una categoría válida.';
        }

        // Fechas
        foreach (['fecha_inicio', 'fecha_fin', 'fecha_limite_inscripcion'] as $campo) {
            $valor = $texto($campo);
            $fecha = self::leerFecha($valor);
            if ($fecha) {
                $datos[$campo] = $fecha->format('Y-m-d H:i:s');
            } else {
                $errores[$campo] = 'Indica una fecha y hora válidas.';
                $datos[$campo] = $valor;            // se conserva lo escrito para mostrarlo de nuevo
            }
        }
        // Las fechas "Y-m-d H:i:s" se pueden comparar como texto porque van de mayor a menor unidad
        if (!isset($errores['fecha_inicio']) && !isset($errores['fecha_fin'])
            && $datos['fecha_fin'] <= $datos['fecha_inicio']) {
            $errores['fecha_fin'] = 'Debe ser posterior al inicio.';
        }
        if (!isset($errores['fecha_inicio']) && !isset($errores['fecha_limite_inscripcion'])
            && $datos['fecha_limite_inscripcion'] > $datos['fecha_inicio']) {
            $errores['fecha_limite_inscripcion'] = 'Debe ser igual o anterior al inicio del evento.';
        }
        if (!$actual && !isset($errores['fecha_inicio']) && strtotime($datos['fecha_inicio']) <= time()) {
            $errores['fecha_inicio'] = 'Un evento nuevo debe empezar en el futuro.';
        }

        // Cupo: entero entre 1 y 1000, y nunca menor que los inscritos actuales
        $cupo = filter_var($datos['cupo'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        $inscritos = (int) ($actual['inscritos'] ?? 0);
        if ($cupo === false) {
            $errores['cupo'] = 'Indica un número entre 1 y 1000.';
        } elseif ($cupo < $inscritos) {
            $errores['cupo'] = "Ya hay $inscritos inscritos: el cupo no puede ser menor.";
        } else {
            $datos['cupo'] = $cupo;
        }

        return [$datos, $errores];
    }

    /** Intenta leer la fecha con cada formato aceptado; exige que coincida exactamente. */
    private static function leerFecha(string $valor): ?DateTime
    {
        foreach (self::FORMATOS_FECHA as $formato) {
            $fecha = DateTime::createFromFormat($formato, $valor);
            if ($fecha && $fecha->format($formato) === $valor) {
                return $fecha;
            }
        }
        return null;
    }
}
