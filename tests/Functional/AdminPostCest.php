<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\Post;
use app\models\PostTag;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\TagFixture;
use app\tests\Fixtures\UserFixture;
use app\tests\Support\FunctionalTester;
use Yii;
use yii\helpers\Url;

final class AdminPostCest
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

    public function guestIsRedirectedToLogin(FunctionalTester $I): void
    {
        $I->amOnRoute('admin-post/index');
        $I->see('Вхід для автора', 'h1');

        $I->amOnRoute('admin-post/create');
        $I->see('Вхід для автора', 'h1');
    }

    public function indexShowsOnlyOwnPosts(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);
        $I->amOnRoute('admin-post/index');

        $I->see('Керування статтями', 'h1');
        $I->see('Перша тестова стаття про харчування');
        $I->dontSee('Друга тестова стаття іншого автора');
    }

    public function viewOwnForeignAndNonExistingPost(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-post/view', ['id' => 1]);
        $I->see('Перша тестова стаття про харчування', 'h1');

        $I->amOnRoute('admin-post/view', ['id' => 2]);
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('admin-post/view', ['id' => 999]);
        $I->seeResponseCodeIs(404);
    }

    public function createPostValidationErrorsPreserveInput(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);
        $I->amOnRoute('admin-post/create');

        $I->submitForm('#post-form', [
            'Post[title]' => 'Мало',
            'Post[category_id]' => '1',
            'Post[published_at]' => '2026-99-99',
            'Post[content]' => 'Занадто короткий текст.',
        ]);

        $I->see('Заголовок має містити щонайменше 5 символів.');
        $I->see('Дата публікації повинна бути у форматі РРРР-ММ-ДД.');
        $I->see('Текст публікації має містити щонайменше 10 слів');
        $I->seeInField('Post[title]', 'Мало');
        $I->seeInField('Post[content]', 'Занадто короткий текст.');
    }

    public function createPostSuccessfullyWithTagsAndSanitization(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);
        $I->amOnRoute('admin-post/create');

        $I->submitForm('#post-form', [
            'Post[title]' => '  <script>alert(1)</script>Корисні  овочі & фрукти  ',
            'Post[category_id]' => '1',
            'Post[published_at]' => '2026-12-10',
            'Post[tagIds]' => ['1', '2'],
            'Post[content]' => '<strong>Щоденне</strong> вживання свіжих овочів і фруктів забезпечує організм необхідними вітамінами та клітковиною.<script>evil()</script>',
        ]);

        $I->see('Статтю успішно створено.');
        $I->see('Керування статтями', 'h1');

        $post = Post::findOne(['title' => 'Корисні овочі & фрукти']);
        $I->assertNotNull($post);
        $I->assertSame(1, (int) $post->author_id);
        $I->assertStringNotContainsString('<script>', $post->content);
        $I->assertStringContainsString('<strong>Щоденне</strong>', $post->content);

        $tagCount = (int) PostTag::find()->where(['post_id' => $post->id])->count();
        $I->assertSame(2, $tagCount);
    }

    public function updateOwnPostAndBlockForeignOrMissing(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-post/update', ['id' => 2]);
        $I->seeResponseCodeIs(403);

        $I->amOnRoute('admin-post/update', ['id' => 999]);
        $I->seeResponseCodeIs(404);

        $I->amOnRoute('admin-post/update', ['id' => 1]);
        $I->submitForm('#post-form', [
            'Post[title]' => 'Оновлений заголовок першої статті',
            'Post[category_id]' => '2',
            'Post[published_at]' => '2026-12-12',
            'Post[content]' => 'Оновлений детальний текст статті про здоровий спосіб життя та збалансований раціон на кожен день.',
        ]);

        $I->see('Статтю успішно оновлено.');
        $I->see('Керування статтями', 'h1');
        $I->seeRecord(Post::class, [
            'id' => 1,
            'title' => 'Оновлений заголовок першої статті',
            'category_id' => 2,
        ]);
    }

    public function deleteRequiresPostBlocksForeignAndDeletesOwnPost(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-post/delete', ['id' => 1]);
        $I->seeResponseCodeIs(405);
        $I->seeRecord(Post::class, ['id' => 1]);

        $I->sendAjaxPostRequest(Url::to(['/admin-post/delete', 'id' => 2]));
        $I->seeResponseCodeIs(403);
        $I->seeRecord(Post::class, ['id' => 2]);

        $I->sendAjaxPostRequest(Url::to(['/admin-post/delete', 'id' => 999]));
        $I->seeResponseCodeIs(404);

        // Збереження comments.json
        $jsonPath = Yii::getAlias('@app/data/comments.json');
        $hadJson = is_file($jsonPath);
        $backup = $hadJson ? file_get_contents($jsonPath) : null;

        try {
            $I->sendAjaxPostRequest(Url::to(['/admin-post/delete', 'id' => 1]));
            $I->dontSeeRecord(Post::class, ['id' => 1]);

            $I->amOnRoute('admin-post/index');
            $I->see('Статтю видалено.');
        } finally {
            if ($hadJson && is_string($backup)) {
                file_put_contents($jsonPath, $backup);
            } elseif (!$hadJson && is_file($jsonPath)) {
                @unlink($jsonPath);
            }
        }
    }
}