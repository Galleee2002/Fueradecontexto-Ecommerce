<?php

namespace App\Support;

/**
 * Códigos de provincia de una letra que usa MiCorreo. Única fuente de código → nombre.
 */
enum ProvinciasCorreo: string
{
    case Salta = 'A';
    case BuenosAires = 'B';
    case Caba = 'C';
    case SanLuis = 'D';
    case EntreRios = 'E';
    case LaRioja = 'F';
    case SantiagoDelEstero = 'G';
    case Chaco = 'H';
    case SanJuan = 'J';
    case Catamarca = 'K';
    case LaPampa = 'L';
    case Mendoza = 'M';
    case Misiones = 'N';
    case Formosa = 'P';
    case Neuquen = 'Q';
    case RioNegro = 'R';
    case SantaFe = 'S';
    case Tucuman = 'T';
    case Chubut = 'U';
    case TierraDelFuego = 'V';
    case Corrientes = 'W';
    case Cordoba = 'X';
    case Jujuy = 'Y';
    case SantaCruz = 'Z';

    public function label(): string
    {
        return match ($this) {
            self::Salta => 'Salta',
            self::BuenosAires => 'Buenos Aires',
            self::Caba => 'CABA',
            self::SanLuis => 'San Luis',
            self::EntreRios => 'Entre Ríos',
            self::LaRioja => 'La Rioja',
            self::SantiagoDelEstero => 'Santiago del Estero',
            self::Chaco => 'Chaco',
            self::SanJuan => 'San Juan',
            self::Catamarca => 'Catamarca',
            self::LaPampa => 'La Pampa',
            self::Mendoza => 'Mendoza',
            self::Misiones => 'Misiones',
            self::Formosa => 'Formosa',
            self::Neuquen => 'Neuquén',
            self::RioNegro => 'Río Negro',
            self::SantaFe => 'Santa Fe',
            self::Tucuman => 'Tucumán',
            self::Chubut => 'Chubut',
            self::TierraDelFuego => 'Tierra del Fuego',
            self::Corrientes => 'Corrientes',
            self::Cordoba => 'Córdoba',
            self::Jujuy => 'Jujuy',
            self::SantaCruz => 'Santa Cruz',
        };
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function options(): array
    {
        $options = array_map(
            fn (self $p) => ['code' => $p->value, 'name' => $p->label()],
            self::cases(),
        );

        $key = fn (string $name): string => strtr(mb_strtolower($name), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        usort($options, fn (array $a, array $b) => $key($a['name']) <=> $key($b['name']));

        return $options;
    }
}
