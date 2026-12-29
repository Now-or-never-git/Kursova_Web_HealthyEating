<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $post_id
 * @property int|null $parent_id
 * @property string $author_name
 * @property string $content
 * @property int $is_author
 * @property string $created_at
 *
 * @property Post $post
 * @property Comment|null $parent
 * @property Comment[] $replies
 */
class Comment extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%comments}}';
    }

    /**
     * Префікс «!» забороняє заповнювати атрибут із форми через load():
     * post_id та is_author задає лише код контролера.
     */
    public function rules()
    {
        return [
            // Спочатку очищення, щоб наступні правила перевіряли вже чистий текст
            ['author_name', 'filter', 'filter' => [self::class, 'cleanNickname']],
            ['content', 'filter', 'filter' => [self::class, 'cleanContent']],

            [
                ['!post_id', 'author_name', 'content'],
                'required',
                'message' => 'Поле «{attribute}» є обов’язковим для заповнення.',
            ],

            [
                'author_name',
                'string',
                'min' => 2,
                'max' => 50,
                'encoding' => 'UTF-8',
                'tooShort' => 'Нік має містити щонайменше 2 символи.',
                'tooLong' => 'Нік не може перевищувати 50 символів.',
            ],
            [
                'content',
                'string',
                'min' => 2,
                'max' => 2000,
                'encoding' => 'UTF-8',
                'tooShort' => 'Коментар має містити щонайменше 2 символи.',
                'tooLong' => 'Коментар не може перевищувати 2000 символів.',
            ],

            ['!post_id', 'integer'],
            [
                '!post_id',
                'exist',
                'skipOnError' => true,
                'targetClass' => Post::class,
                'targetAttribute' => ['post_id' => 'id'],
                'message' => 'Статтю не знайдено.',
            ],

            // Порожнє значення з форми означає «це не відповідь»
            ['parent_id', 'default', 'value' => null],
            ['parent_id', 'integer'],
            [
                'parent_id',
                'exist',
                'skipOnError' => true,
                'targetClass' => self::class,
                'targetAttribute' => ['parent_id' => 'id'],
                // Відповідати можна лише на коментар тієї самої статті
                'filter' => function ($query) {
                    $query->andWhere(['post_id' => $this->post_id]);
                },
                'message' => 'Коментар, на який ви відповідаєте, не знайдено.',
            ],

            ['!is_author', 'default', 'value' => 0],
            ['!is_author', 'boolean'],
        ];
    }

    /**
     * Нік: без HTML-тегів і невидимих символів, в один рядок.
     */
    public static function cleanNickname($value): string
    {
        return Post::normalizeTitle(self::stripUnsafe($value));
    }

    /**
     * Текст коментаря: без HTML-тегів і невидимих символів, зі збереженням абзаців.
     */
    public static function cleanContent($value): string
    {
        return Post::normalizeContent(self::stripUnsafe($value));
    }

    /**
     * Прибирає HTML-теги, керуючі та невидимі символи.
     * Знак «<» у звичайному тексті («цукру <5 г») залишається.
     * Це лише очищення: під час виводу все одно потрібен Html::encode().
     */
    private static function stripUnsafe($value): string
    {
        // Замість рядка могли надіслати масив
        if (!is_string($value)) {
            return '';
        }

        // Повторюємо, доки є що прибирати: «<<b>script>» після одного проходу дає «<script>»
        do {
            $value = preg_replace(
                '~<!--.*?-->|</?[a-z][^<>]*>|[^\P{Cc}\r\n\t]|[\x{200B}\x{2060}\x{FEFF}\x{202A}-\x{202E}]~isu',
                '',
                $value,
                -1,
                $count,
            );
        } while ($count > 0);

        // null означає пошкоджене кодування UTF-8
        return $value ?? '';
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'post_id' => 'Стаття',
            'parent_id' => 'Батьківський коментар',
            'author_name' => 'Ваш нік',
            'content' => 'Коментар',
            'is_author' => 'Автор статті',
            'created_at' => 'Дата створення',
        ];
    }

    public function getPost()
    {
        return $this->hasOne(Post::class, ['id' => 'post_id']);
    }

    public function getParent()
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    public function getReplies()
    {
        return $this->hasMany(self::class, ['parent_id' => 'id'])
            ->orderBy(['created_at' => SORT_ASC]);
    }
    /**
     * Кількість коментарів
     *
     * @param int[] $postIds
     * @return array<int, int>
     */
    public static function countsByPost(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        $rows = self::find()
            ->select(['post_id', 'comments_count' => 'COUNT(*)'])
            ->where(['post_id' => $postIds])
            ->groupBy('post_id')
            ->asArray()
            ->all();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['post_id']] = (int) $row['comments_count'];
        }

        return $counts;
    }
}