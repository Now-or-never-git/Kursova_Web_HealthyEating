<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\Review;
use app\models\ReviewJsonFile;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\ReviewFixture;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;
use Yii;
use yii\helpers\FileHelper;

final class ReviewJsonFileTest extends Unit
{
    private string $dir;
    private string $path;

    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'categories' => CategoryFixture::class,
            'posts' => PostFixture::class,
            'reviews' => ReviewFixture::class,
        ];
    }

    protected function _before(): void
    {
        $this->dir = Yii::getAlias('@runtime') . '/' . uniqid('json-test-', true);
        $this->path = $this->dir . '/comments.json';
    }

    protected function _after(): void
    {
        FileHelper::removeDirectory($this->dir);
    }

    public function testSavedReviewsCanBeReadAgain(): void
    {
        verify((new ReviewJsonFile($this->path))->sync())->true();

        $records = (new ReviewJsonFile($this->path))->read();
        verify(array_column($records, 'id'))->equals([1, 2, 3, 4, 5]);
        verify($records[0])->same([
            'id' => 1,
            'post_id' => 1,
            'author_name' => 'Олена',
            'rating' => 5,
            'content' => 'Дуже корисна стаття, дякую!',
            'moderation_status' => Review::STATUS_PASSED,
            'created_at' => '2026-12-03 12:00:00',
        ]);

        Review::findOne(5)->delete();
        verify((new ReviewJsonFile($this->path))->sync())->true();

        $records = (new ReviewJsonFile($this->path))->read();
        verify(array_column($records, 'id'))->equals([1, 2, 3, 4]);
    }

    public function testCyrillicIsStoredAsReadableText(): void
    {
        (new ReviewJsonFile($this->path))->sync();

        $json = file_get_contents($this->path);
        verify($json)->stringContainsString('Олена');
        verify($json)->stringContainsString('Дуже корисна стаття, дякую!');
        verify($json)->stringNotContainsString('\u04');
    }

    public function testMissingFileIsReadAsEmptyAndCreatedOnSync(): void
    {
        $file = new ReviewJsonFile($this->path);

        verify(is_file($this->path))->false();
        verify($file->read())->equals([]);

        verify($file->sync())->true();
        verify(is_file($this->path))->true();
        verify($file->read())->arrayCount(5);
    }

    public function testCorruptedFileIsBackedUpAndRestored(): void
    {
        $corrupted = '[{"id": 1, "author_name": "Оле';
        FileHelper::createDirectory($this->dir);
        file_put_contents($this->path, $corrupted);
        $file = new ReviewJsonFile($this->path);

        verify($file->read())->equals([]);

        verify($file->sync())->true();
        verify(file_get_contents($this->path . '.bak'))->equals($corrupted);
        verify($file->read())->arrayCount(5);
    }
}
