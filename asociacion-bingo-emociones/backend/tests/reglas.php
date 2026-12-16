<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/emociones.php';
require_once __DIR__ . '/../lib/juego.php';

$correctas = 0;
$fallidas = 0;

function comprobar(string $nombre, callable $prueba): void
{
    global $correctas, $fallidas;

    try {
        $resultado = $prueba();

        if ($resultado === true) {
            echo "[OK] $nombre\n";
            $correctas++;
        } else {
            echo "[ERROR] $nombre\n";
            $fallidas++;
        }
    } catch (Throwable $e) {
        echo "[ERROR] $nombre: {$e->getMessage()}\n";
        $fallidas++;
    }
}

function comprobar_error(callable $prueba): bool
{
    try {
        $prueba();
        return false;
    } catch (Throwable $e) {
        return true;
    }
}

$catalogo = [];

for ($i = 1; $i <= 20; $i++) {
    $catalogo[] = [
        'id' => $i,
        'title' => "Canción $i",
        'artist' => "Artista $i",
        'audio_path' => "/audio/cancion-$i.mp3",
        'emotion_slug' => 'calma',
        'theme_slug' => $i % 2 === 0 ? 'pop' : 'cine'
    ];
}

$catalogoMix = [];

for ($i = 1; $i <= 20; $i++) {
    $catalogoMix[] = [
        'id' => $i,
        'title' => "Canción $i",
        'artist' => "Artista $i",
        'audio_path' => "/audio/cancion-$i.mp3",
        'emotion_slug' => $i <= 10 ? 'calma' : 'energia',
        'theme_slug' => $i % 2 === 0 ? 'pop' : 'cine'
    ];
}

echo "===== PRUEBAS DE REGLAS DEL BINGO =====\n\n";

comprobar(
    'Aceptar modo simple con una emoción',
    function (): bool {
        validar_filtros_partida('simple', ['calma']);
        return true;
    }
);

comprobar(
    'Rechazar modo simple con dos emociones',
    fn(): bool => comprobar_error(
        fn() => validar_filtros_partida('simple', ['calma', 'energia'])
    )
);

comprobar(
    'Rechazar una emoción inventada',
    fn(): bool => comprobar_error(
        fn() => validar_filtros_partida('simple', ['inventada'])
    )
);

comprobar(
    'Rechazar dos emociones iguales en modo mix',
    fn(): bool => comprobar_error(
        fn() => validar_filtros_partida('mix', ['calma', 'calma'])
    )
);

comprobar(
    'Rechazar un tema inventado',
    fn(): bool => comprobar_error(
        fn() => validar_filtros_partida('simple', ['calma'], ['inventado'])
    )
);


comprobar(
    'Rechazar una partida con solo 8 canciones',
    fn(): bool => comprobar_error(
        fn() => validar_canciones_disponibles(
            array_slice($catalogo, 0, 8),
            'simple',
            ['calma']
        )
    )
);

$catalogoMixInsuficiente = [];

for ($i = 1; $i <= 14; $i++) {
    $catalogoMixInsuficiente[] = [
        'id' => $i,
        'emotion_slug' => $i <= 4 ? 'calma' : 'energia'
    ];
}

comprobar(
    'Rechazar mix con solo 4 canciones de la primera emoción',
    fn(): bool => comprobar_error(
        fn() => validar_canciones_disponibles(
            $catalogoMixInsuficiente,
            'mix',
            ['calma', 'energia']
        )
    )
);


comprobar(
    'Crear un cartón de 9 canciones',
    function () use ($catalogo): bool {
        $partida = crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            9
        );

        return count($partida['carton']) === 9;
    }
);

comprobar(
    'Crear un sorteo de 15 canciones',
    function () use ($catalogo): bool {
        $partida = crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            15
        );

        return count($partida['sorteo']) === 15;
    }
);

comprobar(
    'Rechazar un sorteo de menos de 9 canciones',
    fn(): bool => comprobar_error(
        fn() => crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            8
        )
    )
);

comprobar(
    'Rechazar un sorteo de más de 15 canciones',
    fn(): bool => comprobar_error(
        fn() => crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            16
        )
    )
);

comprobar(
    'El sorteo contiene todas las canciones del cartón',
    function () use ($catalogo): bool {
        $partida = crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            15
        );

        $idsCarton = array_column($partida['carton'], 'id');
        $idsSorteo = array_column($partida['sorteo'], 'id');

        return count(array_diff($idsCarton, $idsSorteo)) === 0;
    }
);

comprobar(
    'No repetir canciones en el cartón',
    function () use ($catalogo): bool {
        $partida = crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            15
        );

        $ids = array_column($partida['carton'], 'id');

        return count($ids) === count(array_unique($ids));
    }
);

comprobar(
    'No repetir canciones en el sorteo',
    function () use ($catalogo): bool {
        $partida = crear_carton_y_sorteo(
            $catalogo,
            'simple',
            ['calma'],
            ['pop', 'cine'],
            15
        );

        $ids = array_column($partida['sorteo'], 'id');

        return count($ids) === count(array_unique($ids));
    }
);


comprobar(
    'El modo mix crea 5 canciones de una emoción y 4 de otra',
    function () use ($catalogoMix): bool {
        $partida = crear_carton_y_sorteo(
            $catalogoMix,
            'mix',
            ['calma', 'energia'],
            ['pop', 'cine'],
            15
        );

        $emociones = array_count_values(
            array_column($partida['carton'], 'emotion_slug')
        );

        return ($emociones['calma'] ?? 0) === 5
            && ($emociones['energia'] ?? 0) === 4;
    }
);

comprobar(
    'El modo mix respeta el tema seleccionado',
    function () use ($catalogoMix): bool {
        $partida = crear_carton_y_sorteo(
            $catalogoMix,
            'mix',
            ['calma', 'energia'],
            ['pop'],
            9
        );

        foreach ($partida['carton'] as $cancion) {
            if ($cancion['theme_slug'] !== 'pop') {
                return false;
            }
        }

        return true;
    }
);


$cancionesPartida = [
    [
        'id' => 1,
        'posicion_carton' => 0,
        'posicion_sorteo' => 0,
        'marcada' => false
    ],
    [
        'id' => 2,
        'posicion_carton' => 1,
        'posicion_sorteo' => 1,
        'marcada' => false
    ],
    [
        'id' => 3,
        'posicion_carton' => null,
        'posicion_sorteo' => 2,
        'marcada' => false
    ]
];

comprobar(
    'Rechazar marcar una canción antes de que suene',
    fn(): bool => comprobar_error(
        fn() => validar_marca(1, $cancionesPartida, 0)
    )
);

comprobar(
    'Permitir marcar una canción que ya ha sonado',
    function () use ($cancionesPartida): bool {
        validar_marca(1, $cancionesPartida, 1);
        return true;
    }
);

comprobar(
    'Rechazar marcar una canción que no está en el cartón',
    fn(): bool => comprobar_error(
        fn() => validar_marca(3, $cancionesPartida, 3)
    )
);

$cancionesMarcadas = [
    [
        'id' => 1,
        'posicion_carton' => 0,
        'posicion_sorteo' => 0,
        'marcada' => true
    ]
];

comprobar(
    'Rechazar marcar una canción que ya está marcada',
    fn(): bool => comprobar_error(
        fn() => validar_marca(1, $cancionesMarcadas, 1)
    )
);


comprobar(
    'Detectar una línea horizontal',
    fn(): bool => detectar_linea([0, 1, 2])
);

comprobar(
    'Detectar una segunda línea horizontal',
    fn(): bool => detectar_linea([3, 4, 5])
);

comprobar(
    'No considerar una diagonal como línea',
    fn(): bool => !detectar_linea([0, 4, 8])
);


comprobar(
    'Detectar bingo con las 9 casillas marcadas',
    fn(): bool => detectar_bingo([0, 1, 2, 3, 4, 5, 6, 7, 8])
);

comprobar(
    'No detectar bingo con solo 8 casillas',
    fn(): bool => !detectar_bingo([0, 1, 2, 3, 4, 5, 6, 7])
);


echo "\n===== RESULTADO =====\n";
echo "Pruebas correctas: $correctas\n";
echo "Pruebas fallidas: $fallidas\n";

if ($fallidas > 0) {
    exit(1);
}

echo "\nTodas las pruebas han terminado correctamente.\n";
