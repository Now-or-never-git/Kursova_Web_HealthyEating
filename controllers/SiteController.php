<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Category;
use app\models\LoginForm;
use app\models\Post;
use app\models\SignupForm;
use yii\base\Security;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
        ];
    }

    /**
     * Displays homepage.
     */
    public function actionIndex(?string $category = null): string
    {
        $query = Post::find()
            ->with(['category', 'author', 'tags'])
            ->where(['<=', 'published_at', date('Y-m-d')])
            ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC]);

        $activeCategory = null;
        if ($category !== null && $category !== '') {
            $activeCategory = Category::findOne(['slug' => $category]);
            if ($activeCategory === null) {
                throw new NotFoundHttpException('Категорію не знайдено.');
            }
            $query->andWhere(['category_id' => $activeCategory->id]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 9, 'forcePageParam' => false],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'activeCategory' => $activeCategory,
        ]);
    }

    /**
     * Реєстрація нового автора.
     */
    public function actionSignup(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new SignupForm();

        if ($model->load($this->request->post()) && $model->signup() !== null) {
            Yii::$app->session->setFlash(
                'success',
                'Реєстрація успішна! Тепер ви можете увійти у свій обліковий запис автора.',
            );

            return $this->redirect(['site/login']);
        }

        return $this->render('signup', ['model' => $model]);
    }

    /**
     * Вхід автора в систему.
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm($this->security);

        if ($model->load($this->request->post()) && $model->login()) {
            Yii::$app->session->setFlash(
                'success',
                'Вітаємо, ' . Yii::$app->user->identity->username . '! Ви увійшли як автор.',
            );

            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Вихід автора із системи.
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();
        Yii::$app->session->setFlash('info', 'Ви вийшли з облікового запису.');

        return $this->goHome();
    }
}