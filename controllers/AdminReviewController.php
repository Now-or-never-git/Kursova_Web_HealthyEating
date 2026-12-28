<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Post;
use app\models\Review;
use app\models\ReviewJsonFile;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Модерація відгуків: автор бачить лише відгуки на власні статті.
 */
class AdminReviewController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'sync'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['approve', 'delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => fn(): bool => $this->findReview((int) $this->request->get('id'))
                            ->post->isOwnedBy(Yii::$app->user->id),
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'approve' => ['POST'],
                    'delete' => ['POST'],
                    'sync' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $query = Review::find()
            ->with('post')
            ->where(['post_id' => Post::find()->select('id')->where(['author_id' => Yii::$app->user->id])]);

        $pendingCount = (int) (clone $query)->andWhere(['moderation_status' => Review::STATUS_PENDING])->count();

        $query->orderBy(new Expression(
            'moderation_status = :pending DESC, created_at DESC',
            [':pending' => Review::STATUS_PENDING],
        ));

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'sort' => false,
                'pagination' => ['pageSize' => 20],
            ]),
            'pendingCount' => $pendingCount,
            'jsonStatus' => (new ReviewJsonFile())->compare(),
        ]);
    }

    public function actionSync(): Response
    {
        if ((new ReviewJsonFile())->sync()) {
            Yii::$app->session->setFlash('success', 'JSON-файл синхронізовано з базою даних.');
        } else {
            Yii::$app->session->setFlash('error', 'Не вдалося оновити JSON-файл відгуків.');
        }

        return $this->redirect(['index']);
    }

    public function actionApprove(int $id): Response
    {
        $review = $this->findPendingReview($id);
        $review->moderation_status = Review::STATUS_APPROVED;

        if ($review->save(true, ['moderation_status'])) {
            $this->syncJson();
            Yii::$app->session->setFlash('success', 'Відгук схвалено.');
        } else {
            Yii::$app->session->setFlash('error', 'Не вдалося схвалити відгук.');
        }

        return $this->redirect(['index']);
    }

    public function actionDelete(int $id): Response
    {
        if ($this->findPendingReview($id)->delete() !== false) {
            $this->syncJson();
            Yii::$app->session->setFlash('success', 'Відгук видалено.');
        }

        return $this->redirect(['index']);
    }

    private function findReview(int $id): Review
    {
        $review = Review::findOne($id);
        if ($review === null) {
            throw new NotFoundHttpException('Відгук не знайдено.');
        }

        return $review;
    }

    private function findPendingReview(int $id): Review
    {
        $review = $this->findReview($id);
        if ($review->moderation_status !== Review::STATUS_PENDING) {
            throw new ForbiddenHttpException('Модерувати можна лише відгуки, що чекають перевірки.');
        }

        return $review;
    }

    private function syncJson(): void
    {
        if (!(new ReviewJsonFile())->sync()) {
            Yii::error('Не вдалося оновити JSON-файл відгуків', __METHOD__);
        }
    }
}
