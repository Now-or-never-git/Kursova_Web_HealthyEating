<?php

declare(strict_types=1);

namespace app\components;

use DateTime;

class DateHelper
{
    private const MONTHS = [
        1 => 'січня',
        'лютого',
        'березня',
        'квітня',
        'травня',
        'червня',
        'липня',
        'серпня',
        'вересня',
        'жовтня',
        'листопада',
        'грудня',
    ];

    public static function long(string $date): string
    {
        $value = new DateTime($date);

        return $value->format('j') . ' ' . self::MONTHS[(int) $value->format('n')] . ' ' . $value->format('Y') . ' р.';
    }
}
