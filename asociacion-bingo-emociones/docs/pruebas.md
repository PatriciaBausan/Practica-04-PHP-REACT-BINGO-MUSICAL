# Pruebas

<p align="center"><strong>♫</strong></p>

## Pruebas automáticas

Ejecuta las reglas de negocio sin React ni base de datos:

```powershell
php backend/tests/reglas.php
```

## Matriz de comprobación

| Caso | Resultado esperado |
|---|---|
| Solo existen 8 canciones elegibles | No se crea la partida |
| Mix con 4 calma y 10 energía | Se rechaza por insuficiencia de calma |
| Marcar antes de que salga la canción | Se rechaza |
| Marcar una casilla repetida | Se rechaza |
| Marcas 0, 1 y 2 en una fila | Detecta línea horizontal |
| Marcas 0, 4 y 8 | No detecta línea |
| Las 9 casillas válidas están marcadas | Detecta bingo y finaliza |
| Canción con `active=false` | No aparece en el catálogo |
| Dos usuarios sobre una misma partida | Solo el propietario puede leerla |
| Creación repetida con el mismo `request_id` | No crea una partida duplicada |

## Comprobaciones HTTP

```powershell
curl.exe -i http://localhost:8093/api/catalogo.php
curl.exe -i -X POST http://localhost:8093/api/catalogo.php
curl.exe -i -X POST http://localhost:8093/api/disponibilidad.php `
  -H "Content-Type: application/json" `
  -d '{"emotion":"calma","themes":[]}'
```

Comprueba status, `Content-Type`, `Payload`, `Response`, método y carga útil. No deben aparecer HTML, `var_dump` ni claves privadas dentro de las respuestas JSON.

## Comprobación funcional final

1. Arrancar Docker y React.
2. Abrir el cartón PHP y comprobar el título seguro.
3. Consultar el catálogo activo en Network.
4. Probar una emoción válida y otra desconocida.
5. Registrar dos cuentas ficticias.
6. Crear una partida simple y una partida mix.
7. Avanzar el sorteo y marcar solo canciones presentes en el cartón y ya sorteadas.
8. Comprobar línea y bingo desde la respuesta PHP.
9. Repetir una marca y comprobar el rechazo.
10. Cerrar sesión y comprobar `401` en una ruta privada.
11. Acceder a una partida ajena y comprobar `404`.
12. Abrir una partida del historial tras cerrar y volver a iniciar sesión.

## Evidencias

<p align="center"><strong>♫</strong></p>

La [galería de capturas del README](../README.md#evidencias-de-comprobacion) contiene las evidencias disponibles en `Capturas`, clasificadas por funcionalidad. No se repiten aquí las imágenes. Falta una captura que demuestre el aislamiento entre dos usuarios.
