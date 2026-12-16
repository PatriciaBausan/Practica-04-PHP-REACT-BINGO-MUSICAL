<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {

    exigir_metodo('POST');

    $entrada = leer_json();

    $emocion = $entrada['emotion'] ?? null;

    if (!es_emocion_valida($emocion)) {
        throw new ErrorApi(
            'Emoción no permitida',
            422,
            'invalid_emotion'
        );
    }

    $temas = $entrada['themes'] ?? [];

    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(
            'Los temas deben ser una lista',
            422,
            'invalid_theme'
        );
    }

    foreach ($temas as $tema) {
        if (!es_tema_valido($tema)) {
            throw new ErrorApi(
                'Tema no permitido',
                422,
                'invalid_theme'
            );
        }
    }

    responder_json([
        'ok' => true,
        'data' => [
            'emotion' => $emocion,
            'themes' => array_values(array_unique($temas))
        ]
    ]);
});
