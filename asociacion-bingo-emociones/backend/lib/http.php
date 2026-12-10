<?php
declare(strict_types=1);

class ErrorApi extends RuntimeException
{
    private int $status;
    private string $errorCode;

    public function __construct(
        string $mensaje,
        int $status,
        string $errorCode = 'api_error'
    ) {
        parent::__construct($mensaje);
        $this->status = $status;
        $this->errorCode = $errorCode;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}

function responder_json(array $datos, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

function responder_error(
    string $mensaje,
    int $status,
    string $codigo = 'api_error'
): void {
    responder_json([
        'ok' => false,
        'error' => [
            'code' => $codigo,
            'message' => $mensaje
        ]
    ], $status);
}

function exigir_metodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        header('Allow: ' . $metodo);

        throw new ErrorApi(
            'Método no permitido',
            405,
            'method_not_allowed'
        );
    }
}

function leer_json(): array
{
    $contenido = file_get_contents('php://input');
    $datos = json_decode($contenido, true);

    if (!is_array($datos)) {
        throw new ErrorApi(
            'JSON no válido',
            400,
            'invalid_json'
        );
    }

    return $datos;
}

function ejecutar_api(callable $accion): void
{
    try {
        $accion();
    } catch (ErrorApi $e) {
        responder_error(
            $e->getMessage(),
            $e->getStatus(),
            $e->getErrorCode()
        );
    } catch (Throwable $e) {
        error_log($e->getMessage());

        responder_error(
            'Error interno del servidor',
            500,
            'internal_server_error'
        );
    }
}
