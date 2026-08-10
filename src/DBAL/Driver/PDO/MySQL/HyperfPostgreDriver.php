<?php

namespace Hyperf\Doctrine\DBAL\Driver\PDO\MySQL;

use Doctrine\DBAL\Driver\AbstractPostgreSQLDriver;
use Doctrine\DBAL\Driver\Connection;
use Hyperf\Context\ApplicationContext;
use Hyperf\Database\ConnectionResolverInterface;
use Hyperf\DbConnection\Db;
use Hyperf\Doctrine\DBAL\Driver\PDO\HyperfDatabaseConnection;

class HyperfPostgreDriver extends AbstractPostgreSQLDriver
{
    private static ?ConnectionResolverInterface $connectionResolver = null;

    public function connect(array $params): Connection
    {
        $resolver = self::$connectionResolver;
        if (!$resolver) {
            $resolver = self::$connectionResolver = ApplicationContext::getContainer()->get(ConnectionResolverInterface::class);
        }

        return new HyperfDatabaseConnection(
            $resolver->connection($params['pool'] ?? 'default'),
        );
    }
}