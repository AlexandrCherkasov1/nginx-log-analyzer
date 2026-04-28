<?php

return [
    'class' => 'yii\db\Connection',
    'dsn' => getenv('MYSQL_DSN') ?: 'mysql:host=localhost;dbname=nginx_log_analyzer',
    'username' => getenv('MYSQL_USER') ?: 'root',
    'password' => getenv('MYSQL_PASSWORD') ?: '',
    'charset' => 'utf8mb4',

    // Schema cache options (for production environment)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
