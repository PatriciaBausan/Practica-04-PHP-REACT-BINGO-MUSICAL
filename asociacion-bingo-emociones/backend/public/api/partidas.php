<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {

    // ==========================================
    // GET: CONSULTAR HISTORIAL DE PARTIDAS
    // ==========================================

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        exigir_metodo('GET');

        $usuarioId = exigir_usuario();

        $partidaId = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($partidaId !== false && $partidaId !== null) {
            $consulta = db()->prepare(
                'SELECT
                    p.id,
                    p.modo,
                    p.emociones,
                    p.temas,
                    p.ronda,
                    p.total_sorteo,
                    p.version,
                    p.estado,
                    p.actualizada_en
                 FROM partidas p
                 WHERE p.id = :id
                   AND p.usuario_id = :usuario_id
                 LIMIT 1'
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

            $consultaCanciones = db()->prepare(
                'SELECT
                    origen_id,
                    titulo,
                    artista,
                    audio_path,
                    tema_slug,
                    emocion_slug,
                    posicion_sorteo,
                    posicion_carton,
                    marcada
                 FROM partida_canciones
                 WHERE partida_id = :partida_id
                 ORDER BY posicion_sorteo'
            );
            $consultaCanciones->execute([
                ':partida_id' => (int) $partida['id'],
            ]);

            $canciones = [];
            foreach ($consultaCanciones->fetchAll() as $cancion) {
                $canciones[] = [
                    'id' => (int) $cancion['origen_id'],
                    'title' => $cancion['titulo'],
                    'artist' => $cancion['artista'],
                    'audio_path' => $cancion['audio_path'],
                    'theme' => $cancion['tema_slug'],
                    'emotion' => $cancion['emocion_slug'],
                    'draw_position' => (int) $cancion['posicion_sorteo'] - 1,
                    'card_position' => $cancion['posicion_carton'] === null
                        ? null
                        : (int) $cancion['posicion_carton'],
                    'marked' => (bool) $cancion['marcada'],
                ];
            }

            responder_json([
                'ok' => true,
                'data' => [
                    'id' => (int) $partida['id'],
                    'mode' => $partida['modo'],
                    'emotions' => json_decode($partida['emociones'], true),
                    'themes' => json_decode($partida['temas'], true),
                    'round' => (int) $partida['ronda'],
                    'total_draw' => (int) $partida['total_sorteo'],
                    'version' => (int) $partida['version'],
                    'status' => $partida['estado'],
                    'updated_at' => $partida['actualizada_en'],
                    'songs' => $canciones,
                ],
            ]);
            return;
        }

        if (array_key_exists('id', $_GET)) {
            throw new ErrorApi(
                'El identificador de la partida no es válido.',
                422,
                'invalid_game_id'
            );
        }

        $consulta = db()->prepare(
            'SELECT
                p.id,
                p.modo,
                p.emociones,
                p.temas,
                p.ronda,
                p.total_sorteo,
                p.version,
                p.estado,
                p.actualizada_en,
                (
                    SELECT COUNT(*)
                    FROM partida_canciones pc
                    WHERE pc.partida_id = p.id
                      AND pc.marcada = TRUE
                ) AS canciones_marcadas
             FROM partidas p
             WHERE p.usuario_id = :usuario_id
             ORDER BY p.id DESC'
        );

        $consulta->execute([
            ':usuario_id' => $usuarioId,
        ]);

        $partidas = $consulta->fetchAll();

        $historial = [];

        foreach ($partidas as $partida) {
            $historial[] = [
                'id' => (int) $partida['id'],
                'mode' => $partida['modo'],
                'emotions' => json_decode(
                    $partida['emociones'],
                    true
                ),
                'themes' => json_decode(
                    $partida['temas'],
                    true
                ),
                'round' => (int) $partida['ronda'],
                'total_draw' => (int) $partida['total_sorteo'],
                'version' => (int) $partida['version'],
                'status' => $partida['estado'],
                'marked_songs' => (int) $partida['canciones_marcadas'],
                'updated_at' => $partida['actualizada_en'],
            ];
        }

        responder_json([
            'ok' => true,
            'data' => [
                'games' => $historial,
                'total' => count($historial),
            ],
        ]);

        return;
    }

    // ==========================================
    // POST: CREAR UNA NUEVA PARTIDA
    // ==========================================

    exigir_metodo('POST');

    $usuarioId = exigir_usuario();
    exigir_csrf();

    $entrada = leer_json();

    $modo = $entrada['mode'] ?? null;
    $emociones = $entrada['emotions'] ?? null;
    $temas = $entrada['themes'] ?? [];
    $totalSorteo = $entrada['total_draw'] ?? 9;
    $requestId = $entrada['request_id'] ?? null;

    if (!is_string($modo)) {
        throw new ErrorApi(
            'El modo de juego no es válido.',
            422,
            'invalid_mode'
        );
    }

    if (!is_array($emociones) || !array_is_list($emociones)) {
        throw new ErrorApi(
            'Las emociones deben ser una lista.',
            422,
            'invalid_emotions'
        );
    }

    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(
            'Los temas deben ser una lista.',
            422,
            'invalid_themes'
        );
    }

    if (!is_int($totalSorteo)) {
        throw new ErrorApi(
            'El tamaño del sorteo debe ser un número entero.',
            422,
            'invalid_draw_size'
        );
    }

    if ($requestId !== null && !is_string($requestId)) {
        throw new ErrorApi(
            'El identificador de solicitud no es válido.',
            422,
            'invalid_request_id'
        );
    }

    try {
        validar_filtros_partida($modo, $emociones, $temas);
    } catch (InvalidArgumentException $e) {
        throw new ErrorApi(
            $e->getMessage(),
            422,
            'invalid_filters'
        );
    }

    if ($totalSorteo < 9 || $totalSorteo > 15) {
        throw new ErrorApi(
            'El sorteo debe tener entre 9 y 15 canciones.',
            422,
            'invalid_draw_size'
        );
    }

    $catalogo = obtener_catalogo();

    $catalogo = array_values(array_filter(
        $catalogo,
        fn(array $cancion): bool =>
            is_string($cancion['audio_path'] ?? null)
            && $cancion['audio_path'] !== ''
    ));

    try {
        $resultado = crear_carton_y_sorteo(
            $catalogo,
            $modo,
            $emociones,
            $temas,
            $totalSorteo
        );
    } catch (DomainException | InvalidArgumentException $e) {
        throw new ErrorApi(
            $e->getMessage(),
            422,
            'game_not_available'
        );
    }

    try {
        $partidaId = guardar_partida(
            db(),
            $usuarioId,
            $modo,
            $emociones,
            $temas,
            $resultado,
            $requestId
        );
    } catch (DomainException | InvalidArgumentException $e) {
        throw new ErrorApi(
            $e->getMessage(),
            422,
            'invalid_game'
        );
    }

    responder_json([
        'ok' => true,
        'data' => [
            'id' => $partidaId,
            'mode' => $modo,
            'emotions' => $emociones,
            'themes' => $temas,
            'round' => 0,
            'total_draw' => $resultado['total_sorteo'],
            'status' => 'en_curso',
            'card' => $resultado['carton'],
            'draw' => $resultado['sorteo']
        ]
    ], 201);
});
