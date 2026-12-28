<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\models\Category;
use app\models\Post;
use app\models\Tag;
use app\models\User;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\TagFixture;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;
use Yii;

final class EnvironmentTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'categories' => CategoryFixture::class,
            'tags' => TagFixture::class,
            'posts' => PostFixture::class,
        ];
    }

    public function testUsesSeparateTestDatabase(): void
    {
        $dsn = Yii::$app->db->dsn;
        verify($dsn)->stringContainsString('healthy_blog_test');
    }

    public function testFixturesLoaded(): void
    {
        verify(User::find()->count())->equals(2);
        verify(Category::find()->count())->equals(2);
        verify(Tag::find()->count())->equals(2);
        verify(Post::find()->count())->equals(2);
    }
}