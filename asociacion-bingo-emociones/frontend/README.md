# Frontend React

<p align="center"><strong>♫</strong></p>

Interfaz React creada con Vite para el bingo musical. Las peticiones HTTP se centralizan en `src/lib/api.js` y el proxy de desarrollo redirige `/api` hacia PHP en `http://localhost:8093`.

## Arranque

```powershell
npm install
npm run dev -- --port 5174
```

El frontend estará disponible en `http://localhost:5174`.

## Comprobaciones

```powershell
npm run lint
npm run build
```

## Responsabilidades

- Consultar el catálogo activo desde PHP.
- Mostrar carga, datos y errores del servidor.
- Enviar emociones y temas mediante formularios controlados.
- Mostrar partidas, rondas, marcas, línea y bingo confirmados por PHP.
- Consultar de nuevo una partida ante una respuesta `409`.
- Mantener cookies de sesión y enviar el token CSRF a las acciones privadas.

React no calcula premios ni modifica la partida sin una respuesta confirmada por PHP.
