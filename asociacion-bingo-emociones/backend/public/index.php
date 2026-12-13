<?php
declare(strict_types=1);

// Si ves este saludo, Apache ejecuta PHP.
$ahora = date('H:i:s');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Bingo musical · servidor</title>
</head>
<body>
  <h1>¡Hola desde PHP <?= PHP_VERSION ?>!</h1>
  <p>Hora del contenedor: <?= $ahora ?></p>
</body>
</html>
