<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $entrada = leer_json();

    $email = $entrada['email'] ?? null;
    $password = $entrada['password'] ?? null;

    if (
        !is_string($email)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254
    ) {
        throw new ErrorApi(
            'El correo electrónico no es válido.',
            422,
            'invalid_email'
        );
    }

    if (
        !is_string($password)
        || $password === ''
        || strlen($password) > 72
    ) {
        throw new ErrorApi(
            'Debes introducir una contraseña válida.',
            422,
            'invalid_password'
        );
    }

    $email = mb_strtolower(trim($email));

    $pdo = db();

    $consulta = $pdo->prepare(
        'SELECT id, email, alias, password_hash
         FROM usuarios
         WHERE email = :email
         LIMIT 1'
    );

    $consulta->execute([
        ':email' => $email
    ]);

    $usuario = $consulta->fetch();

    if (
        !$usuario
        || !password_verify($password, $usuario['password_hash'])
    ) {
        throw new ErrorApi(
            'El correo o la contraseña son incorrectos.',
            401,
            'invalid_credentials'
        );
    }

    regenerar_sesion();

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $csrfToken = generar_csrf();

    responder_json([
        'ok' => true,
        'data' => [
            'id' => (int) $usuario['id'],
            'email' => $usuario['email'],
            'alias' => $usuario['alias'],
            'csrf_token' => $csrfToken
        ]
    ]);
});
