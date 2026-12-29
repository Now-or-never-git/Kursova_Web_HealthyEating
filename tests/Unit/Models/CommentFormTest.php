<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\CommentForm;
use app\models\Review;
use Codeception\Test\Unit;

final class CommentFormTest extends Unit
{
    public function testValidReviewPassesValidation(): void
    {
        $form = new CommentForm([
            'name' => 'Олена',
            'rating' => '5',
            'text' => 'Дуже корисна стаття, дякую!',
        ]);

        verify($form->validate())->true();
        verify($form->errors)->empty();
        verify($form->rating)->same(5);
    }

    public function testEmptyFormFailsValidation(): void
    {
        $form = new CommentForm();

        verify($form->validate())->false();
        verify($form->getFirstError('name'))->equals('Поле «Ваше ім’я» є обов’язковим для заповнення.');
        verify($form->getFirstError('rating'))->equals('Поле «Оцінка» є обов’язковим для заповнення.');
        verify($form->getFirstError('text'))->equals('Поле «Текст відгуку» є обов’язковим для заповнення.');
    }

    public function testRatingOutOfRangeFailsValidation(): void
    {
        $tooSmall = new CommentForm([
            'name' => 'Олена',
            'rating' => '0',
            'text' => 'Дуже корисна стаття, дякую!',
        ]);
        verify($tooSmall->validate())->false();
        verify($tooSmall->getFirstError('rating'))->equals('Оцінка не може бути меншою за 1.');

        $tooBig = new CommentForm([
            'name' => 'Олена',
            'rating' => '6',
            'text' => 'Дуже корисна стаття, дякую!',
        ]);
        verify($tooBig->validate())->false();
        verify($tooBig->getFirstError('rating'))->equals('Оцінка не може бути більшою за 5.');
    }

    public function testTooShortTextFailsValidation(): void
    {
        $form = new CommentForm([
            'name' => 'Олена',
            'rating' => '4',
            'text' => 'Смачно!!!', 
        ]);

        verify($form->validate())->false();
        verify($form->getFirstError('text'))->equals('Відгук має містити щонайменше 10 символів.');
    }

    public function testModerationPassesCleanReview(): void
    {
        $form = new CommentForm([
            'name' => 'Олена',
            'text' => 'Дуже корисна стаття, дякую!',
        ]);

        verify($form->getModerationStatus())->equals(Review::STATUS_PASSED);
    }

    public function testModerationIgnoresLetterCase(): void
    {
        $upperCase = new CommentForm([
            'name' => 'Олена',
            'text' => 'Найкраще КАЗИНО тільки тут',
        ]);
        verify($upperCase->getModerationStatus())->equals(Review::STATUS_PENDING);

        $mixedCase = new CommentForm([
            'name' => 'Олена',
            'text' => 'ЧуДоДіЙнИй засіб для всіх',
        ]);
        verify($mixedCase->getModerationStatus())->equals(Review::STATUS_PENDING);

        $inName = new CommentForm([
            'name' => 'ДУРЕНЬ',
            'text' => 'Дуже корисна стаття, дякую!',
        ]);
        verify($inName->getModerationStatus())->equals(Review::STATUS_PENDING);
    }
}
