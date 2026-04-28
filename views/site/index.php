<?php

/** @var yii\web\View $this */
/** @var app\models\LogFilterForm $filter */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var array $chartData */
/** @var array $osList */
/** @var array $architectureList */

use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\ActiveForm;

$this->title = 'Nginx Log Analyzer';

$osItems = array_combine($osList, $osList);
$architectureItems = array_combine($architectureList, $architectureList);
$chartJson = Json::htmlEncode($chartData);
?>

<div class="dashboard">
    <div class="dashboard-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p>Аналитика запросов nginx по датам, браузерам, ОС и архитектуре.</p>
        </div>
    </div>

    <section class="filter-panel">
        <?php $form = ActiveForm::begin([
            'method' => 'get',
            'action' => ['site/index'],
            'options' => ['class' => 'row gy-3 gx-3 align-items-center'],
        ]); ?>

        <div class="col-md-3">
            <?= $form->field($filter, 'dateFrom')->input('date')->label('Дата от') ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($filter, 'dateTo')->input('date')->label('Дата до') ?>
        </div>
        <div class="col-md-2">
            <?= $form->field($filter, 'os')->dropDownList($osItems, ['prompt' => 'Все'])->label('ОС') ?>
        </div>
        <div class="col-md-2">
            <?= $form->field($filter, 'architecture')->dropDownList($architectureItems, ['prompt' => 'Все'])->label('Архитектура') ?>
        </div>
        <div class="col-md-2 filter-actions">
            <?= Html::submitButton('Применить', ['class' => 'btn btn-primary w-100']) ?>
            <?= Html::a('Сбросить', ['site/index'], ['class' => 'btn btn-outline-secondary w-100']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </section>

    <section class="charts-grid">
        <div class="chart-panel">
            <h2>Запросы по дням</h2>
            <canvas id="requestsChart" height="120"></canvas>
        </div>
        <div class="chart-panel">
            <h2>Доля топ-3 браузеров</h2>
            <canvas id="browserShareChart" height="120"></canvas>
        </div>
    </section>

    <section class="table-panel">
        <h2>Сводка по дням</h2>
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-striped table-hover align-middle'],
            'layout' => "{items}\n{pager}",
            'emptyText' => 'Нет данных. Импортируйте лог командой yii log/import.',
            'columns' => [
                [
                    'attribute' => 'date',
                    'label' => 'Дата',
                ],
                [
                    'attribute' => 'requests',
                    'label' => 'Число запросов',
                    'format' => 'integer',
                ],
                [
                    'attribute' => 'top_url',
                    'label' => 'Самый популярный URL',
                    'contentOptions' => ['class' => 'url-cell'],
                ],
                [
                    'attribute' => 'top_browser',
                    'label' => 'Самый популярный браузер',
                ],
            ],
        ]); ?>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
const chartData = <?= $chartJson ?>;
const palette = ['#2563eb', '#16a34a', '#d97706'];

new Chart(document.getElementById('requestsChart'), {
    type: 'line',
    data: {
        labels: chartData.labels,
        datasets: [{
            label: 'Запросы',
            data: chartData.requests,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.12)',
            fill: true,
            tension: 0.25
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});

new Chart(document.getElementById('browserShareChart'), {
    type: 'line',
    data: {
        labels: chartData.labels,
        datasets: Object.entries(chartData.browserShares).map(([browser, values], index) => ({
            label: browser,
            data: values,
            borderColor: palette[index] || '#64748b',
            backgroundColor: 'transparent',
            tension: 0.25
        }))
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                ticks: { callback: value => value + '%' }
            }
        }
    }
});
</script>
