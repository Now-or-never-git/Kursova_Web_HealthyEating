<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\Category;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\UserFixture;
use app\tests\Support\FunctionalTester;
use yii\helpers\Url;

final class AdminCategoryCest
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'categories' => CategoryFixture::class,
            'posts' => PostFixture::class,
        ];
    }

    public function guestIsRedirectedToLogin(FunctionalTester $I): void
    {
        $I->amOnRoute('admin-category/index');
        $I->see('Вхід для автора', 'h1');
    }

    public function createAndUpdateCategory(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-category/create');
        $I->submitForm('#category-form', [
            'Category[name]' => 'Питний режим',
            'Category[slug]' => '',
            'Category[description]' => 'Поради щодо води.',
        ]);

        $I->see('Категорію успішно створено.');
        $I->seeRecord(Category::class, [
            'name' => 'Питний режим',
            'slug' => 'pytnyi-rezhym',
        ]);

        $I->amOnRoute('admin-category/update', ['id' => 2]);
        $I->submitForm('#category-form', [
            'Category[name]' => 'Корисні перекуси',
            'Category[slug]' => 'korysni-perekusy',
            'Category[description]' => 'Оновлений опис.',
        ]);

        $I->see('Категорію успішно оновлено.');
        $I->seeRecord(Category::class, [
            'id' => 2,
            'name' => 'Корисні перекуси',
            'slug' => 'korysni-perekusy',
        ]);
    }

    public function deleteCategoryRespectsPostsAndHandlesErrors(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-category/delete', ['id' => 2]);
        $I->seeResponseCodeIs(405);

        $I->amOnRoute('admin-category/update', ['id' => 999]);
        $I->seeResponseCodeIs(404);

        $I->sendAjaxPostRequest(Url::to(['/admin-category/delete', 'id' => 1]));
        $I->seeRecord(Category::class, ['id' => 1]);
        $I->amOnRoute('admin-category/index');
        $I->see('Неможливо видалити категорію, оскільки в ній є статті.');

        $I->sendAjaxPostRequest(Url::to(['/admin-category/delete', 'id' => 2]));
        $I->dontSeeRecord(Category::class, ['id' => 2]);
        $I->amOnRoute('admin-category/index');
        $I->see('Категорію видалено.');
    }
}