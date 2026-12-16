<?php

namespace app\models;

use yii\db\ActiveRecord;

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
    public static function tableName()
    {
        return '{{%posts}}';
    }

    public function rules()
    {
        return [
            [['title', 'content', 'published_at', 'category_id'], 'required'],
            [['content'], 'string'],
            [['category_id', 'author_id'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['published_at'], 'date', 'format' => 'php:Y-m-d'],
            [['title'], 'string', 'min' => 5, 'max' => 150],
            [['image'], 'string', 'max' => 255],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id']],
            [['author_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['author_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Заголовок статті',
            'content' => 'Текст публікації',
            'image' => 'Зображення',
            'published_at' => 'Дата публікації',
            'category_id' => 'Категорія',
            'author_id' => 'Автор',
            'created_at' => 'Створено',
            'updated_at' => 'Оновлено',
        ];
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
            ->andWhere(['moderation_status' => Review::STATUS_PASSED])
            ->orderBy(['created_at' => SORT_DESC]);
    }
}