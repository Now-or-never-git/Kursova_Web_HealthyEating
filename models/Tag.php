<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 *
 * @property PostTag[] $postTags
 * @property Post[] $posts
 */
class Tag extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%tags}}';
    }

    public function rules()
    {
        return [
            [
                ['name'],
                'required',
                'message' => 'Поле «{attribute}» є обов’язковим для заповнення.',
            ],
            [
                ['slug'],
                'required',
                'whenClient' => 'function () { return false; }',
                'message' => 'Не вдалося згенерувати URL-ідентифікатор (slug). Введіть його вручну латиницею.',
            ],
            [['name', 'slug'], 'string', 'max' => 50],
            [
                ['slug'],
                'match',
                'pattern' => '/^[a-z0-9-]+$/',
                'message' => 'URL-ідентифікатор (slug) може містити лише малі латинські літери, цифри та дефіс.',
            ],
            [['name'], 'unique', 'message' => 'Мітка з такою назвою вже існує.'],
            [['slug'], 'unique', 'message' => 'Мітка з таким URL-ідентифікатором вже існує.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Мітка',
            'slug' => 'URL-ідентифікатор (slug)',
        ];
    }

    public function getPostTags()
    {
        return $this->hasMany(PostTag::class, ['tag_id' => 'id']);
    }

    public function getPosts()
    {
        return $this->hasMany(Post::class, ['id' => 'post_id'])
            ->viaTable('{{%post_tags}}', ['tag_id' => 'id']);
    }
    public function beforeValidate(): bool
    {
        if (is_string($this->name)) {
            $this->name = Post::normalizeTitle(Post::sanitizeTitle($this->name));
        }

        if (is_string($this->slug)) {
            $this->slug = trim($this->slug);
        }

        if (trim((string) $this->slug) === '' && trim((string) $this->name) !== '') {
            $map = [
                'а' => 'a',
                'б' => 'b',
                'в' => 'v',
                'г' => 'h',
                'ґ' => 'g',
                'д' => 'd',
                'е' => 'e',
                'є' => 'ie',
                'ж' => 'zh',
                'з' => 'z',
                'и' => 'y',
                'і' => 'i',
                'ї' => 'i',
                'й' => 'i',
                'к' => 'k',
                'л' => 'l',
                'м' => 'm',
                'н' => 'n',
                'о' => 'o',
                'п' => 'p',
                'р' => 'r',
                'с' => 's',
                'т' => 't',
                'у' => 'u',
                'ф' => 'f',
                'х' => 'kh',
                'ц' => 'ts',
                'ч' => 'ch',
                'ш' => 'sh',
                'щ' => 'shch',
                'ь' => '',
                'ю' => 'iu',
                'я' => 'ia',
                '’' => '',
                "'" => '',
            ];
            $slug = strtr(mb_strtolower(trim((string) $this->name)), $map);
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
            $this->slug = trim(substr(trim($slug, '-'), 0, 50), '-');
        }

        return parent::beforeValidate();
    }
}