<?php
/**
 * Modelo Evento: acceso a la vista v_eventos y a la tabla eventos.
 * v_eventos ya trae el nombre de la categoría, los inscritos y los cupos libres.
 */
class Evento
{
    /** Valores del ENUM 'tipo' => texto que se muestra. */
    public const TIPOS = [
        'taller' => 'Taller',
        'clase'  => 'Clase',
        'charla' => 'Charla',
        'evento' => 'Evento',
    ];

    public const MODALIDADES = [
        'presencial' => 'Presencial',
        'virtual'    => 'Virtual',
        'hibrida'    => 'Híbrida',
    ];

    /**
     * Catálogo público (RF-01): eventos publicados, activos y que no han terminado.
     * $filtros puede traer: q (texto), categoria (id), tipo, desde (Y-m-d).
     * Cada filtro presente agrega una condición y su valor va como parámetro.
     */
    public static function catalogo(array $filtros): array
    {
        $condiciones = ['publicado = 1', 'activo = 1', 'fecha_fin >= NOW()'];
        $parametros  = [];

        if (!empty($filtros['q'])) {
            // Los comodines % y _ que escriba el usuario se tratan como texto normal
            $texto = '%' . addcslashes($filtros['q'], '%_\\') . '%';
            $condiciones[] = '(titulo LIKE :q1 OR descripcion LIKE :q2 OR facilitador LIKE :q3)';
            $parametros['q1'] = $parametros['q2'] = $parametros['q3'] = $texto;
        }
        if (!empty($filtros['categoria'])) {
            $condiciones[] = 'categoria_id = :categoria';
            $parametros['categoria'] = $filtros['categoria'];
        }
        if (!empty($filtros['tipo'])) {
            $condiciones[] = 'tipo = :tipo';
            $parametros['tipo'] = $filtros['tipo'];
        }
        if (!empty($filtros['desde'])) {
            $condiciones[] = 'fecha_inicio >= :desde';
            $parametros['desde'] = $filtros['desde'] . ' 00:00:00';
        }

        $sql = 'SELECT * FROM v_eventos WHERE ' . implode(' AND ', $condiciones)
             . ' ORDER BY fecha_inicio';

        $stmt = Database::conexion()->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll();
    }

    /** Los próximos eventos visibles, para la página principal. */
    public static function proximos(int $limite = 3): array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT * FROM v_eventos
             WHERE publicado = 1 AND activo = 1 AND fecha_inicio >= NOW()
             ORDER BY fecha_inicio LIMIT :limite'
        );
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Lee y BLOQUEA la fila del evento hasta el COMMIT (usar dentro de una transacción).
     * Si dos personas se inscriben a la vez, la segunda espera aquí a que termine la primera.
     */
    public static function buscarBloqueando(int $id): ?array
    {
        $stmt = Database::conexion()->prepare('SELECT * FROM eventos WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Un evento por id (incluye borradores y desactivados; el controlador decide). */
    public static function buscarPorId(int $id): ?array
    {
        $stmt = Database::conexion()->prepare('SELECT * FROM v_eventos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /* ===================== Administración (RF-09) ===================== */

    /** Columnas que se pueden escribir desde el formulario del administrador. */
    private const CAMPOS = [
        'titulo', 'descripcion', 'tipo', 'categoria_id', 'facilitador', 'lugar', 'modalidad',
        'fecha_inicio', 'fecha_fin', 'fecha_limite_inscripcion', 'cupo', 'imagen', 'publicado',
    ];

    /** Lista para el panel del admin. $estado: '', 'publicados', 'borradores', 'desactivados'. */
    public static function listarAdmin(string $estado = ''): array
    {
        $condicion = match ($estado) {
            'publicados'   => 'WHERE publicado = 1 AND activo = 1',
            'borradores'   => 'WHERE publicado = 0 AND activo = 1',
            'desactivados' => 'WHERE activo = 0',
            default        => '',
        };
        // Cuenta TODAS las inscripciones (también canceladas): si hay alguna, el evento tiene historial
        return Database::conexion()->query(
            "SELECT v.*, (SELECT COUNT(*) FROM inscripciones i WHERE i.evento_id = v.id) AS historial
             FROM v_eventos v $condicion ORDER BY v.fecha_inicio DESC"
        )->fetchAll();
    }

    public static function crear(array $datos): int
    {
        $columnas = implode(', ', self::CAMPOS);
        $marcadores = ':' . implode(', :', self::CAMPOS);
        $pdo = Database::conexion();
        $stmt = $pdo->prepare("INSERT INTO eventos ($columnas) VALUES ($marcadores)");
        $stmt->execute(self::soloCampos($datos));
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $asignaciones = implode(', ', array_map(fn($c) => "$c = :$c", self::CAMPOS));
        $stmt = Database::conexion()->prepare("UPDATE eventos SET $asignaciones WHERE id = :id");
        $stmt->execute(self::soloCampos($datos) + ['id' => $id]);
    }

    public static function cambiarPublicado(int $id, bool $publicado): void
    {
        $stmt = Database::conexion()->prepare('UPDATE eventos SET publicado = ? WHERE id = ?');
        $stmt->execute([(int) $publicado, $id]);
    }

    public static function cambiarActivo(int $id, bool $activo): void
    {
        $stmt = Database::conexion()->prepare('UPDATE eventos SET activo = ? WHERE id = ?');
        $stmt->execute([(int) $activo, $id]);
    }

    /** Número de inscripciones en cualquier estado (si es > 0, no se puede borrar: RN-05). */
    public static function totalInscripciones(int $id): int
    {
        $stmt = Database::conexion()->prepare('SELECT COUNT(*) FROM inscripciones WHERE evento_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function eliminar(int $id): void
    {
        $stmt = Database::conexion()->prepare('DELETE FROM eventos WHERE id = ?');
        $stmt->execute([$id]);
    }

    /** Cifras para el panel de administración. */
    public static function estadisticas(): array
    {
        return Database::conexion()->query(
            "SELECT
               (SELECT COUNT(*) FROM eventos WHERE publicado = 1 AND activo = 1 AND fecha_fin >= NOW()) AS proximos,
               (SELECT COUNT(*) FROM eventos WHERE publicado = 0 AND activo = 1) AS borradores,
               (SELECT COUNT(*) FROM inscripciones WHERE estado = 'inscrito') AS inscripciones,
               (SELECT COUNT(*) FROM usuarios WHERE rol = 'usuario' AND activo = 1) AS usuarios"
        )->fetch();
    }

    /** Deja solo las claves permitidas, en el orden de CAMPOS (protege contra campos extra). */
    private static function soloCampos(array $datos): array
    {
        $resultado = [];
        foreach (self::CAMPOS as $campo) {
            $resultado[$campo] = $datos[$campo] ?? null;
        }
        return $resultado;
    }
}
