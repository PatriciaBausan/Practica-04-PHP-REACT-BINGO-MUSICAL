<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

require_once __DIR__ . '/../../lib/juego.php';
require_once __DIR__ . '/../../lib/marcas.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $usuarioId = exigir_usuario();
    exigir_csrf();

    $entrada = leer_json();

    $partidaId = $entrada['game_id'] ?? null;
    $cancionId = $entrada['song_id'] ?? null;
    $version = $entrada['version'] ?? null;

    if (!is_int($partidaId) || $partidaId <= 0) {
        throw new ErrorApi(
            'El identificador de la partida no es válido.',
            422,
            'invalid_game_id'
        );
    }

    if (!is_int($cancionId) || $cancionId <= 0) {
        throw new ErrorApi(
            'El identificador de la canción no es válido.',
            422,
            'invalid_song_id'
        );
    }

    if (!is_int($version) || $version < 1) {
        throw new ErrorApi(
            'La versión de la partida no es válida.',
            422,
            'invalid_version'
        );
    }

    $resultado = marcar_cancion(
        db(),
        $usuarioId,
        $partidaId,
        $cancionId,
        $version
    );

    responder_json([
        'ok' => true,
        'data' => $resultado
    ]);
});
