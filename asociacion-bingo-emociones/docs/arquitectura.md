# Arquitectura

<p align="center"><strong>♫</strong></p>

## Flujo general

```mermaid
flowchart LR
    Browser[React o PHP/HTML]
    API[PHP API]
    Rules[Reglas de juego PHP]
    Supabase[Supabase: catálogo activo]
    MariaDB[MariaDB: usuarios y partidas]

    Browser -->|HTTP y JSON| API
    API --> Rules
    Rules --> Supabase
    API --> MariaDB
```

React no accede directamente a Supabase ni a MariaDB. Todas las decisiones se realizan y confirman en PHP. React presenta el estado recibido y vuelve a consultar la partida ante un conflicto de versión.

## Componentes

- `backend/public/index.php`: página PHP de prueba.
- `backend/public/php/carton.php`: cartón PHP/HTML reutilizable.
- `backend/public/api/`: endpoints JSON de autenticación, catálogo y partidas.
- `backend/lib/juego.php`: filtros, cartón, sorteo, marcas, línea y bingo.
- `backend/lib/catalogo.php`: acceso HTTPS al catálogo activo de Supabase.
- `backend/lib/db.php`: conexión PDO a MariaDB mediante variables de entorno.
- `backend/lib/sesion.php`: sesión y protección CSRF.
- `frontend/src/`: interfaz React y petición centralizada con `frontend/src/lib/api.js`.

## Base de datos

| Tabla | Responsabilidad |
|---|---|
| `usuarios` | Email único, alias y contraseña cifrada con `password_hash()` |
| `partidas` | Propietario, modo, emociones, temas, ronda, sorteo, versión y estado |
| `partida_canciones` | Copia de las canciones y metadatos usados en la partida |

## Decisiones de persistencia

- La creación guarda partida y canciones dentro de una transacción.
- `request_id` identifica una creación repetida y evita duplicados.
- `version` controla cambios concurrentes con respuestas `409`.
- `posicion_carton` conserva una distribución única de 0 a 8.
- `posicion_sorteo` conserva el orden único del sorteo de 1 a 15.
- Las marcas solo se aceptan para canciones ya sorteadas.
- Solo el propietario puede leer o modificar una partida.
