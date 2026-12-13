<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $usuarioId = exigir_usuario();

    $entrada = leer_json();

    $modo = $entrada['mode'] ?? null;
    $emociones = $entrada['emotions'] ?? null;
    $temas = $entrada['themes'] ?? [];
    $totalSorteo = $entrada['total_draw'] ?? 9;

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
            $resultado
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
