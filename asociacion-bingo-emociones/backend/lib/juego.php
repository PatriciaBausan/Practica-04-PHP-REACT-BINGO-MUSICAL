<?php
declare(strict_types=1);

function validar_filtros_partida(
    string $modo,
    array $emociones,
    array $temas = []
): void {
    if (!in_array($modo, ['simple', 'mix'], true)) {
        throw new InvalidArgumentException('El modo de juego no es válido.');
    }

    $cantidadEmociones = $modo === 'simple' ? 1 : 2;

    if (count($emociones) !== $cantidadEmociones) {
        throw new InvalidArgumentException(
            $modo === 'simple'
                ? 'El modo simple necesita exactamente una emoción.'
                : 'El modo mix necesita exactamente dos emociones.'
        );
    }

    if (count(array_unique($emociones)) !== count($emociones)) {
        throw new InvalidArgumentException('No puedes repetir emociones.');
    }

    foreach ($emociones as $emocion) {
        if (!es_emocion_valida($emocion)) {
            throw new InvalidArgumentException('La emoción seleccionada no es válida.');
        }
    }

    if (count(array_unique($temas)) !== count($temas)) {
        throw new InvalidArgumentException('No puedes repetir temas.');
    }

    foreach ($temas as $tema) {
        if (!es_tema_valido($tema)) {
            throw new InvalidArgumentException('El tema seleccionado no es válido.');
        }
    }
}

function filtrar_canciones(
    array $catalogo,
    string $modo,
    array $emociones,
    array $temas = []
): array {
    validar_filtros_partida($modo, $emociones, $temas);

    return array_values(array_filter(
        $catalogo,
        function (array $cancion) use ($emociones, $temas): bool {
            if (!isset($cancion['emotion_slug'], $cancion['theme_slug'])) {
                return false;
            }

            if (!in_array($cancion['emotion_slug'], $emociones, true)) {
                return false;
            }

            if (
                count($temas) > 0
                && !in_array($cancion['theme_slug'], $temas, true)
            ) {
                return false;
            }

            return true;
        }
    ));
}

function validar_canciones_disponibles(
    array $canciones,
    string $modo,
    array $emociones
): void {
    if ($modo === 'simple') {
        if (count($canciones) < 9) {
            throw new DomainException(
                'No hay suficientes canciones para crear el cartón.'
            );
        }

        return;
    }

    $primeraEmocion = array_filter(
        $canciones,
        fn(array $cancion): bool =>
            $cancion['emotion_slug'] === $emociones[0]
    );

    $segundaEmocion = array_filter(
        $canciones,
        fn(array $cancion): bool =>
            $cancion['emotion_slug'] === $emociones[1]
    );

    if (count($primeraEmocion) < 5) {
        throw new DomainException(
            'No hay suficientes canciones de la primera emoción.'
        );
    }

    if (count($segundaEmocion) < 4) {
        throw new DomainException(
            'No hay suficientes canciones de la segunda emoción.'
        );
    }
}

function crear_carton_y_sorteo(
    array $catalogo,
    string $modo,
    array $emociones,
    array $temas = [],
    int $totalSorteo = 9
): array {
    validar_filtros_partida($modo, $emociones, $temas);

    if ($totalSorteo < 9 || $totalSorteo > 15) {
        throw new InvalidArgumentException(
            'El sorteo debe tener entre 9 y 15 canciones.'
        );
    }

    $canciones = filtrar_canciones(
        $catalogo,
        $modo,
        $emociones,
        $temas
    );

    validar_canciones_disponibles($canciones, $modo, $emociones);

    if (count($canciones) < $totalSorteo) {
        throw new DomainException(
            'No hay suficientes canciones para el tamaño del sorteo elegido.'
        );
    }

    if ($modo === 'simple') {
        shuffle($canciones);

        $cancionesCarton = array_slice($canciones, 0, 9);
        $cancionesSorteo = array_slice($canciones, 0, $totalSorteo);
    } else {
        $primera = array_values(array_filter(
            $canciones,
            fn(array $cancion): bool =>
                $cancion['emotion_slug'] === $emociones[0]
        ));

        $segunda = array_values(array_filter(
            $canciones,
            fn(array $cancion): bool =>
                $cancion['emotion_slug'] === $emociones[1]
        ));

        shuffle($primera);
        shuffle($segunda);

        $cancionesCarton = array_merge(
            array_slice($primera, 0, 5),
            array_slice($segunda, 0, 4)
        );

        $restantes = array_values(array_filter(
            $canciones,
            function (array $cancion) use ($cancionesCarton): bool {
                foreach ($cancionesCarton as $seleccionada) {
                    if ($seleccionada['id'] === $cancion['id']) {
                        return false;
                    }
                }

                return true;
            }
        ));

        shuffle($restantes);

        $cancionesSorteo = array_merge(
            $cancionesCarton,
            array_slice($restantes, 0, $totalSorteo - 9)
        );
    }

    shuffle($cancionesSorteo);

    $carton = [];
    $sorteo = [];

    foreach ($cancionesCarton as $posicion => $cancion) {
        $carton[] = [
            'id' => $cancion['id'],
            'posicion_carton' => $posicion,
            'title' => $cancion['title'],
            'artist' => $cancion['artist'],
            'audio_path' => $cancion['audio_path'],
            'emotion_slug' => $cancion['emotion_slug'],
            'theme_slug' => $cancion['theme_slug'],
            'marcada' => false
        ];
    }

    foreach ($cancionesSorteo as $posicion => $cancion) {
        $posicionCarton = null;

        foreach ($carton as $casilla) {
            if ($casilla['id'] === $cancion['id']) {
                $posicionCarton = $casilla['posicion_carton'];
                break;
            }
        }

        $sorteo[] = [
            'id' => $cancion['id'],
            'posicion_sorteo' => $posicion,
            'posicion_carton' => $posicionCarton,
            'title' => $cancion['title'],
            'artist' => $cancion['artist'],
            'audio_path' => $cancion['audio_path'],
            'emotion_slug' => $cancion['emotion_slug'],
            'theme_slug' => $cancion['theme_slug'],
            'marcada' => false
        ];
    }

    return [
        'carton' => $carton,
        'sorteo' => $sorteo,
        'total_sorteo' => count($sorteo)
    ];
}

function validar_marca(
    int|string $cancionId,
    array $cancionesPartida,
    int $rondaActual
): void {
    foreach ($cancionesPartida as $cancion) {
        if ((string) $cancion['id'] !== (string) $cancionId) {
            continue;
        }

        if ($cancion['posicion_carton'] === null) {
            throw new DomainException(
                'Esta canción no pertenece a tu cartón.'
            );
        }

        if ($cancion['posicion_sorteo'] >= $rondaActual) {
            throw new DomainException(
                'No puedes marcar una canción que todavía no ha sonado.'
            );
        }

        if ($cancion['marcada']) {
            throw new DomainException(
                'Esta canción ya está marcada.'
            );
        }

        return;
    }

    throw new DomainException('La canción no pertenece a esta partida.');
}

function detectar_linea(array $posicionesMarcadas): bool
{
    $posiciones = array_unique($posicionesMarcadas);

    $lineas = [
        [0, 1, 2],
        [3, 4, 5],
        [6, 7, 8]
    ];

    foreach ($lineas as $linea) {
        if (count(array_intersect($linea, $posiciones)) === 3) {
            return true;
        }
    }

    return false;
}

function detectar_bingo(array $posicionesMarcadas): bool
{
    $posiciones = array_unique($posicionesMarcadas);

    return count(array_intersect(
        range(0, 8),
        $posiciones
    )) === 9;
}
