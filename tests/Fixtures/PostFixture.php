<?php

declare(strict_types=1);

namespace app\tests\Fixtures;

use app\models\Post;
use yii\test\ActiveFixture;

class PostFixture extends ActiveFixture
{
    public $modelClass = Post::class;
    public $dataFile = __DIR__ . '/data/post.php';
    public $depends = [
        UserFixture::class,
        CategoryFixture::class,
    ];
}