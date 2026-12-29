<?php

declare(strict_types=1);

namespace app\tests\Fixtures;

use app\models\Review;
use yii\test\ActiveFixture;

class ReviewFixture extends ActiveFixture
{
    public $modelClass = Review::class;
    public $dataFile = __DIR__ . '/data/review.php';
    public $depends = [
        PostFixture::class,
    ];
}
