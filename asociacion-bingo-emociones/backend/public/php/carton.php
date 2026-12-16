<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/canciones_prueba.php';

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

$canciones = array_slice(canciones_prueba(), 0, 9);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cartón de Bingo Musical</title>

</head>

<body>

    <h1>¡Bingo Musical!</h1>
    <p>Este es tu cartón de 9 canciones.</p>

    <div class="carton">

        <?php
        foreach ($canciones as $cancion) {
            echo '<div class="casilla">';
            echo '<strong>' . escapar($cancion['title']) . '</strong>';
            echo '<small>' . escapar((string) ($cancion['artist'] ?? 'Artista desconocido')) . '</small>';
            echo '</div>';
        }
        ?>

    </div>

</body>

</html>
  <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3eaff;
            margin: 0;
            padding: 30px;
            text-align: center;
        }

        h1 {
            color: #582c83;
        }

        .carton {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            max-width: 750px;
            margin: 30px auto;
        }

        .casilla {
            background-color: white;
            border: 2px solid #8e5bc2;
            border-radius: 12px;
            padding: 25px 10px;
            min-height: 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 10px;
        }

        .casilla strong {
            color: #582c83;
            font-size: 16px;
        }

        .casilla small {
            color: #777;
        }
    </style>