<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;

/**
 * Форма відгуку з оцінкою (без реєстрації).
 *
 * @property-read string|null $ratingCategory
 */
class CommentForm extends Model
{
    public const CATEGORY_LOW = 'низька';
    public const CATEGORY_MEDIUM = 'середня';
    public const CATEGORY_HIGH = 'висока';

    /** @var string */
    public $name = '';

    /** @var int|string|null */
    public $rating;

    /** @var string */
    public $text = '';

    public function rules(): array
    {
        return [
            ['name', 'filter', 'filter' => [Comment::class, 'cleanNickname']],
            ['text', 'filter', 'filter' => [Comment::class, 'cleanContent']],

            [
                ['name', 'rating', 'text'],
                'required',
                'message' => 'Поле «{attribute}» є обов’язковим для заповнення.',
            ],

            [
                'name',
                'string',
                'min' => 2,
                'max' => 50,
                'encoding' => 'UTF-8',
                'tooShort' => 'Ім’я має містити щонайменше 2 символи.',
                'tooLong' => 'Ім’я не може перевищувати 50 символів.',
            ],

            [
                'rating',
                'integer',
                'min' => 1,
                'max' => 5,
                'message' => 'Оцінка має бути цілим числом.',
                'tooSmall' => 'Оцінка не може бути меншою за 1.',
                'tooBig' => 'Оцінка не може бути більшою за 5.',
            ],
            ['rating', 'filter', 'filter' => 'intval', 'skipOnError' => true],

            [
                'text',
                'string',
                'min' => 10,
                'max' => 1000,
                'encoding' => 'UTF-8',
                'tooShort' => 'Відгук має містити щонайменше 10 символів.',
                'tooLong' => 'Відгук не може перевищувати 1000 символів.',
            ],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Ваше ім’я',
            'rating' => 'Оцінка',
            'text' => 'Текст відгуку',
        ];
    }

    /**
     * Категорія оцінки: 1–2 низька, 3 середня, 4–5 висока.
     */
    public static function categorize(int $rating): string
    {
        return match (true) {
            $rating <= 2 => self::CATEGORY_LOW,
            $rating === 3 => self::CATEGORY_MEDIUM,
            default => self::CATEGORY_HIGH,
        };
    }

    /**
     * Категорія оцінки з форми; null, поки оцінка не пройшла перевірку.
     */
    public function getRatingCategory(): ?string
    {
        return is_int($this->rating) && $this->rating >= 1 && $this->rating <= 5
            ? self::categorize($this->rating)
            : null;
    }
}
