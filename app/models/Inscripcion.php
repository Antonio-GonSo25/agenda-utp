<?php
/**
 * Modelo Inscripcion: acceso a la tabla inscripciones.
 *
 * Los métodos "...Bloqueando" usan SELECT ... FOR UPDATE: deben llamarse
 * DENTRO de una transacción. Bloquean las filas leídas hasta el COMMIT,
 * así dos peticiones simultáneas no pueden leer y modificar lo mismo a la vez.
 */
class Inscripcion
{
    public const ESTADOS = [
        'inscrito'  => 'Inscrito',
        'cancelado' => 'Cancelado',
        'asistio'   => 'Asistió',
    ];

    /** Inscripción de un usuario en un evento (o null si nunca se inscribió). */
    public static function buscar(int $usuarioId, int $eventoId): ?array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT * FROM inscripciones WHERE usuario_id = ? AND evento_id = ?'
        );
        $stmt->execute([$usuarioId, $eventoId]);
        return $stmt->fetch() ?: null;
    }

    public static function buscarBloqueando(int $usuarioId, int $eventoId): ?array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT * FROM inscripciones WHERE usuario_id = ? AND evento_id = ? FOR UPDATE'
        );
        $stmt->execute([$usuarioId, $eventoId]);
        return $stmt->fetch() ?: null;
    }

    /** Cupos ocupados (inscritos + asistieron), leyendo el dato más reciente. */
    public static function contarActivasBloqueando(int $eventoId): int
    {
        $stmt = Database::conexion()->prepare(
            "SELECT COUNT(*) FROM inscripciones
             WHERE evento_id = ? AND estado IN ('inscrito', 'asistio') FOR UPDATE"
        );
        $stmt->execute([$eventoId]);
        return (int) $stmt->fetchColumn();
    }

    public static function crear(int $usuarioId, int $eventoId): void
    {
        $stmt = Database::conexion()->prepare(
            'INSERT INTO inscripciones (usuario_id, evento_id) VALUES (?, ?)'
        );
        $stmt->execute([$usuarioId, $eventoId]);
    }

    /** Vuelve a activar una inscripción cancelada (la fila es única por RN-02). */
    public static function reactivar(int $id): void
    {
        $stmt = Database::conexion()->prepare(
            "UPDATE inscripciones SET estado = 'inscrito', fecha_inscripcion = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    public static function cancelar(int $id): void
    {
        $stmt = Database::conexion()->prepare(
            "UPDATE inscripciones SET estado = 'cancelado' WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    /** Todas las inscripciones de un usuario, con los datos del evento (RF-07). */
    public static function delUsuario(int $usuarioId): array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT i.id, i.estado, i.fecha_inscripcion,
                    e.id AS evento_id, e.titulo, e.fecha_inicio, e.fecha_fin, e.lugar,
                    e.categoria_nombre, e.activo AS evento_activo
             FROM inscripciones i
             JOIN v_eventos e ON e.id = i.evento_id
             WHERE i.usuario_id = ?
             ORDER BY e.fecha_inicio'
        );
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    /* ===================== Administración (RF-11) ===================== */

    /** Inscritos de un evento con los datos del usuario (sin contraseña). */
    public static function delEvento(int $eventoId): array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT i.id, i.estado, i.fecha_inscripcion, u.nombre, u.email, u.facultad
             FROM inscripciones i
             JOIN usuarios u ON u.id = i.usuario_id
             WHERE i.evento_id = ?
             ORDER BY i.estado = \'cancelado\', u.nombre'
        );
        $stmt->execute([$eventoId]);
        return $stmt->fetchAll();
    }

    /**
     * Registra la asistencia: los ids recibidos pasan a 'asistio' y el resto
     * de inscripciones activas del evento vuelven a 'inscrito'.
     * Las canceladas no se tocan. Se ejecuta dentro de una transacción.
     * Devuelve cuántas personas quedaron marcadas como presentes.
     */
    public static function guardarAsistencia(int $eventoId, array $idsAsistieron): int
    {
        $marcadas = 0;
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "UPDATE inscripciones SET estado = 'inscrito'
                 WHERE evento_id = ? AND estado = 'asistio'"
            );
            $stmt->execute([$eventoId]);

            if ($idsAsistieron) {
                // Un marcador ? por cada id: IN (?, ?, ?)
                $marcadores = implode(', ', array_fill(0, count($idsAsistieron), '?'));
                $stmt = $pdo->prepare(
                    "UPDATE inscripciones SET estado = 'asistio'
                     WHERE evento_id = ? AND estado = 'inscrito' AND id IN ($marcadores)"
                );
                $stmt->execute(array_merge([$eventoId], $idsAsistieron));
                $marcadas = $stmt->rowCount();     // filas que realmente cambiaron
            }
            $pdo->commit();
            return $marcadas;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
