# Bingo musical por temas y emociones

Proyecto de la práctica RA4 de Desarrollo Web
en Entorno Servidor.

## Tecnologías

- PHP
- React
- Vite
- MariaDB
- Docker
- Supabase

## Descripción

Aplicación de bingo musical en la que cada usuario
puede seleccionar canciones por temas y emociones,
jugar partidas y consultar su historial.

## Arranque

```powershell
cd asociacion-bingo-emociones
Copy-Item .env.example .env
docker compose config --quiet
docker compose up -d --build

cd frontend
npm install
npm run dev -- --port 5174
```

- PHP y MariaDB: `http://localhost:8093`
- React: `http://localhost:5174`

Las contraseñas de MariaDB y las variables de Supabase se configuran únicamente en `.env`.