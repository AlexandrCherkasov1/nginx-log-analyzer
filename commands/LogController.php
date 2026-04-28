<?php

namespace app\commands;

use app\services\NginxLogParser;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

class LogController extends Controller
{
    public $batchSize = 1000;
    public $truncate = false;

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['batchSize', 'truncate']);
    }

    public function optionAliases()
    {
        return array_merge(parent::optionAliases(), [
            'b' => 'batchSize',
        ]);
    }

    public function actionImport(string $path)
    {
        $path = Yii::getAlias($path);
        if (!is_file($path) || !is_readable($path)) {
            $this->stderr("Log file is not readable: {$path}\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        if ($this->truncate) {
            Yii::$app->db->createCommand()->truncateTable('{{%log_entry}}')->execute();
        }

        $parser = new NginxLogParser();
        $handle = fopen($path, 'rb');
        $columns = ['ip', 'requested_at', 'request_date', 'url', 'user_agent', 'os', 'architecture', 'browser', 'created_at'];
        $rows = [];
        $total = 0;
        $skipped = 0;

        while (($line = fgets($handle)) !== false) {
            $row = $parser->parseLine($line);
            if ($row === null) {
                $skipped++;
                continue;
            }

            $rows[] = array_values(array_intersect_key($row, array_flip($columns)));
            if (count($rows) >= $this->batchSize) {
                $total += $this->insertRows($columns, $rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            $total += $this->insertRows($columns, $rows);
        }

        fclose($handle);
        $this->stdout("Imported: {$total}\nSkipped: {$skipped}\n");

        return ExitCode::OK;
    }

    private function insertRows(array $columns, array $rows): int
    {
        Yii::$app->db->createCommand()->batchInsert('{{%log_entry}}', $columns, $rows)->execute();
        return count($rows);
    }
}
