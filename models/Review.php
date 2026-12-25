<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $post_id
 * @property string $author_name
 * @property int $rating
 * @property string $content
 * @property string $moderation_status
 * @property string $created_at
 *
 * @property Post $post
 */
class Review extends ActiveRecord
{
    public const STATUS_PENDING = 'pending_review';
    public const STATUS_PASSED = 'preliminary_check_passed';
    public const STATUS_APPROVED = 'approved';

    public static function tableName()
    {
        return '{{%reviews}}';
    }

    public function rules()
    {
        return [
            [['post_id', 'author_name', 'rating', 'content'], 'required'],
            [['post_id'], 'integer'],
            [['rating'], 'integer', 'min' => 1, 'max' => 5],
            [['author_name'], 'trim'],
            [['author_name'], 'string', 'min' => 2, 'max' => 50],
            [['content'], 'trim'],
            [['content'], 'string', 'min' => 10, 'max' => 1000],
            [['moderation_status'], 'in', 'range' => array_keys(self::statusLabels())],
            [['moderation_status'], 'default', 'value' => self::STATUS_PASSED],
            [['created_at'], 'safe'],
            [['post_id'], 'exist', 'skipOnError' => true, 'targetClass' => Post::class, 'targetAttribute' => ['post_id' => 'id']],
        ];
    }

    public static function find(): ReviewQuery
    {
        return new ReviewQuery(static::class);
    }

    /**
     * Статистика оцінок по статтях, ключ масиву — ID статті.
     *
     * @param int[]|null $postIds null означає всі статті
     * @return array<int, array{count: int, average: float, min: int, max: int}>
     */
    public static function statsByPost(?array $postIds = null): array
    {
        $query = self::find()->published()->statsByPost();
        if ($postIds !== null) {
            $query->forPost($postIds);
        }

        return self::formatStats($query->all());
    }

    /**
     * Рейтинг статей за середньою оцінкою: перша в масиві — найкраща, ключ — ID статті.
     * Статті без відгуків у рейтинг не потрапляють.
     *
     * @return array<int, array{count: int, average: float, min: int, max: int}>
     */
    public static function ranking(): array
    {
        return self::formatStats(self::find()->published()->statsByPost()->rankedByAverage()->all());
    }

    /**
     * Розподіл оцінок по статтях: [ID статті => [1 => кількість, ..., 5 => кількість]].
     *
     * @param int[]|null $postIds null означає всі статті
     * @return array<int, array<int, int>>
     */
    public static function ratingDistribution(?array $postIds = null): array
    {
        $query = self::find()->published()->ratingCounts();
        if ($postIds !== null) {
            $query->forPost($postIds);
        }

        $distribution = [];
        foreach ($query->all() as $row) {
            $distribution[$row['post_id']] ??= array_fill(1, 5, 0);
            $distribution[$row['post_id']][(int) $row['rating']] = (int) $row['reviews_count'];
        }

        return $distribution;
    }

    private static function formatStats(array $rows): array
    {
        return array_map(static fn(array $row): array => [
            'count' => (int) $row['reviews_count'],
            'average' => (float) $row['average_rating'],
            'min' => (int) $row['min_rating'],
            'max' => (int) $row['max_rating'],
        ], $rows);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Чекає перевірки',
            self::STATUS_PASSED => 'Пройшов авто-перевірку',
            self::STATUS_APPROVED => 'Схвалений автором',
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'post_id' => 'Стаття',
            'author_name' => 'Ім’я автора відгуку',
            'rating' => 'Оцінка',
            'content' => 'Текст відгуку',
            'moderation_status' => 'Статус модерації',
            'created_at' => 'Дата створення',
        ];
    }

    /**
     * Середня оцінка статті без відгуків, що чекають перевірки; null, якщо таких відгуків немає.
     */
    public static function averageForPost(int $postId): ?float
    {
        $average = self::find()->published()->forPost($postId)->average('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function getPost()
    {
        return $this->hasOne(Post::class, ['id' => 'post_id']);
    }
}