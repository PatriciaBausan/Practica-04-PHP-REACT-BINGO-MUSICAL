# Pruebas

Ejecutar las pruebas locales de reglas:

```powershell
php backend/tests/reglas.php
```

Casos cubiertos: modos simple y mix, filtros válidos e inválidos, cantidades insuficientes, tamaños
de sorteo, canciones únicas, marcas prematuras y repetidas, línea y bingo.

Comprobaciones manuales finales:

1. Arrancar Docker y React.
2. Registrar o iniciar sesión.
3. Crear una partida simple y otra mix.
4. Avanzar el sorteo y marcar solo canciones ya reproducidas.
5. Comprobar línea y bingo desde la respuesta PHP.
6. Cerrar sesión y verificar una respuesta 401.
7. Abrir una partida ajena y verificar una respuesta 404.
