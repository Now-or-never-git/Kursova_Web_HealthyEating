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
use yii\web\UploadedFile;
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
        $dataProvider = $searchModel->search(
            $this->request->queryParams,
            (int) Yii::$app->user->id,
        );

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'categories' => $this->getCategoryList(),
        ]);
    }

    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        $this->ensureAuthor($model);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $model = new Post();
        $model->published_at = date('Y-m-d');

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->author_id = (int) Yii::$app->user->id;
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');

            if ($model->validate()) {
                $uploadedPath = $model->uploadImage();
                if ($uploadedPath !== false && $model->save(false)) {
                    $model->saveTags();
                    Yii::$app->session->setFlash('success', 'Статтю успішно створено.');
                    return $this->redirect(['index']);
                }

                if (is_string($uploadedPath)) {
                    $model->deleteImageFile($uploadedPath);
                }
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
        $oldImage = $model->image;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');

            if ($model->validate()) {
                $uploadedPath = $model->uploadImage();
                if ($uploadedPath !== false && $model->save(false)) {
                    $model->saveTags();
                    if (is_string($uploadedPath) && $oldImage !== null && $oldImage !== $uploadedPath) {
                        $model->deleteImageFile($oldImage);
                    }
                    Yii::$app->session->setFlash('success', 'Статтю успішно оновлено.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }

                if (is_string($uploadedPath)) {
                    $model->deleteImageFile($uploadedPath);
                    $model->image = $oldImage;
                }
            }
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
        $imagePath = $model->image;

        if ($model->delete() !== false) {
            $model->deleteImageFile($imagePath);
            Yii::$app->session->setFlash('success', 'Статтю видалено.');
        }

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