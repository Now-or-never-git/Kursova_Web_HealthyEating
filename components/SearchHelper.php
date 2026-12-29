<?php

declare(strict_types=1);

namespace app\components;

use yii\db\Expression;

/**
 * Пошук, для якого всі види апострофа (' ’ ‘ ʼ) однакові.
 */
class SearchHelper
{
    /**
     * Умова LIKE: і в колонці, і в запиті апострофи замінюються на звичайний «'».
     *
     * @return array умова для where() / andWhere()
     */
    public static function like(string $column, string $value): array
    {
        $sql = "REPLACE(REPLACE(REPLACE([[$column]], '’', ''''), '‘', ''''), 'ʼ', '''')";

        return ['like', new Expression($sql), strtr($value, ['’' => "'", '‘' => "'", 'ʼ' => "'"])];
    }
}
