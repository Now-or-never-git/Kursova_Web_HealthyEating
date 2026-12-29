<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\Category;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use Codeception\Test\Unit;
use yii\db\IntegrityException;

final class CategoryTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'categories' => CategoryFixture::class,
            'posts' => PostFixture::class,
        ];
    }

    public function testNameRequiredAndAutoGeneratesSlug(): void
    {
        $empty = new Category();
        verify($empty->validate())->false();
        verify($empty->errors)->arrayHasKey('name');

        $category = new Category([
            'name' => '  <b>Прості</b>   рецепти для сніданку  ',
            'slug' => '',
            'description' => '  <script>alert(1)</script>Швидкі страви на щодень  ',
        ]);

        verify($category->validate())->true();
        verify($category->name)->equals('Прості рецепти для сніданку');
        verify($category->slug)->equals('prosti-retsepty-dlia-snidanku');
        verify($category->description)->equals('Швидкі страви на щодень');
    }

    public function testSlugFormatAndUniquenessValidation(): void
    {
        $badSlug = new Category([
            'name' => 'Нова категорія',
            'slug' => '<script>alert(1)</script>',
        ]);
        verify($badSlug->validate())->false();
        verify($badSlug->getFirstError('slug'))
            ->equals('URL-ідентифікатор (slug) може містити лише малі латинські літери, цифри та дефіс.');

        $cyrillicSlug = new Category([
            'name' => 'Ще категорія',
            'slug' => 'мій слаг',
        ]);
        verify($cyrillicSlug->validate())->false();
        verify($cyrillicSlug->errors)->arrayHasKey('slug');

        $duplicate = new Category([
            'name' => 'Збалансований раціон',
            'slug' => 'zbalansovanyi-ratsion',
        ]);
        verify($duplicate->validate())->false();
        verify($duplicate->getFirstError('name'))->equals('Категорія з такою назвою вже існує.');
        verify($duplicate->getFirstError('slug'))->equals('Категорія з таким URL-ідентифікатором вже існує.');
    }

    public function testCannotDeleteCategoryWithPostsAtDatabaseLevel(): void
    {
        $category = Category::findOne(1);
        verify($category)->notEmpty();

        $this->expectException(IntegrityException::class);
        $category->delete();
    }
}