<?php

use yii\db\Migration;

class m260428_000001_create_log_entry_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%log_entry}}', [
            'id' => $this->primaryKey(),
            'ip' => $this->string(45)->notNull(),
            'requested_at' => $this->dateTime()->notNull(),
            'request_date' => $this->date()->notNull(),
            'url' => $this->string(2048)->notNull(),
            'user_agent' => $this->text()->notNull(),
            'os' => $this->string(100)->notNull()->defaultValue('Unknown'),
            'architecture' => $this->string(10)->notNull()->defaultValue('Unknown'),
            'browser' => $this->string(100)->notNull()->defaultValue('Unknown'),
            'created_at' => $this->dateTime()->notNull(),
        ]);

        $this->createIndex('idx-log_entry-request_date', '{{%log_entry}}', 'request_date');
        $this->createIndex('idx-log_entry-requested_at', '{{%log_entry}}', 'requested_at');
        $this->createIndex('idx-log_entry-os', '{{%log_entry}}', 'os');
        $this->createIndex('idx-log_entry-architecture', '{{%log_entry}}', 'architecture');
        $this->createIndex('idx-log_entry-browser', '{{%log_entry}}', 'browser');
    }

    public function safeDown()
    {
        $this->dropTable('{{%log_entry}}');
    }
}
