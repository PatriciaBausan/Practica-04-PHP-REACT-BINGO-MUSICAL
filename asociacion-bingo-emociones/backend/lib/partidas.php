<?php
declare(strict_types=1);

function guardar_partida(
    PDO $pdo,
    int $usuarioId,
    string $modo,
    array $emociones,
    array $temas,
    array $resultado,
    ?string $requestId = null
): int {
    if ($usuarioId <= 0) {
        throw new InvalidArgumentException(
            'El usuario de la partida no es válido.'
        );
    }

    $carton = $resultado['carton'] ?? null;
    $sorteo = $resultado['sorteo'] ?? null;
    $totalSorteo = $resultado['total_sorteo'] ?? null;

    if (
        !is_array($carton)
        || !is_array($sorteo)
        || !is_int($totalSorteo)
    ) {
        throw new InvalidArgumentException(
            'Los datos de la partida no tienen un formato válido.'
        );
    }

    if (
        count($carton) !== 9
        || count($sorteo) !== $totalSorteo
        || $totalSorteo < 9
        || $totalSorteo > 15
    ) {
        throw new InvalidArgumentException(
            'El cartón o el sorteo no tienen el tamaño correcto.'
        );
    }

    if (
        $requestId !== null
        && !preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $requestId
        )
    ) {
        throw new InvalidArgumentException(
            'El identificador de solicitud no es válido.'
        );
    }

    $idsCarton = [];

    foreach ($carton as $posicion => $cancion) {
        if (
            !is_array($cancion)
            || !isset($cancion['id'])
            || !isset($cancion['posicion_carton'])
            || $cancion['posicion_carton'] !== $posicion
        ) {
            throw new InvalidArgumentException(
                'El cartón contiene una canción incorrecta.'
            );
        }

        $idsCarton[] = (int) $cancion['id'];
    }

    if (count(array_unique($idsCarton)) !== 9) {
        throw new InvalidArgumentException(
            'El cartón no puede contener canciones repetidas.'
        );
    }

    $idsSorteo = [];

    foreach ($sorteo as $posicion => $cancion) {
        if (
            !is_array($cancion)
            || !isset($cancion['id'])
            || !isset($cancion['posicion_sorteo'])
            || $cancion['posicion_sorteo'] !== $posicion
        ) {
            throw new InvalidArgumentException(
                'El sorteo contiene una canción incorrecta.'
            );
        }

        $idsSorteo[] = (int) $cancion['id'];
    }

    if (count(array_unique($idsSorteo)) !== $totalSorteo) {
        throw new InvalidArgumentException(
            'El sorteo no puede contener canciones repetidas.'
        );
    }

    foreach ($idsCarton as $id) {
        if (!in_array($id, $idsSorteo, true)) {
            throw new InvalidArgumentException(
                'Todas las canciones del cartón deben estar en el sorteo.'
            );
        }
    }

    $pdo->beginTransaction();

    try {
        if ($requestId !== null) {
            $consultaExistente = $pdo->prepare(
                'SELECT id
                 FROM partidas
                 WHERE usuario_id = :usuario_id
                   AND request_id = :request_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $consultaExistente->execute([
                ':usuario_id' => $usuarioId,
                ':request_id' => $requestId,
            ]);

            $existente = $consultaExistente->fetch();

            if ($existente) {
                $pdo->commit();
                return (int) $existente['id'];
            }
        }

        $consultaPartida = $pdo->prepare(
            'INSERT INTO partidas (
                usuario_id,
                modo,
                emociones,
                temas,
                total_sorteo,
                request_id
            ) VALUES (
                :usuario_id,
                :modo,
                :emociones,
                :temas,
                :total_sorteo,
                :request_id
            )'
        );

        $consultaPartida->execute([
            ':usuario_id' => $usuarioId,
            ':modo' => $modo,
            ':emociones' => json_encode(
                $emociones,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
            ':temas' => json_encode(
                $temas,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
            ':total_sorteo' => $totalSorteo,
            ':request_id' => $requestId,
        ]);

        $partidaId = (int) $pdo->lastInsertId();

        $consultaCancion = $pdo->prepare(
            'INSERT INTO partida_canciones (
                partida_id,
                origen_id,
                titulo,
                artista,
                audio_path,
                tema_slug,
                emocion_slug,
                posicion_sorteo,
                posicion_carton,
                marcada
            ) VALUES (
                :partida_id,
                :origen_id,
                :titulo,
                :artista,
                :audio_path,
                :tema_slug,
                :emocion_slug,
                :posicion_sorteo,
                :posicion_carton,
                FALSE
            )'
        );

        foreach ($sorteo as $cancion) {
            if (
                !isset(
                    $cancion['id'],
                    $cancion['title'],
                    $cancion['artist'],
                    $cancion['audio_path'],
                    $cancion['theme_slug'],
                    $cancion['emotion_slug'],
                    $cancion['posicion_sorteo']
                )
                || !is_string($cancion['audio_path'])
                || $cancion['audio_path'] === ''
            ) {
                throw new InvalidArgumentException(
                    'Una canción del sorteo tiene datos incompletos.'
                );
            }

            $posicionCarton = $cancion['posicion_carton'] ?? null;

            $consultaCancion->execute([
                ':partida_id' => $partidaId,
                ':origen_id' => (int) $cancion['id'],
                ':titulo' => $cancion['title'],
                ':artista' => $cancion['artist'],
                ':audio_path' => $cancion['audio_path'],
                ':tema_slug' => $cancion['theme_slug'],
                ':emocion_slug' => $cancion['emotion_slug'],
                ':posicion_sorteo' => $cancion['posicion_sorteo'] + 1,
                ':posicion_carton' => $posicionCarton,
            ]);
        }

        $pdo->commit();

        return $partidaId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/**
 * Avanza una partida y devuelve la siguiente canción del sorteo.
 */
function avanzar_partida(
    PDO $pdo,
    int $usuarioId,
    int $partidaId,
    int $versionEsperada
): array {
    if ($usuarioId <= 0 || $partidaId <= 0 || $versionEsperada < 1) {
        throw new InvalidArgumentException(
            'Los datos para avanzar la partida no son válidos.'
        );
    }

    $pdo->beginTransaction();

    try {
        // Bloquear la partida para evitar avances simultáneos.
        $consulta = $pdo->prepare(
            'SELECT id, ronda, total_sorteo, version, estado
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
                'La partida ha cambiado. Actualiza los datos antes de continuar.',
                409,
                'stale_version'
            );
        }
        if ($partida['estado'] === 'bingo') {
            throw new ErrorApi(
        'Esta partida ya ha finalizado.',
        409,
        'game_finished'
    );
}

        $rondaActual = (int) $partida['ronda'];
        $totalSorteo = (int) $partida['total_sorteo'];
        $nuevaRonda = $rondaActual + 1;

        if ($nuevaRonda > $totalSorteo) {
            throw new ErrorApi(
                'Ya se han reproducido todas las canciones.',
                409,
                'draw_finished'
            );
        }

        // Las posiciones de la base de datos empiezan en 1.
        $consultaCancion = $pdo->prepare(
            'SELECT
                id,
                origen_id,
                titulo,
                artista,
                audio_path,
                tema_slug,
                emocion_slug,
                posicion_sorteo
             FROM partida_canciones
             WHERE partida_id = :partida_id
               AND posicion_sorteo = :posicion_sorteo
             LIMIT 1'
        );

        $consultaCancion->execute([
            ':partida_id' => $partidaId,
            ':posicion_sorteo' => $nuevaRonda,
        ]);

        $cancion = $consultaCancion->fetch();

        if (!$cancion) {
            throw new RuntimeException(
                'No se ha encontrado la siguiente canción del sorteo.'
            );
        }

        // Actualizar ronda y versión de la partida.
        $actualizar = $pdo->prepare(
            'UPDATE partidas
             SET ronda = :ronda,
                 version = version + 1,
                 actualizada_en = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $actualizar->execute([
            ':ronda' => $nuevaRonda,
            ':id' => $partidaId,
        ]);

        $nuevaVersion = (int) $partida['version'] + 1;

        $pdo->commit();

        return [
            'partida_id' => $partidaId,
            'round' => $nuevaRonda,
            'total_draw' => $totalSorteo,
            'version' => $nuevaVersion,
            'song' => [
                'id' => (int) $cancion['id'],
                'origin_id' => (int) $cancion['origen_id'],
                'title' => $cancion['titulo'],
                'artist' => $cancion['artista'],
                'audio_path' => $cancion['audio_path'],
                'theme' => $cancion['tema_slug'],
                'emotion' => $cancion['emocion_slug'],
            ],
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}
