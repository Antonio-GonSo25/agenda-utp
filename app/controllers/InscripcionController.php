<?php
/**
 * Proceso de negocio principal: inscribirse (RF-06), consultar (RF-07)
 * y cancelar (RF-08). Relaciona Usuario, Evento e Inscripcion.
 */
class InscripcionController
{
    /** Horas mínimas antes del inicio para poder cancelar (RN-04). */
    private const HORAS_MINIMAS_CANCELACION = 24;

    /* ===================== RF-06 Inscribirse ===================== */

    public function inscribir(): void
    {
        $eventoId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$eventoId) {
            redirigir('eventos.php');
        }

        // CU-06 flujo 3a: sin sesión -> login -> vuelve aquí por GET -> al detalle
        Auth::requerirLogin();
        if (!es_post()) {
            flash('info', 'Ya iniciaste sesión. Pulsa «Inscribirme» para confirmar tu inscripción.');
            redirigir('evento.php?id=' . $eventoId);
        }
        verificar_csrf();

        if (Auth::esAdmin()) {
            flash('error', 'Las cuentas de administrador no pueden inscribirse en eventos.');
            redirigir('evento.php?id=' . $eventoId);
        }

        $usuarioId = Auth::id();
        $pdo = Database::conexion();

        // TRANSACCIÓN: todo lo que sigue ocurre completo o no ocurre nada
        $pdo->beginTransaction();
        try {
            $evento = Evento::buscarBloqueando($eventoId);           // 1. bloquea el evento
            if (!$evento) {
                $pdo->rollBack();
                redirigir('eventos.php');
            }

            // 2. cupos con el dato más reciente (ya nadie más puede modificarlo)
            $evento['cupos_disponibles'] = $evento['cupo'] - Inscripcion::contarActivasBloqueando($eventoId);

            $existente = Inscripcion::buscarBloqueando($usuarioId, $eventoId);
            $error = null;

            // 3. reglas de negocio
            if ($existente && $existente['estado'] !== 'cancelado') {               // RN-02
                $error = 'Ya estás inscrito en este evento.';
            } else {
                $estado = EventoController::estadoInscripcion($evento);            // RN-01, RN-03
                if ($estado['codigo'] !== 'abierto') {
                    $error = $estado['mensaje'];
                }
            }

            if ($error) {
                $pdo->rollBack();
                flash('error', $error);
                redirigir('evento.php?id=' . $eventoId);
            }

            // 4. guardar: nueva fila o reactivar la cancelada
            if ($existente) {
                Inscripcion::reactivar($existente['id']);
            } else {
                Inscripcion::crear($usuarioId, $eventoId);
            }

            $pdo->commit();                                           // 5. confirmar y liberar bloqueos
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();                                     // ante cualquier fallo, deshacer
            }
            throw $e;
        }

        flash('exito', '¡Listo! Te inscribiste en «' . $evento['titulo'] . '».');
        redirigir('evento.php?id=' . $eventoId);
    }

    /* ===================== RF-07 Mis inscripciones ===================== */

    public function misInscripciones(): void
    {
        Auth::requerirLogin();

        $proximas  = [];
        $historial = [];
        foreach (Inscripcion::delUsuario(Auth::id()) as $fila) {
            $fila['puede_cancelar'] = $this->puedeCancelar($fila);
            $terminado = strtotime($fila['fecha_fin']) < time();

            if ($fila['estado'] === 'inscrito' && !$terminado && $fila['evento_activo']) {
                $proximas[] = $fila;
            } else {
                $historial[] = $fila;
            }
        }

        vista('inscripciones/mis_inscripciones', [
            'titulo'    => 'Mis inscripciones',
            'proximas'  => $proximas,
            'historial' => array_reverse($historial),   // lo más reciente primero
        ]);
    }

    /* ===================== RF-08 Cancelar ===================== */

    public function cancelar(): void
    {
        Auth::requerirLogin();
        if (!es_post()) {
            redirigir('mis-inscripciones.php');
        }
        verificar_csrf();

        $eventoId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $pdo = Database::conexion();

        $pdo->beginTransaction();
        try {
            // Se busca por usuario_id = el de la SESIÓN: nadie puede cancelar
            // la inscripción de otra persona cambiando el id en la URL.
            $inscripcion = $eventoId ? Inscripcion::buscarBloqueando(Auth::id(), $eventoId) : null;
            $evento      = $eventoId ? Evento::buscarPorId($eventoId) : null;

            if (!$inscripcion || !$evento || $inscripcion['estado'] !== 'inscrito') {
                $pdo->rollBack();
                flash('error', 'No se encontró una inscripción activa para cancelar.');
                redirigir('mis-inscripciones.php');
            }

            if (!$this->puedeCancelar(['estado' => 'inscrito'] + $evento)) {      // RN-04
                $pdo->rollBack();
                flash('error', 'Ya no es posible cancelar: faltan menos de '
                    . self::HORAS_MINIMAS_CANCELACION . ' horas para el inicio del evento.');
                redirigir('mis-inscripciones.php');
            }

            Inscripcion::cancelar($inscripcion['id']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        flash('exito', 'Cancelaste tu inscripción en «' . $evento['titulo'] . '». El cupo quedó libre.');
        redirigir('mis-inscripciones.php');
    }

    /** RN-04: solo inscripciones activas y con al menos 24 h antes del inicio. */
    private function puedeCancelar(array $fila): bool
    {
        $limite = strtotime($fila['fecha_inicio']) - self::HORAS_MINIMAS_CANCELACION * 3600;
        return $fila['estado'] === 'inscrito' && time() < $limite;
    }
}
