<?php

declare(strict_types=1);

namespace app\models;

use app\components\SearchHelper;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class PostSearch extends Model
{
    public $id;
    public $title;
    public $category_id;
    public $published_at;

    public function rules(): array
    {
        return [
            [['id', 'category_id'], 'integer'],
            [['title', 'published_at'], 'trim'],
            [['title'], 'string', 'max' => 150],
            [['published_at'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function search(array $params, ?int $authorId = null): ActiveDataProvider
    {
        $query = Post::find()->with(['category', 'tags']);

        if ($authorId !== null) {
            $query->andWhere(['author_id' => $authorId]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 10,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'category_id' => $this->category_id,
            'published_at' => $this->published_at,
        ]);
        $query->andFilterWhere(SearchHelper::like('title', (string) $this->title));

        return $dataProvider;
    }
}