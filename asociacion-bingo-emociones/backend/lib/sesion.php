<?php
declare(strict_types=1);

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent()) {
        throw new RuntimeException(
            'No se puede iniciar la sesión porque ya se han enviado cabeceras.'
        );
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $https = (
        !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function usuario_actual_id(): ?int
{
    iniciar_sesion_segura();

    $usuarioId = $_SESSION['usuario_id'] ?? null;

    if (!is_int($usuarioId) || $usuarioId <= 0) {
        return null;
    }

    return $usuarioId;
}

function exigir_usuario(): int
{
    $usuarioId = usuario_actual_id();

    if ($usuarioId === null) {
        throw new ErrorApi(
            'Debes iniciar sesión para realizar esta acción.',
            401,
            'unauthenticated'
        );
    }

    return $usuarioId;
}

function generar_csrf(): string
{
    iniciar_sesion_segura();

    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function exigir_csrf(): void
{
    iniciar_sesion_segura();

    $tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $tokenSesion = $_SESSION['csrf_token'] ?? null;

    if (
        !is_string($tokenRecibido)
        || !is_string($tokenSesion)
        || !hash_equals($tokenSesion, $tokenRecibido)
    ) {
        throw new ErrorApi(
            'La protección CSRF no es válida.',
            403,
            'invalid_csrf'
        );
    }
}

function regenerar_sesion(): void
{
    iniciar_sesion_segura();

    if (!session_regenerate_id(true)) {
        throw new RuntimeException(
            'No se ha podido renovar la sesión.'
        );
    }
}


function cerrar_sesion_segura(): void
{
    iniciar_sesion_segura();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parametros['path'],
            'domain' => $parametros['domain'],
            'secure' => $parametros['secure'],
            'httponly' => $parametros['httponly'],
            'samesite' => $parametros['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}
