<?php

namespace app\models;

use DateTimeImmutable;
use yii\base\Model;

class LogFilterForm extends Model
{
    public $dateFrom;
    public $dateTo;
    public $os;
    public $architecture;

    public function rules()
    {
        return [
            [['dateFrom', 'dateTo'], 'date', 'format' => 'php:Y-m-d'],
            [['os', 'architecture'], 'string'],
            ['dateTo', 'validateDateRange'],
        ];
    }

    public function validateDateRange($attribute)
    {
        if ($this->dateFrom === null || $this->dateFrom === '' || $this->dateTo === null || $this->dateTo === '') {
            return;
        }

        $from = new DateTimeImmutable($this->dateFrom);
        $to = new DateTimeImmutable($this->dateTo);
        if ($to < $from) {
            $this->addError($attribute, 'Дата "до" не может быть меньше даты "от".');
            return;
        }

        if ($from->modify('+1 year') < $to) {
            $this->addError($attribute, 'Диапазон дат не должен превышать 1 год.');
        }
    }

    public function applyTo($query)
    {
        if ($this->dateFrom) {
            $query->andWhere(['>=', 'request_date', $this->dateFrom]);
        }

        if ($this->dateTo) {
            $query->andWhere(['<=', 'request_date', $this->dateTo]);
        }

        if ($this->os) {
            $query->andWhere(['os' => $this->os]);
        }

        if ($this->architecture) {
            $query->andWhere(['architecture' => $this->architecture]);
        }

        return $query;
    }
}
