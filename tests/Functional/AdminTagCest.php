<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\Tag;
use app\tests\Fixtures\TagFixture;
use app\tests\Fixtures\UserFixture;
use app\tests\Support\FunctionalTester;
use yii\helpers\Url;

final class AdminTagCest
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'tags' => TagFixture::class,
        ];
    }

    public function guestIsRedirectedToLogin(FunctionalTester $I): void
    {
        $I->amOnRoute('admin-tag/index');
        $I->see('Вхід для автора', 'h1');
    }

    public function createUpdateAndDeleteTag(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);

        $I->amOnRoute('admin-tag/create');
        $I->submitForm('#tag-form', [
            'Tag[name]' => 'гідратація',
            'Tag[slug]' => '',
        ]);

        $I->see('Мітку успішно створено.');
        $I->seeRecord(Tag::class, [
            'name' => 'гідратація',
            'slug' => 'hidratatsiia',
        ]);

        $I->amOnRoute('admin-tag/update', ['id' => 2]);
        $I->submitForm('#tag-form', [
            'Tag[name]' => 'вітаміни',
            'Tag[slug]' => 'vitaminy',
        ]);

        $I->see('Мітку успішно оновлено.');
        $I->seeRecord(Tag::class, [
            'id' => 2,
            'name' => 'вітаміни',
            'slug' => 'vitaminy',
        ]);

        $I->amOnRoute('admin-tag/delete', ['id' => 2]);
        $I->seeResponseCodeIs(405);

        $I->amOnRoute('admin-tag/update', ['id' => 999]);
        $I->seeResponseCodeIs(404);

        $I->sendAjaxPostRequest(Url::to(['/admin-tag/delete', 'id' => 2]));
        $I->dontSeeRecord(Tag::class, ['id' => 2]);
        $I->amOnRoute('admin-tag/index');
        $I->see('Мітку видалено.');
    }
}