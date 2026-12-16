<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {

    exigir_metodo('GET');

    $canciones = obtener_catalogo();

    responder_json([
        'ok' => true,
        'data' => $canciones
    ]);

});
