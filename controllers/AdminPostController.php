<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Post;
use app\models\PostSearch;
use app\models\ReviewJsonFile;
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
use Throwable;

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

            $transaction = Yii::$app->db->beginTransaction();
            $uploadedPath = null;

            try {
                if (!$model->validate()) {
                    $transaction->rollBack();
                } else {
                    $uploadedPath = $model->uploadImage();

                    if ($uploadedPath === false || !$model->save(false)) {
                        $transaction->rollBack();
                        if (is_string($uploadedPath)) {
                            $model->deleteImageFile($uploadedPath);
                            $model->image = null;
                        }
                    } else {
                        $model->saveTags();
                        $transaction->commit();

                        Yii::$app->session->setFlash('success', 'Статтю успішно створено.');
                        return $this->redirect(['index']);
                    }
                }
            } catch (Throwable $e) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                if (is_string($uploadedPath)) {
                    $model->deleteImageFile($uploadedPath);
                    $model->image = null;
                }
                Yii::error($e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Не вдалося зберегти статтю. Усі зміни скасовано.');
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

            $transaction = Yii::$app->db->beginTransaction();
            $uploadedPath = null;

            try {
                if (!$model->validate()) {
                    $transaction->rollBack();
                } else {
                    $uploadedPath = $model->uploadImage();

                    if ($uploadedPath === false || !$model->save(false)) {
                        $transaction->rollBack();
                        if (is_string($uploadedPath)) {
                            $model->deleteImageFile($uploadedPath);
                            $model->image = $oldImage;
                        }
                    } else {
                        $model->saveTags();
                        $transaction->commit();

                        if (is_string($uploadedPath) && $oldImage !== null && $oldImage !== $uploadedPath) {
                            $model->deleteImageFile($oldImage);
                        }

                        Yii::$app->session->setFlash('success', 'Статтю успішно оновлено.');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }
            } catch (Throwable $e) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                if (is_string($uploadedPath)) {
                    $model->deleteImageFile($uploadedPath);
                    $model->image = $oldImage;
                }
                Yii::error($e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Не вдалося оновити статтю. Усі зміни скасовано.');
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
            if (!(new ReviewJsonFile())->sync()) {
                Yii::error('Не вдалося оновити JSON-файл відгуків', __METHOD__);
            }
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