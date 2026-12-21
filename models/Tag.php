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
            [['name', 'slug'], 'required'],
            [['name', 'slug'], 'string', 'max' => 50],
            [['name'], 'unique'],
            [['slug'], 'unique'],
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
            $this->slug = trim($slug, '-');
        }

        return parent::beforeValidate();
    }
}