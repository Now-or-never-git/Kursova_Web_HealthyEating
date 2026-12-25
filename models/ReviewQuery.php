<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;

/**
 * Запити до відгуків.
 *
 * @see Review
 */
class ReviewQuery extends ActiveQuery
{
    /**
     * Лише відгуки, які можна показувати та враховувати в оцінках:
     * пройшли авто-перевірку або схвалені автором.
     */
    public function published(): self
    {
        return $this->andWhere(['moderation_status' => [Review::STATUS_PASSED, Review::STATUS_APPROVED]]);
    }

    /**
     * Відгуки однієї або кількох статей. Умова-масив сама передає значення як параметри SQL.
     *
     * @param int|int[] $postId
     */
    public function forPost(int|array $postId): self
    {
        return $this->andWhere(['post_id' => $postId]);
    }

    /**
     * Один рядок на кожну статтю: кількість відгуків, середня, найменша та найбільша оцінка.
     * Статті без відгуків сюди не потрапляють.
     */
    public function statsByPost(): self
    {
        return $this
            ->select([
                'post_id',
                'reviews_count' => 'COUNT(*)',
                'average_rating' => 'AVG([[rating]])',
                'min_rating' => 'MIN([[rating]])',
                'max_rating' => 'MAX([[rating]])',
            ])
            ->groupBy('post_id')
            ->indexBy('post_id')
            ->asArray();
    }

    /**
     * Порядок рейтингу (разом зі statsByPost): вища середня, за рівної — більше відгуків.
     */
    public function rankedByAverage(): self
    {
        return $this->orderBy([
            'average_rating' => SORT_DESC,
            'reviews_count' => SORT_DESC,
            'post_id' => SORT_ASC,
        ]);
    }

    /**
     * Один рядок на кожну пару «стаття + оцінка»: скільки разів статті поставили цю оцінку.
     */
    public function ratingCounts(): self
    {
        return $this
            ->select(['post_id', 'rating', 'reviews_count' => 'COUNT(*)'])
            ->groupBy(['post_id', 'rating'])
            ->asArray();
    }
}
