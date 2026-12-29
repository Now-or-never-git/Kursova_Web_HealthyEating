<?php

declare(strict_types=1);

namespace app\models;

use Yii;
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

    /**
     * Небажані слова та фрази, записані малими літерами.
     * Частину слів скорочено до основи, щоб знаходити різні відмінки.
     */
    public const STOP_PHRASES = [
        // категоричні обіцянки
        'чудодійн',
        'схуднути за тиждень',
        'гарантовано вилік',
        'гарантоване схуднення',
        // спам
        'казино',
        'заробіток в інтернеті',
        'купуйте зараз',
        'http://',
        'https://',
        'www.',
        // образи
        'дурень',
        'ідіот',
        'придурок',
    ];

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

    /**
     * Спрощена автоматична модерація імені та тексту.
     */
    public function getModerationStatus(): string
    {
        $content = mb_strtolower($this->name . ' | ' . $this->text, 'UTF-8');
        $content = preg_replace('/\s+/u', ' ', $content) ?? $content;

        foreach (self::STOP_PHRASES as $phrase) {
            if (str_contains($content, $phrase)) {
                return Review::STATUS_PENDING;
            }
        }

        return Review::STATUS_PASSED;
    }

    /**
     * Перевіряє форму, зберігає відгук у базі та оновлює data/comments.json.
     * Повертає null, якщо дані неправильні або запис у базу не вдався.
     */
    public function save(Post $post, ?ReviewJsonFile $file = null): ?Review
    {
        if (!$this->validate()) {
            return null;
        }

        $review = new Review([
            'post_id' => $post->id,
            'author_name' => $this->name,
            'rating' => $this->rating,
            'content' => $this->text,
            'moderation_status' => $this->getModerationStatus(),
        ]);
        if (!$review->save()) {
            Yii::error($review->getErrors(), __METHOD__);
            $this->addError('text', 'Не вдалося зберегти відгук. Спробуйте ще раз.');
            return null;
        }

        if (!($file ?? new ReviewJsonFile())->sync()) {
            Yii::error("Відгук #{$review->id} не потрапив у JSON-файл", __METHOD__);
        }

        return $review;
    }

    /**
     * Повідомлення читачеві про результат модерації.
     */
    public static function moderationMessage(string $status): string
    {
        $result = $status === Review::STATUS_PASSED
            ? 'Відгук пройшов попередню перевірку.'
            : 'Відгук потребує додаткової перевірки.';

        return $result . ' Це спрощена автоматична перевірка, а не остаточне схвалення.';
    }
}
