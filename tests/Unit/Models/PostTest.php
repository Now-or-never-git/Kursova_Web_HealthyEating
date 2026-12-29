<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\Post;
use app\models\PostTag;
use app\tests\Fixtures\CategoryFixture;
use app\tests\Fixtures\PostFixture;
use app\tests\Fixtures\TagFixture;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;
use Yii;
use yii\db\IntegrityException;
use yii\web\UploadedFile;

final class PostTest extends Unit
{
    private const VALID_CONTENT = 'Збалансований раціон допомагає підтримувати високий рівень енергії та гарне самопочуття щодня.';

    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
            'categories' => CategoryFixture::class,
            'tags' => TagFixture::class,
            'posts' => PostFixture::class,
        ];
    }

    public function testRequiredFieldsAndAuthorCannotBeMassAssigned(): void
    {
        $post = new Post();
        $post->load([
            'Post' => [
                'author_id' => 1,
            ],
        ]);

        verify($post->author_id)->empty();
        verify($post->validate())->false();
        verify($post->errors)->arrayHasKey('title');
        verify($post->errors)->arrayHasKey('content');
        verify($post->errors)->arrayHasKey('published_at');
        verify($post->errors)->arrayHasKey('category_id');
        verify($post->errors)->arrayHasKey('author_id');
    }

    public function testTitleNormalizationUnicodeLengthAndSanitization(): void
    {
        $short = $this->makeValidPost(['title' => 'Їжа']);
        verify($short->validate())->false();
        verify($short->getFirstError('title'))->equals('Заголовок має містити щонайменше 5 символів.');

        $long = $this->makeValidPost(['title' => str_repeat('я', 151)]);
        verify($long->validate())->false();
        verify($long->getFirstError('title'))->equals('Заголовок не може перевищувати 150 символів.');

        $exactMax = $this->makeValidPost(['title' => str_repeat('ї', 150)]);
        verify($exactMax->validate())->true();

        $normalized = $this->makeValidPost([
            'title' => "   <script>alert(1)</script>Білки   &   жири\tу раціоні   ",
        ]);
        verify($normalized->validate())->true();
        verify($normalized->title)->equals('Білки & жири у раціоні');
    }

    public function testContentNormalizationMinWordsAndSafeHtml(): void
    {
        $tooShort = $this->makeValidPost([
            'content' => 'Лише три слова.',
        ]);
        verify($tooShort->validate())->false();
        verify($tooShort->getFirstError('content'))
            ->equals('Текст публікації має містити щонайменше 10 слів (зараз: 3). Будь ласка, доповніть текст статті.');

        $rawHtml = "  <strong>Корисний</strong> <em>раціон</em>: цукру <5 г & багато клітковини.\r\n\r\n\r\n"
            . "<ul>\n<li>Яблуко та вівсянка</li>\n<li>Горіхи й насіння чіа</li>\n</ul>"
            . "<script>alert('xss')</script><p onclick=\"evil()\">Смачного щодня!</p>  ";

        $post = $this->makeValidPost(['content' => $rawHtml]);
        verify($post->validate())->true();
        verify($post->content)->stringNotContainsString('<script>');
        verify($post->content)->stringNotContainsString('onclick');
        verify($post->content)->stringContainsString('<strong>Корисний</strong>');
        verify($post->content)->stringContainsString('<em>раціон</em>');
        verify($post->content)->stringContainsString('цукру <5 г & багато клітковини');

        $rendered = $post->renderContent();
        verify($rendered)->stringContainsString('<strong>Корисний</strong>');
        verify($rendered)->stringContainsString('<ul>');
        verify($rendered)->stringNotContainsString("<ul><br");
        verify($rendered)->stringNotContainsString('<script>');

        $plain = $post->getPlainText();
        verify($plain)->stringContainsString('Яблуко та вівсянка Горіхи');
        verify($plain)->stringContainsString('цукру <5 г & багато клітковини');
        verify($plain)->stringNotContainsString('<strong>');
    }

    public function testDateFormatAndForeignKeyValidation(): void
    {
        $badDate = $this->makeValidPost(['published_at' => '28.12.2026']);
        verify($badDate->validate())->false();
        verify($badDate->getFirstError('published_at'))
            ->equals('Дата публікації повинна бути у форматі РРРР-ММ-ДД.');

        $badRelations = $this->makeValidPost([
            'category_id' => 999,
            'tagIds' => [1, 999],
        ]);
        $badRelations->author_id = 999;

        verify($badRelations->validate())->false();
        verify($badRelations->errors)->arrayHasKey('category_id');
        verify($badRelations->errors)->arrayHasKey('author_id');
        verify($badRelations->errors)->arrayHasKey('tagIds');
    }

    public function testDatabaseIntegrityConstraintRejectsInvalidForeignKey(): void
    {
        $post = $this->makeValidPost(['category_id' => 999999]);

        $this->expectException(IntegrityException::class);
        $post->save(false);
    }

    public function testImageValidationUploadAndDelete(): void
    {
        $pngPath = tempnam(sys_get_temp_dir(), 'test_img_');
        $txtPath = tempnam(sys_get_temp_dir(), 'test_txt_');
        $prevWebroot = Yii::getAlias('@webroot', false);
        $uploadedRelative = null;

        try {
            $pngBinary = base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
                true,
            );
            file_put_contents($pngPath, $pngBinary);
            file_put_contents($txtPath, 'plain text instead of image');

            Yii::setAlias('@webroot', Yii::getAlias('@app/web'));
            $badExtPost = $this->makeValidPost();
            $badExtPost->imageFile = $this->makeUploadedFile($txtPath, 'notes.txt', 'text/plain');
            verify($badExtPost->validate(['imageFile']))->false();
            verify($badExtPost->getFirstError('imageFile'))
                ->equals('Дозволені лише зображення у форматах: jpg, jpeg, png, webp.');


            $tooBigPost = $this->makeValidPost();
            $tooBigPost->imageFile = $this->makeUploadedFile(
                $pngPath,
                'huge.png',
                'image/png',
                Post::MAX_IMAGE_SIZE + 1,
            );
            verify($tooBigPost->validate(['imageFile']))->false();
            verify($tooBigPost->getFirstError('imageFile'))
                ->equals('Розмір зображення не може перевищувати 5 МБ.');

            // Помилка запису файлу повертає false і додає помилку
            $failSavePost = $this->makeValidPost();
            $failSavePost->imageFile = $this->makeUploadedFile($pngPath, 'ok.png', 'image/png', null, false);
            verify($failSavePost->uploadImage())->false();
            verify($failSavePost->getFirstError('imageFile'))
                ->equals('Не вдалося зберегти файл зображення на сервері.');
            $post = $this->makeValidPost();
            $post->imageFile = $this->makeUploadedFile($pngPath, 'cover.png', 'image/png');
            verify($post->validate())->true();

            $uploadedRelative = $post->uploadImage();
            verify(is_string($uploadedRelative))->true();
            verify($uploadedRelative)->stringStartsWith('uploads/post_');
            verify($uploadedRelative)->stringEndsWith('.png');
            verify($post->image)->equals($uploadedRelative);

            $fullPath = Yii::getAlias('@webroot/uploads') . DIRECTORY_SEPARATOR . basename($uploadedRelative);
            verify(is_file($fullPath))->true();

            $post->deleteImageFile($uploadedRelative);
            verify(is_file($fullPath))->false();
            $uploadedRelative = null;
        } finally {
            if (is_string($uploadedRelative)) {
                (new Post())->deleteImageFile($uploadedRelative);
            }
            if ($prevWebroot !== false) {
                Yii::setAlias('@webroot', $prevWebroot);
            }
            @unlink($pngPath);
            @unlink($txtPath);
        }
    }

    public function testTransactionRollbackCancelsPostAndTags(): void
    {
        $initialPostCount = (int) Post::find()->count();
        $initialTagLinks = (int) PostTag::find()->count();

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $post = $this->makeValidPost([
                'title' => 'Тимчасова стаття для перевірки відкату',
                'tagIds' => [1, 2],
            ]);
            verify($post->save())->true();
            $post->saveTags();

            verify((int) Post::find()->count())->equals($initialPostCount + 1);
            verify((int) PostTag::find()->where(['post_id' => $post->id])->count())->equals(2);

            $transaction->rollBack();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }

        verify((int) Post::find()->count())->equals($initialPostCount);
        verify((int) PostTag::find()->count())->equals($initialTagLinks);
    }

    private function makeValidPost(array $overrides = []): Post
    {
        $post = new Post(array_merge([
            'title' => 'Корисний сніданок за п’ять хвилин',
            'content' => self::VALID_CONTENT,
            'published_at' => '2026-12-15',
            'category_id' => 1,
        ], $overrides));
        $post->author_id = 1;

        return $post;
    }

    private function makeUploadedFile(
        string $tempName,
        string $name,
        string $type,
        ?int $size = null,
        bool $allowSave = true,
    ): UploadedFile {
        return new class ($tempName, $name, $type, $size ?? filesize($tempName), $allowSave) extends UploadedFile {
            private bool $allowSave;

            public function __construct(string $tempName, string $name, string $type, int $size, bool $allowSave)
            {
                $this->tempName = $tempName;
                $this->name = $name;
                $this->type = $type;
                $this->size = $size;
                $this->error = UPLOAD_ERR_OK;
                $this->allowSave = $allowSave;
            }

            public function saveAs($file, $deleteTempFile = true): bool
            {
                if (!$this->allowSave) {
                    return false;
                }

                return copy($this->tempName, $file);
            }
        };
    }
}