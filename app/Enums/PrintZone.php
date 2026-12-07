<?php

namespace App\Enums;

enum PrintZone: string
{
    case FrontCenter = 'front_center';
    case FrontLeftChest = 'front_left_chest';
    case FrontRightChest = 'front_right_chest';
    case BackCenter = 'back_center';
    case SleeveLeft = 'sleeve_left';
    case SleeveRight = 'sleeve_right';

    /**
     * Lado de la prenda: define qué columna allowed_{side} de print_sizes aplica.
     */
    public function side(): string
    {
        return match ($this) {
            self::FrontCenter, self::FrontLeftChest, self::FrontRightChest => 'front',
            self::BackCenter => 'back',
            self::SleeveLeft, self::SleeveRight => 'sleeve',
        };
    }
}
