<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\Review;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\ReviewFixture;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;

final class ReviewTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'categories' => CategoryFixture::class,
            'posts' => PostFixture::class,
            'reviews' => ReviewFixture::class,
        ];
    }

    public function testAverageRatingCountsOnlyPublishedReviews(): void
    {
        verify(Review::averageForPost(1))->same(4.3);
    }

    public function testAverageRatingIsNullWithoutPublishedReviews(): void
    {
        verify(Review::averageForPost(2))->null();
        verify(Review::averageForPost(999))->null();
    }
}
