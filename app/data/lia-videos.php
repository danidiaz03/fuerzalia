<?php
/**
 * Vídeos de Lía, uno por ejercicio.
 *
 * Regla: el vídeo enseña ESE ejercicio, con su material, su agarre y su
 * postura. Si no lo hay, no se añade aquí y se queda la demostración que ya
 * tenía. Dos nombres comparten entrada solo si son el mismo ejercicio.
 *
 * 'nombres' va en minúsculas y sin tildes, y tiene que coincidir entero;
 * 'material' es exercises.equipment. Rutas dentro de public/assets.
 */

declare(strict_types=1);

return [
    'sentadilla-sin-peso' => [
        'nombres'  => ['sentadilla', 'sentadilla sin peso', 'sentadilla libre', 'sentadilla al aire', 'air squat'],
        'material' => 'bodyweight',
        'movimiento' => [
            'src'    => 'video/lia/sentadilla.mp4',
            'poster' => 'video/lia/sentadilla.jpg',
            'mini'   => 'video/lia/sentadilla-mini.jpg',
            'alt'    => 'Lía hace una sentadilla sin peso vista de lado: baja con la espalda recta y los talones apoyados y vuelve a ponerse de pie.',
            'nota'   => 'Sin peso, vista de lado.',
        ],
        'explicacion' => [
            'src'    => 'video/lia/sentadilla-explicado.mp4',
            'poster' => 'video/lia/sentadilla-explicado.jpg',
            'alt'    => 'Lía explica la sentadilla sin peso en siete pasos con subtítulos: pies, apoyo, bajada, posición de abajo, rodillas, subida y respiración.',
            'nota'   => 'Los siete pasos, con subtítulos.',
        ],
    ],
];
