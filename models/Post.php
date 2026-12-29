<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;
use yii\helpers\HtmlPurifier;
use RuntimeException;

/**
 * @property int $id
 * @property string $title
 * @property string $content
 * @property string|null $image
 * @property string $published_at
 * @property int $category_id
 * @property int $author_id
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Category $category
 * @property User $author
 * @property PostTag[] $postTags
 * @property Tag[] $tags
 * @property Comment[] $comments
 * @property Comment[] $rootComments
 * @property Review[] $reviews
 * @property Review[] $approvedReviews
 */
class Post extends ActiveRecord
{
    public const MIN_WORDS = 10;
    public const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5 MB
    public const ALLOWED_HTML = 'p,br,strong,b,em,i,ul,ol,li';

    /** @var array<int>|string */
    public $tagIds = [];

    /** @var UploadedFile|string|null */
    public $imageFile = null;

    public static function tableName(): string
    {
        return '{{%posts}}';
    }

    public function rules(): array
    {
        return [
            ['title', 'filter', 'filter' => [self::class, 'sanitizeTitle']],
            ['title', 'filter', 'filter' => [self::class, 'normalizeTitle']],
            ['content', 'filter', 'filter' => [self::class, 'sanitizeContent']],
            ['content', 'filter', 'filter' => [self::class, 'normalizeContent']],

            [
                ['title', 'content', 'published_at', 'category_id'],
                'required',
                'message' => 'Поле «{attribute}» є обов’язковим для заповнення.',
            ],

            [
                'title',
                'string',
                'min' => 5,
                'max' => 150,
                'encoding' => 'UTF-8',
                'tooShort' => 'Заголовок має містити щонайменше 5 символів.',
                'tooLong' => 'Заголовок не може перевищувати 150 символів.',
            ],

            ['content', 'string'],
            ['content', 'validateMinWords'],

            [
                'published_at',
                'date',
                'format' => 'php:Y-m-d',
                'message' => 'Дата публікації повинна бути у форматі РРРР-ММ-ДД.',
            ],

            ['category_id', 'integer'],
            [
                'category_id',
                'exist',
                'skipOnError' => true,
                'targetClass' => Category::class,
                'targetAttribute' => ['category_id' => 'id'],
            ],

            ['!author_id', 'required'],
            ['!author_id', 'integer'],
            [
                '!author_id',
                'exist',
                'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['author_id' => 'id'],
            ],

            ['image', 'string', 'max' => 255],
            [
                'imageFile',
                'file',
                'skipOnEmpty' => true,
                'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
                'checkExtensionByMimeType' => true,
                'maxSize' => self::MAX_IMAGE_SIZE,
                'wrongExtension' => 'Дозволені лише зображення у форматах: {extensions}.',
                'tooBig' => 'Розмір зображення не може перевищувати 5 МБ.',
            ],

            [
                'tagIds',
                'filter',
                'filter' => static function ($value): array {
                    if (!is_array($value)) {
                        return [];
                    }
                    return array_values(array_unique(array_filter(array_map('intval', $value))));
                },
            ],
            ['tagIds', 'each', 'rule' => ['exist', 'targetClass' => Tag::class, 'targetAttribute' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'title' => 'Заголовок статті',
            'content' => 'Текст публікації',
            'image' => 'Зображення',
            'imageFile' => 'Зображення статті',
            'published_at' => 'Дата публікації',
            'category_id' => 'Категорія',
            'author_id' => 'Автор',
            'tagIds' => 'Мітки',
            'created_at' => 'Створено',
            'updated_at' => 'Оновлено',
        ];
    }

    /**
     * Видаляє зайві пробіли з країв і згортає послідовності пробілів усередині заголовка в один.
     */
    public static function normalizeTitle($value): string
    {
        $title = trim((string) $value);
        return preg_replace('/\s+/u', ' ', $title) ?? $title;
    }

    /**
     * Очищає краї тексту, зберігаючи абзаци та переноси рядків.
     */
    public static function normalizeContent($value): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $value);
        $lines = array_map(
            static fn(string $line): string => trim(preg_replace('/[ \t]+/u', ' ', $line) ?? $line),
            explode("\n", $text),
        );
        $text = implode("\n", $lines);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Перевіряє мінімальний обсяг тексту (не менше 10 слів з підтримкою Unicode).
     */
    public function validateMinWords(string $attribute): void
    {
        $plainText = $this->getPlainText();
        preg_match_all('/\p{L}+(?:[\'’\-][\p{L}\p{N}]+)*/u', $plainText, $matches);
        $wordCount = count($matches[0]);

        if ($wordCount < self::MIN_WORDS) {
            $this->addError(
                $attribute,
                'Текст публікації має містити щонайменше ' . self::MIN_WORDS
                . " слів (зараз: {$wordCount}). Будь ласка, доповніть текст статті.",
            );
        }
    }

    /**
     * Зберігає завантажене зображення у web/uploads/ з унікальним іменем і записує шлях у $this->image.
     * Повертає відносний шлях нового файлу, null якщо файл не передавався, або false у разі помилки запису.
     */
    public function uploadImage(): string|null|false
    {
        if (!$this->imageFile instanceof UploadedFile) {
            return null;
        }

        $uploadDir = Yii::getAlias('@webroot/uploads');
        FileHelper::createDirectory($uploadDir);

        $extension = strtolower($this->imageFile->extension);
        $filename = 'post_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!$this->imageFile->saveAs($fullPath)) {
            $this->addError('imageFile', 'Не вдалося зберегти файл зображення на сервері.');
            return false;
        }

        $relativePath = 'uploads/' . $filename;
        $this->image = $relativePath;
        $this->imageFile = null;

        return $relativePath;
    }

    /**
     * Повертає публічний URL зображення для відображення в <img src="...">.
     */
    public function getImageUrl(): ?string
    {
        if ($this->image === null || trim($this->image) === '') {
            return null;
        }

        return Yii::getAlias('@web/' . ltrim($this->image, '/'));
    }

    /**
     * Безпечно видаляє файл зображення з web/uploads/ (захист від path traversal через basename()).
     */
    public function deleteImageFile(?string $relativePath = null): void
    {
        $path = $relativePath ?? $this->image;
        if ($path === null || trim($path) === '') {
            return;
        }

        $file = Yii::getAlias('@webroot/uploads') . DIRECTORY_SEPARATOR . basename($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function isOwnedBy(int|string|null $userId): bool
    {
        return $userId !== null && (int) $this->author_id === (int) $userId;
    }

    public function loadTagIds(): void
    {
        $this->tagIds = array_map('intval', $this->getTags()->select('id')->column());
    }

    public function saveTags(): void
    {
        PostTag::deleteAll(['post_id' => $this->id]);

        $ids = is_array($this->tagIds) ? $this->tagIds : [];
        foreach ($ids as $tagId) {
            $link = new PostTag([
                'post_id' => (int) $this->id,
                'tag_id' => (int) $tagId,
            ]);
            if (!$link->save(false)) {
                throw new RuntimeException('Не вдалося зберегти зв’язок статті з міткою.');
            }
        }
    }
    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    public function getAuthor()
    {
        return $this->hasOne(User::class, ['id' => 'author_id']);
    }

    public function getPostTags()
    {
        return $this->hasMany(PostTag::class, ['post_id' => 'id']);
    }

    public function getTags()
    {
        return $this->hasMany(Tag::class, ['id' => 'tag_id'])
            ->viaTable('{{%post_tags}}', ['post_id' => 'id']);
    }

    public function getComments()
    {
        return $this->hasMany(Comment::class, ['post_id' => 'id'])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    public function getRootComments()
    {
        return $this->hasMany(Comment::class, ['post_id' => 'id'])
            ->andWhere(['parent_id' => null])
            ->orderBy(['created_at' => SORT_ASC]);
    }

    public function getReviews()
    {
        return $this->hasMany(Review::class, ['post_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    public function getApprovedReviews()
    {
        return $this->hasMany(Review::class, ['post_id' => 'id'])
            ->published()
            ->orderBy(['created_at' => SORT_DESC]);
    }
    /**
     * Прибирає всі HTML-теги та повертає звичайний текст (без &amp;, &lt;, &gt;).
     */
    public static function sanitizeTitle($value): string
    {
        $clean = HtmlPurifier::process((string) $value, [
            'HTML.Allowed' => '',
        ]);

        return html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    /**
     * Текст статті як масив абзаців у вигляді простого тексту
     *
     * @return string[]
     */
    public static function sanitizeContent($value): string
    {
        $clean = HtmlPurifier::process((string) $value, [
            'HTML.Allowed' => self::ALLOWED_HTML,
        ]);

        return preg_replace_callback(
            '~&amp;|&gt;|&lt;(?![a-z/!?])~i',
            static fn(array $m): string => htmlspecialchars_decode($m[0]),
            $clean,
        ) ?? $clean;
    }

    /**
     * Безпечний HTML для стилізування тексту
     */
    public function renderContent(): string
    {
        $html = HtmlPurifier::process((string) $this->content, [
            'HTML.Allowed' => self::ALLOWED_HTML,
            'AutoFormat.AutoParagraph' => true,
            'AutoFormat.RemoveEmpty' => true,
        ]);

        return preg_replace_callback(
            '~<p\b[^>]*>(.*?)</p>~s',
            static fn(array $m): string => '<p>' . nl2br(trim($m[1]), false) . '</p>',
            $html,
        ) ?? $html;
    }

    /**
     * Чистий текст без тегів.
     */
    public function getPlainText(): string
    {
        $spaced = preg_replace('~</?(?:p|br|li|ul|ol)\b[^>]*>~i', ' ', (string) $this->content)
            ?? (string) $this->content;
        $spaced = preg_replace('~<(?![a-z/!?])~i', '&lt;', $spaced) ?? $spaced;
        $decoded = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');
    }
}