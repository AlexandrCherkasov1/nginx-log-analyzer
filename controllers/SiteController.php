<?php

namespace app\controllers;

use app\models\LogEntry;
use app\models\LogFilterForm;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use app\models\ContactForm;
use yii\data\ArrayDataProvider;
use yii\data\Sort;
use yii\db\Query;

class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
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
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        $filter = new LogFilterForm();
        $filter->load(Yii::$app->request->get());
        $filter->validate();

        $baseQuery = LogEntry::find();
        if (!$filter->hasErrors()) {
            $filter->applyTo($baseQuery);
        }

        $dailyRows = (clone $baseQuery)
            ->select(['date' => 'request_date', 'requests' => 'COUNT(*)'])
            ->groupBy('request_date')
            ->orderBy('request_date')
            ->asArray()
            ->all();

        $topUrls = $this->findTopValueByDate((clone $baseQuery), 'url');
        $topBrowsersByDate = $this->findTopValueByDate((clone $baseQuery), 'browser');
        $tableRows = [];
        $dailyTotals = [];

        foreach ($dailyRows as $row) {
            $date = $row['date'];
            $requests = (int)$row['requests'];
            $dailyTotals[$date] = $requests;
            $tableRows[] = [
                'date' => $date,
                'requests' => $requests,
                'top_url' => $topUrls[$date] ?? '',
                'top_browser' => $topBrowsersByDate[$date] ?? '',
            ];
        }

        $sort = new Sort([
            'attributes' => ['date', 'requests', 'top_url', 'top_browser'],
            'defaultOrder' => ['date' => SORT_ASC],
        ]);

        $dataProvider = new ArrayDataProvider([
            'allModels' => $tableRows,
            'sort' => $sort,
            'pagination' => [
                'pageSize' => 30,
            ],
        ]);

        $topBrowsers = (clone $baseQuery)
            ->select(['browser', 'requests' => 'COUNT(*)'])
            ->groupBy('browser')
            ->orderBy(['requests' => SORT_DESC])
            ->limit(3)
            ->asArray()
            ->all();

        $topBrowserNames = array_column($topBrowsers, 'browser');
        $browserShareRows = [];
        if ($topBrowserNames !== []) {
            $browserShareRows = (clone $baseQuery)
                ->select(['date' => 'request_date', 'browser', 'requests' => 'COUNT(*)'])
                ->andWhere(['browser' => $topBrowserNames])
                ->groupBy(['request_date', 'browser'])
                ->orderBy('request_date')
                ->asArray()
                ->all();
        }

        return $this->render('index', [
            'filter' => $filter,
            'dataProvider' => $dataProvider,
            'chartData' => $this->buildChartData($dailyRows, $dailyTotals, $topBrowserNames, $browserShareRows),
            'osList' => $this->getDistinctValues('os'),
            'architectureList' => $this->getDistinctValues('architecture'),
        ]);
    }

    private function findTopValueByDate($query, string $column): array
    {
        $rows = $query
            ->select(['date' => 'request_date', $column, 'requests' => 'COUNT(*)'])
            ->groupBy(['request_date', $column])
            ->orderBy(['request_date' => SORT_ASC, 'requests' => SORT_DESC])
            ->asArray()
            ->all();

        $result = [];
        foreach ($rows as $row) {
            if (!isset($result[$row['date']])) {
                $result[$row['date']] = $row[$column];
            }
        }

        return $result;
    }

    private function buildChartData(array $dailyRows, array $dailyTotals, array $topBrowserNames, array $browserShareRows): array
    {
        $labels = array_column($dailyRows, 'date');
        $browserShares = [];
        foreach ($topBrowserNames as $browser) {
            $browserShares[$browser] = array_fill_keys($labels, 0);
        }

        foreach ($browserShareRows as $row) {
            $date = $row['date'];
            $browser = $row['browser'];
            if (!isset($browserShares[$browser][$date]) || empty($dailyTotals[$date])) {
                continue;
            }
            $browserShares[$browser][$date] = round(((int)$row['requests'] / $dailyTotals[$date]) * 100, 2);
        }

        return [
            'labels' => $labels,
            'requests' => array_map('intval', array_column($dailyRows, 'requests')),
            'browserShares' => array_map(static function (array $values) use ($labels) {
                return array_map(static fn ($date) => $values[$date], $labels);
            }, $browserShares),
        ];
    }

    private function getDistinctValues(string $column): array
    {
        return (new Query())
            ->select($column)
            ->from(LogEntry::tableName())
            ->where(['not', [$column => null]])
            ->andWhere(['<>', $column, ''])
            ->distinct()
            ->orderBy($column)
            ->column();
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->contact(Yii::$app->params['adminEmail'])) {
            Yii::$app->session->setFlash('contactFormSubmitted');

            return $this->refresh();
        }
        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout()
    {
        return $this->render('about');
    }
}
