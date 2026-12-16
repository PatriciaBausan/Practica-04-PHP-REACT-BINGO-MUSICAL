<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    exigir_usuario();
    exigir_csrf();

    cerrar_sesion_segura();

    responder_json([
        'ok' => true,
        'message' => 'Sesión cerrada correctamente.'
    ]);
});
