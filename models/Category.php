<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 *
 * @property Post[] $posts
 */
class Category extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%categories}}';
    }

    public function rules()
    {
        return [
            [['name', 'slug'], 'required'],
            [['name', 'slug'], 'string', 'max' => 100],
            [['description'], 'string', 'max' => 255],
            [['name'], 'unique'],
            [['slug'], 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Назва категорії',
            'slug' => 'URL-ідентифікатор (slug)',
            'description' => 'Опис категорії',
        ];
    }

    public function getPosts()
    {
        return $this->hasMany(Post::class, ['category_id' => 'id']);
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