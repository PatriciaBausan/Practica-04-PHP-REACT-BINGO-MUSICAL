# Arquitectura

React consume exclusivamente la API PHP. PHP valida filtros y reglas, lee el catálogo de Supabase y
persiste usuarios y partidas en MariaDB. Las respuestas se devuelven como JSON.

## Persistencia

- `usuarios`: cuentas y hashes de contraseña.
- `partidas`: propietario, filtros, ronda, tamaño del sorteo, versión y estado.
- `partida_canciones`: copia inmutable de los metadatos usados por la partida.

Las modificaciones de partida usan transacciones y bloqueo de fila. La versión evita cambios concurrentes
y el `request_id` evita duplicados al repetir una creación.
