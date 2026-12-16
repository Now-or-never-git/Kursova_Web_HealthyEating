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

    public function rules()
    {
        return [
            [['post_id', 'author_name', 'content'], 'required'],
            [['post_id', 'parent_id'], 'integer'],
            [['is_author'], 'boolean'],
            [['is_author'], 'default', 'value' => 0],
            [['author_name'], 'trim'],
            [['author_name'], 'string', 'min' => 2, 'max' => 50],
            [['content'], 'trim'],
            [['content'], 'string', 'min' => 2, 'max' => 2000],
            [['created_at'], 'safe'],
            [['post_id'], 'exist', 'skipOnError' => true, 'targetClass' => Post::class, 'targetAttribute' => ['post_id' => 'id']],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['parent_id' => 'id']],
        ];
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
}