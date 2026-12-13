# API

Todas las respuestas tienen `{ "ok": true, "data": ... }` o
`{ "ok": false, "error": { "code": "...", "message": "..." } }`.

- `GET /api/catalogo.php`: catálogo activo.
- `POST /api/disponibilidad.php`: valida emoción y temas.
- `POST /api/registro.php`: registra una cuenta.
- `POST /api/login.php`: abre sesión.
- `GET /api/sesion.php`: devuelve la cuenta y el token CSRF.
- `POST /api/logout.php`: cierra sesión.
- `GET /api/partidas.php`: historial del usuario.
- `GET /api/partidas.php?id=ID`: lee una partida propia.
- `POST /api/partidas.php`: crea una partida.
- `POST /api/avanzar-partida.php`: avanza el sorteo.
- `POST /api/marcar-cancion.php`: marca una casilla.

Las rutas privadas necesitan cookie de sesión. Las acciones POST privadas requieren la cabecera
`X-CSRF-Token` con el token obtenido de login o sesión.
