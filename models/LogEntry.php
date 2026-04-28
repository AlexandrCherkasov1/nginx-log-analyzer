<?php

namespace app\models;

use yii\db\ActiveRecord;

class LogEntry extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%log_entry}}';
    }

    public function rules()
    {
        return [
            [['ip', 'requested_at', 'request_date', 'url', 'user_agent'], 'required'],
            [['requested_at', 'request_date', 'created_at'], 'safe'],
            [['user_agent'], 'string'],
            [['ip'], 'string', 'max' => 45],
            [['url'], 'string', 'max' => 2048],
            [['os', 'browser'], 'string', 'max' => 100],
            [['architecture'], 'string', 'max' => 10],
        ];
    }
}
