<?php
declare(strict_types=1);

function marcar_cancion(
    PDO $pdo,
    int $usuarioId,
    int $partidaId,
    int $cancionId,
    int $versionEsperada
): array {
    if (
        $usuarioId <= 0
        || $partidaId <= 0
        || $cancionId <= 0
        || $versionEsperada < 1
    ) {
        throw new InvalidArgumentException(
            'Los datos para marcar la canción no son válidos.'
        );
    }

    $pdo->beginTransaction();

    try {
        
        $consulta = $pdo->prepare(
            'SELECT id, ronda, version, estado
             FROM partidas
             WHERE id = :id
               AND usuario_id = :usuario_id
             FOR UPDATE'
        );

        $consulta->execute([
            ':id' => $partidaId,
            ':usuario_id' => $usuarioId,
        ]);

        $partida = $consulta->fetch();

        if (!$partida) {
            throw new ErrorApi(
                'La partida no existe.',
                404,
                'game_not_found'
            );
        }

        if ((int) $partida['version'] !== $versionEsperada) {
            throw new ErrorApi(
                'La partida ha cambiado. Actualiza los datos.',
                409,
                'stale_version'
            );
        }

        if ($partida['estado'] === 'bingo') {
            throw new ErrorApi(
                'La partida ya ha terminado.',
                409,
                'game_finished'
            );
        }

        $rondaActual = (int) $partida['ronda'];

        if ($rondaActual === 0) {
            throw new ErrorApi(
                'Todavía no ha sonado ninguna canción.',
                422,
                'no_song_played'
            );
        }

        $consultaCanciones = $pdo->prepare(
            'SELECT
                id,
                origen_id,
                posicion_sorteo,
                posicion_carton,
                marcada
             FROM partida_canciones
             WHERE partida_id = :partida_id'
        );

        $consultaCanciones->execute([
            ':partida_id' => $partidaId,
        ]);

        $canciones = $consultaCanciones->fetchAll();

        $cancionesReglas = [];

        foreach ($canciones as $cancion) {
            $cancionesReglas[] = [
                'id' => (int) $cancion['origen_id'],
                'posicion_sorteo' =>
                    (int) $cancion['posicion_sorteo'] - 1,
                'posicion_carton' =>
                    $cancion['posicion_carton'] === null
                        ? null
                        : (int) $cancion['posicion_carton'],
                'marcada' => (bool) $cancion['marcada'],
            ];
        }

        try {
            validar_marca(
                $cancionId,
                $cancionesReglas,
                $rondaActual
            );
        } catch (DomainException $e) {
            throw new ErrorApi(
                $e->getMessage(),
                422,
                'invalid_mark'
            );
        }

        $actualizarCancion = $pdo->prepare(
            'UPDATE partida_canciones
             SET marcada = TRUE
             WHERE origen_id = :cancion_id
               AND partida_id = :partida_id'
        );

        $actualizarCancion->execute([
            ':cancion_id' => $cancionId,
            ':partida_id' => $partidaId,
        ]);

        $posicionesMarcadas = [];

        foreach ($cancionesReglas as $cancion) {
            if ($cancion['marcada']) {
                $posicionesMarcadas[] = $cancion['posicion_carton'];
            }
        }

        foreach ($cancionesReglas as $cancion) {
            if ($cancion['id'] === $cancionId) {
                $posicionesMarcadas[] = $cancion['posicion_carton'];
                break;
            }
        }

        $hayLinea = detectar_linea($posicionesMarcadas);
        $hayBingo = detectar_bingo($posicionesMarcadas);

        $nuevoEstado = $hayBingo
            ? 'bingo'
            : ($hayLinea ? 'linea' : 'en_curso');

        $actualizarPartida = $pdo->prepare(
            'UPDATE partidas
             SET estado = :estado,
                 version = version + 1,
                 actualizada_en = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $actualizarPartida->execute([
            ':estado' => $nuevoEstado,
            ':id' => $partidaId,
        ]);

        $nuevaVersion = (int) $partida['version'] + 1;

        $pdo->commit();

        return [
            'game_id' => $partidaId,
            'song_id' => $cancionId,
            'marked' => true,
            'line' => $hayLinea,
            'bingo' => $hayBingo,
            'status' => $nuevoEstado,
            'version' => $nuevaVersion,
            'marked_positions' => array_values(
                array_unique($posicionesMarcadas)
            ),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}
