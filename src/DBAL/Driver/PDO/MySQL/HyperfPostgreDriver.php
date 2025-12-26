<?php

namespace Hyperf\Doctrine\DBAL\Driver\PDO\MySQL;

use Doctrine\DBAL\Driver\AbstractPostgreSQLDriver;
use Doctrine\DBAL\Driver\Connection;
use Hyperf\DbConnection\Db;
use Hyperf\Doctrine\DBAL\Driver\PDO\HyperfDatabaseConnection;

class HyperfPostgreDriver extends AbstractPostgreSQLDriver
{
    public function connect(array $params): Connection
    {
        return new HyperfDatabaseConnection(Db::connection($params['pool'] ?? 'default'));
    }
}