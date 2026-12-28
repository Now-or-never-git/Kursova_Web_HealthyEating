<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\Tag;
use app\tests\Fixtures\TagFixture;
use Codeception\Test\Unit;

final class TagTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'tags' => TagFixture::class,
        ];
    }

    public function testNameRequiredAndAutoGeneratesSlug(): void
    {
        $empty = new Tag();
        verify($empty->validate())->false();
        verify($empty->errors)->arrayHasKey('name');

        $tag = new Tag([
            'name' => '  <i>Омега-3</i> та вітаміни  ',
            'slug' => '',
        ]);

        verify($tag->validate())->true();
        verify($tag->name)->equals('Омега-3 та вітаміни');
        verify($tag->slug)->equals('omeha-3-ta-vitaminy');
    }

    public function testSlugFormatAndUniquenessValidation(): void
    {
        $badSlug = new Tag([
            'name' => 'білок',
            'slug' => 'Bad Slug/1',
        ]);
        verify($badSlug->validate())->false();
        verify($badSlug->getFirstError('slug'))
            ->equals('URL-ідентифікатор (slug) може містити лише малі латинські літери, цифри та дефіс.');

        $duplicate = new Tag([
            'name' => 'сніданок',
            'slug' => 'snidanok',
        ]);
        verify($duplicate->validate())->false();
        verify($duplicate->getFirstError('name'))->equals('Мітка з такою назвою вже існує.');
        verify($duplicate->getFirstError('slug'))->equals('Мітка з таким URL-ідентифікатором вже існує.');
    }
}