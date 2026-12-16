# API

<p align="center"><strong>♫</strong></p>

Todas las respuestas usan el contrato:

```json
{ "ok": true, "data": {} }
```

```json
{ "ok": false, "error": { "code": "CODIGO", "message": "Descripcion" } }
```

## Catalogo y disponibilidad

| Metodo | Ruta | Resultado |
|---|---|---|
| `GET` | `/api/catalogo.php` | Lista canciones activas; `200` |
| `POST` | `/api/disponibilidad.php` | Valida emocion y temas sin escribir; `200` o `422` |

Ejemplo de disponibilidad:

```json
{
  "emotion": "calma",
  "themes": ["naturaleza"]
}
```

## Sesion

| Metodo | Ruta | Resultado |
|---|---|---|
| `POST` | `/api/register.php` o `/api/registro.php` | Registra una cuenta; `201` o `422` |
| `POST` | `/api/login.php` | Abre sesion; `200` o `401` |
| `GET` | `/api/session.php` o `/api/sesion.php` | Devuelve cuenta publica y token CSRF |
| `POST` | `/api/logout.php` | Cierra sesion y elimina la cookie |

Las rutas privadas necesitan la cookie de sesion PHP. Las acciones privadas con `POST` necesitan:

```http
X-CSRF-Token: token-obtenido-en-login-o-sesion
```

## Partidas

| Metodo | Ruta | Resultado |
|---|---|---|
| `POST` | `/api/partidas/crear.php` | Crea partida; `201`, `422` o `401` |
| `GET` | `/api/partidas/listar.php` | Devuelve el historial; `200` o `401` |
| `GET` | `/api/partidas/leer.php?id=ID` | Lee una partida propia; `200`, `401` o `404` |
| `POST` | `/api/partidas/avanzar.php` | Avanza el sorteo; `200`, `409` o `422` |
| `POST` | `/api/partidas/marcar.php` | Marca una casilla; `200`, `409` o `422` |

Tambien existen rutas de compatibilidad: `/api/partidas.php`, `/api/avanzar-partida.php` y `/api/marcar-cancion.php`.

Ejemplo de creación:

```json
{
  "mode": "simple",
  "emotions": ["calma"],
  "themes": [],
  "request_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

Los códigos `409` indican conflicto de versión o estado. React debe volver a consultar la partida antes de mostrar el estado nuevo.
