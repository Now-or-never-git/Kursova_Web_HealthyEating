<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\components\SearchHelper;
use app\models\Category;
use app\models\Comment;
use app\models\CommentForm;
use app\models\LoginForm;
use app\models\Post;
use app\models\PostTag;
use app\models\Review;
use app\models\SignupForm;
use app\models\Tag;
use yii\base\Security;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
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
                'only' => ['logout', 'delete-comment'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        // Видаляти коментар може лише автор статті, під якою його залишено.
                        'actions' => ['delete-comment'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => fn(): bool => $this->findComment((int) $this->request->get('id'))
                            ->post->isOwnedBy(Yii::$app->user->id),
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'delete-comment' => ['post'],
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
     * Головна сторінка: стрічка останніх опублікованих статей.
     * Підтримує пошук і фільтри з адреси: q (частина назви або мітки), category[] і tag[] (slug-и).
     * Усередині групи діє «або»: стаття підходить, якщо має хоча б одну з обраних
     * категорій / міток. Невідомий slug просто дає порожній результат.
     */
    public function actionIndex(?string $q = null): string
    {
        $q = trim((string) $q);
        $categories = $this->getSlugList('category');
        $tags = $this->getSlugList('tag');

        $query = $this->findPublishedPosts();
        if ($q !== '') {
            $search = ['or', SearchHelper::like('title', $q)];
            $tagName = ltrim($q, '#');
            if ($tagName !== '') {
                $search[] = [
                    'id' => PostTag::find()->select('post_id')->where([
                        'tag_id' => Tag::find()->select('id')->where(SearchHelper::like('name', $tagName)),
                    ]),
                ];
            }
            $query->andWhere($search);
        }
        if ($categories !== []) {
            $query->andWhere(['category_id' => Category::find()->select('id')->where(['slug' => $categories])]);
        }
        if ($tags !== []) {
            $query->andWhere([
                'id' => PostTag::find()->select('post_id')->where([
                    'tag_id' => Tag::find()->select('id')->where(['slug' => $tags]),
                ]),
            ]);
        }

        return $this->render('index', [
            'dataProvider' => $this->createPostsProvider($query),
            'hasFilters' => $q !== '' || $categories !== [] || $tags !== [],
        ]);
    }

    /**
     * Сторінка категорії: список її статей з пагінацією. Для неіснуючого slug — 404.
     */
    public function actionCategory(string $slug): string
    {
        $category = Category::findOne(['slug' => $slug]);
        if ($category === null) {
            throw new NotFoundHttpException('Категорію не знайдено.');
        }

        return $this->render('category', [
            'category' => $category,
            'dataProvider' => $this->createPostsProvider(
                $this->findPublishedPosts()->andWhere(['category_id' => $category->id]),
            ),
        ]);
    }

    /**
     * Сторінка окремої статті. Неіснуюча або ще не опублікована стаття — 404.
     * Сюди ж надсилається форма коментаря: реєстрація читачеві не потрібна.
     */
    public function actionView(int $id): Response|string
    {
        $post = $this->findPublishedPosts()->andWhere(['id' => $id])->one();
        if ($post === null) {
            throw new NotFoundHttpException('Статтю не знайдено.');
        }

        $comment = new Comment();
        if ($comment->load($this->request->post())) {
            $comment->post_id = $post->id;
            $comment->is_author = (int) $post->isOwnedBy(Yii::$app->user->id);

            if ($comment->save()) {
                Yii::$app->session->setFlash('commentSuccess', $comment->id);

                return $this->redirect(['site/view', 'id' => $post->id, '#' => 'comment-' . $comment->id]);
            }
        } else {
            $comment->parent_id = (int) $this->request->get('reply') ?: null;
        }

        return $this->renderPost($post, $comment, new CommentForm());
    }

    public function actionComment(int $id): Response|string
    {
        $post = $this->findPublishedPosts()->andWhere(['id' => $id])->one();
        if ($post === null) {
            throw new NotFoundHttpException('Статтю не знайдено.');
        }

        $model = new CommentForm();
        if ($model->load($this->request->post())) {
            $review = $model->save($post);
            if ($review === null) {
                return $this->renderPost($post, new Comment(), $model);
            }
            Yii::$app->session->setFlash('reviewId', $review->id);
        }

        // Редирект не дає надіслати відгук повторно при оновленні сторінки
        return $this->redirect(['site/view', 'id' => $post->id, '#' => 'reviews']);
    }

    /**
     * Статистика відгуків по опублікованих статтях.
     */
    public function actionStatistics(): string
    {
        $posts = $this->findPublishedPosts()->indexBy('id')->all();
        $ids = array_keys($posts);

        return $this->render('statistics', [
            'posts' => $posts,
            'stats' => Review::statsByPost($ids),
            'distribution' => Review::ratingDistribution($ids),
            'ranking' => array_intersect_key(Review::ranking(), $posts),
        ]);
    }

    /**
     * Видалення коментаря автором статті. Права перевіряє AccessControl у behaviors().
     * Відповіді на цей коментар видаляє сама база (ON DELETE CASCADE).
     */
    public function actionDeleteComment(int $id): Response
    {
        $comment = $this->findComment($id);
        $comment->delete();
        Yii::$app->session->setFlash('commentDeleted', 'Коментар видалено.');

        return $this->redirect(['site/view', 'id' => $comment->post_id, '#' => 'comments']);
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

    /**
     * Читає з GET параметр-масив slug-ів (напр. tag[]): лише непорожні рядки без повторів.
     *
     * @return string[]
     */
    private function getSlugList(string $param): array
    {
        $values = array_filter((array) $this->request->get($param), 'is_string');

        return array_values(array_unique(array_filter(
            array_map('trim', $values),
            static fn(string $slug): bool => $slug !== '',
        )));
    }

    private function renderPost(Post $post, Comment $comment, CommentForm $reviewForm): string
    {
        return $this->render('view', [
            'model' => $post,
            'comment' => $comment,
            'reviewForm' => $reviewForm,
            'result' => Review::findOne(['id' => Yii::$app->session->getFlash('reviewId'), 'post_id' => $post->id]),
        ]);
    }

    private function findComment(int $id): Comment
    {
        $comment = Comment::findOne($id);
        if ($comment === null) {
            throw new NotFoundHttpException('Коментар не знайдено.');
        }

        return $comment;
    }

    /**
     * Запит на опубліковані статті (дата публікації не в майбутньому), найновіші першими.
     */
    private function findPublishedPosts(): ActiveQuery
    {
        return Post::find()
            ->with(['category', 'author', 'tags'])
            ->where(['<=', 'published_at', date('Y-m-d')])
            ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    private function createPostsProvider(ActiveQuery $query): ActiveDataProvider
    {
        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 9, 'forcePageParam' => false],
        ]);
    }
}
