<?php

declare(strict_types=1);

namespace app\tests\Fixtures;

use app\models\Tag;
use yii\test\ActiveFixture;

class TagFixture extends ActiveFixture
{
    public $modelClass = Tag::class;
    public $dataFile = __DIR__ . '/data/tag.php';
}