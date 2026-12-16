<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');

    $usuarioId = exigir_usuario();

    $pdo = db();

    $consulta = $pdo->prepare(
        'SELECT id, email, alias
         FROM usuarios
         WHERE id = :id
         LIMIT 1'
    );

    $consulta->execute([
        ':id' => $usuarioId
    ]);

    $usuario = $consulta->fetch();

    if (!$usuario) {
        cerrar_sesion_segura();

        throw new ErrorApi(
            'La sesión ya no es válida.',
            401,
            'invalid_session'
        );
    }

    responder_json([
        'ok' => true,
        'data' => [
            'id' => (int) $usuario['id'],
            'email' => $usuario['email'],
            'alias' => $usuario['alias'],
            'csrf_token' => generar_csrf()
        ]
    ]);
});
