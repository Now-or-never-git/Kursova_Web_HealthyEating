<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Post;
use app\models\PostSearch;
use app\models\Tag;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ForbiddenHttpException;

class AdminPostController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $searchModel = new PostSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'categories' => $this->getCategoryList(),
        ]);
    }

    public function actionView(int $id): string
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate(): Response|string
    {
        $model = new Post();
        $model->published_at = date('Y-m-d');

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->author_id = (int) Yii::$app->user->id;

            if ($model->save()) {
                $model->saveTags();
                Yii::$app->session->setFlash('success', 'Статтю успішно створено.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'categories' => $this->getCategoryList(),
            'tags' => $this->getTagList(),
        ]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findModel($id);
        $this->ensureAuthor($model);
        $model->loadTagIds();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            $model->saveTags();
            Yii::$app->session->setFlash('success', 'Статтю успішно оновлено.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'categories' => $this->getCategoryList(),
            'tags' => $this->getTagList(),
        ]);
    }

    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        $this->ensureAuthor($model);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Статтю видалено.');

        return $this->redirect(['index']);
    }
    protected function findModel(int $id): Post
    {
        $model = Post::find()->with(['category', 'author', 'tags'])->where(['id' => $id])->one();
        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Запитану статтю не знайдено.');
    }
    protected function ensureAuthor(Post $model): void
    {
        if (!$model->isOwnedBy(Yii::$app->user->id)) {
            throw new ForbiddenHttpException('Ви можете редагувати або видаляти лише власні статті.');
        }
    }

    private function getCategoryList(): array
    {
        return ArrayHelper::map(Category::find()->orderBy(['name' => SORT_ASC])->all(), 'id', 'name');
    }

    private function getTagList(): array
    {
        return ArrayHelper::map(Tag::find()->orderBy(['name' => SORT_ASC])->all(), 'id', 'name');
    }
}