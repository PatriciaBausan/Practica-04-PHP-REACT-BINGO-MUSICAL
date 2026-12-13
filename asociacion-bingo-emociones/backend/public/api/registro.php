<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $entrada = leer_json();

    $email = $entrada['email'] ?? null;
    $alias = $entrada['alias'] ?? null;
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
        !is_string($alias)
        || trim($alias) === ''
        || mb_strlen(trim($alias)) > 30
    ) {
        throw new ErrorApi(
            'El alias debe tener entre 1 y 30 caracteres.',
            422,
            'invalid_alias'
        );
    }

    if (
        !is_string($password)
        || strlen($password) < 8
        || strlen($password) > 72
    ) {
        throw new ErrorApi(
            'La contraseña debe tener entre 8 y 72 caracteres.',
            422,
            'invalid_password'
        );
    }

    $email = mb_strtolower(trim($email));
    $alias = trim($alias);

    $pdo = db();

    $consulta = $pdo->prepare(
        'SELECT id FROM usuarios WHERE email = :email LIMIT 1'
    );

    $consulta->execute([
        ':email' => $email
    ]);

    if ($consulta->fetch()) {
        throw new ErrorApi(
            'Ya existe una cuenta con ese correo electrónico.',
            409,
            'email_already_registered'
        );
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        throw new RuntimeException(
            'No se ha podido proteger la contraseña.'
        );
    }

    try {
        $consulta = $pdo->prepare(
            'INSERT INTO usuarios (email, alias, password_hash)
             VALUES (:email, :alias, :password_hash)'
        );

        $consulta->execute([
            ':email' => $email,
            ':alias' => $alias,
            ':password_hash' => $passwordHash
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new ErrorApi(
                'Ya existe una cuenta con ese correo electrónico.',
                409,
                'email_already_registered'
            );
        }

        throw $e;
    }

    $usuarioId = (int) $pdo->lastInsertId();

    regenerar_sesion();

    $_SESSION['usuario_id'] = $usuarioId;

    responder_json([
        'ok' => true,
        'data' => [
            'id' => $usuarioId,
            'email' => $email,
            'alias' => $alias
        ]
    ], 201);
});
