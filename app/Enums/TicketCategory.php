<?php

namespace App\Enums;

enum TicketCategory: string
{
    case Technical = 'technical';
    case Academic = 'academic';
    case Facilities = 'facilities';
    case Administrative = 'administrative';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Technical => 'Technical',
            self::Academic => 'Academic',
            self::Facilities => 'Facilities',
            self::Administrative => 'Administrative',
            self::Other => 'Other',
        };
    }
}
