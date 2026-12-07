<?php

// Valores técnicos del configurador. Precios y reglas de tamaño viven en la base de datos.
return [
    // Densidad mínima de impresión (píxeles por pulgada).
    'min_dpi' => 150,

    // Topes para no agotar memoria al decodificar imágenes subidas.
    'max_side_px' => 10000,
    'max_pixels' => 16000000,

    // Tamaño máximo del archivo, en kilobytes.
    'max_file_kb' => 10240,

    // Horas que vive una imagen subida sin pedido asociado.
    'image_ttl_hours' => 24,

    // Ancho de prenda (cm) para la escala de vista previa hasta tener medidas reales.
    'provisional_garment_width_cm' => [
        'remera' => 15,
        'buzo_redondo' => 30,
        'buzo_capucha' => 30,
        'gorra_trucker' => 10,
        'gorra_gabardina' => 10,
        'cubrecalzado' => 30,
    ],
];
