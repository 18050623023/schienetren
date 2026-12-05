<?php

namespace App\Enums;

enum Color: string
{
    case Black = 'black';
    case White = 'white';
    case Silver = 'silver';
    case Grey = 'grey';
    case Green = 'green';
    case Blue = 'blue';
    case Red = 'red';
    case Purple = 'purple';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Graphite = 'graphite';
    case SpaceGray = 'space_gray';
    case Midnight = 'midnight';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Black => __('Black'),
            self::White => __('White'),
            self::Silver => __('Silver'),
            self::Grey => __('Grey'),
            self::Green => __('Green'),
            self::Blue => __('Blue'),
            self::Red => __('Red'),
            self::Purple => __('Purple'),
            self::Orange => __('Orange'),
            self::Yellow => __('Yellow'),
            self::Graphite => __('Graphite'),
            self::SpaceGray => __('Space Gray'),
            self::Midnight => __('Midnight'),
            self::Custom => __('Custom'),
        };
    }
}
