# Bingo musical por temas y emociones

<p align="center">
  <strong>♫</strong>
</p>

Aplicación web individual para crear y jugar partidas de bingo musical con canciones filtradas por emoción y tema. La lógica de negocio pertenece a PHP; React solo presenta y consume los datos confirmados por el servidor.

## Trabajo realizado en la práctica

Se ha desarrollado una aplicación completa con una interfaz de juego en React y una vista de cartón en PHP/HTML. PHP es responsable de validar las reglas, gestionar las sesiones y confirmar el estado de cada partida.

- **Entorno:** configuración con Docker Compose para Apache/PHP 8.5 y MariaDB 11.4; Vite sirve React durante el desarrollo.
- **Catálogo y filtros:** consulta de canciones activas mediante la API PHP, con filtros por emociones y temas. La aplicación puede usar Supabase como origen del catálogo.
- **Cuentas:** registro, inicio y cierre de sesión; contraseñas protegidas con `password_hash()` y `password_verify()`, sesiones PHP y token CSRF para las acciones privadas.
- **Partidas:** modos Simple (una emoción) y Mix (dos emociones); cartón de nueve canciones distintas y sorteo configurable de 9 a 15 canciones. Mix distribuye cinco canciones de una emoción y cuatro de la otra.
- **Juego:** reproducción de audio, avance del sorteo y marcado de canciones del cartón solo después de que hayan sonado. PHP valida las marcas, detecta líneas horizontales y bingo.
- **Persistencia:** MariaDB guarda usuarios, partidas y una copia de las canciones de cada partida. Se comprueba la versión de la partida para gestionar conflictos y se evita duplicar solicitudes de creación.
- **Historial y permisos:** consulta de partidas guardadas y comprobación de la propiedad al acceder a una partida.
- **Vista PHP:** página PHP/HTML de cartón 3 × 3 que escapa el contenido mostrado.
- **Comprobaciones:** pruebas automatizadas de las reglas del bingo y comprobaciones HTTP de la API. La [documentación de pruebas](docs/pruebas.md) recoge los casos previstos.

La vista PHP del cartón sirve como evidencia de la interfaz PHP/HTML; el flujo de juego con cuentas, partidas persistentes, sorteo y premios está implementado en React y la API PHP.

## Tecnologías

- PHP 8.5 y Apache
- MariaDB 11.4 con PDO
- Supabase para el catálogo activo de canciones
- React 19 y Vite
- Docker Compose

## Requisitos

- Docker Desktop
- Node.js y npm
- Git

## Configuración

1. Copia el ejemplo de variables:

```powershell
Copy-Item .env.example .env
```

2. Edita `.env` y cambia las contraseñas y las credenciales de Supabase.

3. Arranca los servicios:

```powershell
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

4. Comprueba PHP y MariaDB:

```powershell
curl.exe -i http://localhost:8093/api/catalogo.php
docker compose exec web php -m
```

5. Arranca React en otro terminal:

```powershell
cd frontend
npm install
npm run dev -- --port 5174
```

## URLs

- PHP y HTML: `http://localhost:8093`
- Cartón PHP: `http://localhost:8093/php/carton.php`
- API PHP: `http://localhost:8093/api/...`
- React: `http://localhost:5174`

## Comprobaciones rápidas

```powershell
php backend/tests/reglas.php
curl.exe -i http://localhost:8093/api/catalogo.php
curl.exe -i -X POST http://localhost:8093/api/catalogo.php
cd frontend
npm run lint
npm run build
```

## Evidencias de comprobación

Las capturas se conservan en la carpeta [`Capturas`](../Capturas), fuera del código de la aplicación. Se muestra una evidencia por funcionalidad; las imágenes de acceso que dejan visible un correo personal se han omitido.

<details>
  <summary>Servicios Docker en ejecución</summary>

![Servicios Docker levantados](../Capturas/40.png)
</details>

<details>
  <summary>Cartón PHP de nueve canciones</summary>

![Cartón PHP actual](../Capturas/83.png)
</details>

<details>
  <summary>Catálogo JSON: GET correcto y POST no permitido</summary>

![Respuesta HTTP del catálogo](../Capturas/33.png)
</details>

<details>
  <summary>Selección de emoción y tema en React</summary>

![Configuración de partida en React](../Capturas/64.png)
</details>

<details>
  <summary>Sesión iniciada y página principal</summary>

![Página principal con sesión activa](../Capturas/63.png)
</details>

<details>
  <summary>Creación de partida y primer sorteo en Network</summary>

![Creación y sorteo confirmados por PHP](../Capturas/81.png)
</details>

<details>
  <summary>Rechazo de una marca duplicada</summary>

![Respuesta de marca duplicada](../Capturas/55.png)
</details>

<details>
  <summary>Línea completada</summary>

![Premio de línea](../Capturas/66.png)
</details>

<details>
  <summary>Bingo completado</summary>

![Premio de bingo](../Capturas/67.png)
</details>

<details>
  <summary>Historial de partidas</summary>

![Historial de partidas](../Capturas/70.png)
</details>

<details>
  <summary>Cierre de sesión confirmado</summary>

![Respuesta de cierre de sesión](../Capturas/82.png)
</details>

<details>
  <summary>Filtro rechazado por falta de canciones elegibles</summary>

![Validación de disponibilidad insuficiente](../Capturas/80.png)
</details>

No hay en la carpeta una captura concluyente de la prueba de aislamiento entre dos usuarios; debe añadirse cuando se documente ese caso.

## Documentación

- [Arquitectura](docs/arquitectura.md)
- [API](docs/api.md)
- [Pruebas](docs/pruebas.md)

## Seguridad

No se deben subir `.env`, credenciales, cookies, tokens, claves privadas ni archivos de audio sin autorización. El repositorio excluye `.env`, `node_modules`, `dist` y archivos de registro mediante `.gitignore`.
