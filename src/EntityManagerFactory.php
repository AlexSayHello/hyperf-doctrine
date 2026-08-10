<?php

declare(strict_types=1);

namespace Hyperf\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager as DoctrineEntityManager;
use Hyperf\Context\ApplicationContext;
use Hyperf\Context\Context;
use Hyperf\Doctrine\EventManager\EventManager;
use Hyperf\Doctrine\ORM\EntityManager;
use Hyperf\Doctrine\ORM\ORMSetup;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;

class EntityManagerFactory
{
    public static array $contextKeys = [
        'entityManager'    => 'doctrine.orm.entityManager',
        'entityManagerMap' => 'doctrine.orm.entityManagerMap',
    ];

    /**
     * Cache a nivel de Worker (memoria global del proceso Swoole).
     * Solo cacheamos la Configuration porque es stateless.
     *
     * @var array<string, Configuration>
     */
    private static array $workerConfigCache = [];

    public static function getManager(string $poolName = 'default'): EntityManager
    {
        // 1. Intentamos recuperar el EM desde el contexto de la corrutina actual.
        /** @var EntityManager|null $em */
        $em = Context::get(static::getManagerKey($poolName));
        if ($em && $em->isOpen()) {
            return $em;
        }

        // 2. Obtenemos la Configuration cacheada (rápido, sin parsear metadatos de nuevo)
        $configuration = static::getWorkerConfiguration($poolName);

        // 3. ¡IMPORTANTE! Construimos la Connection POR CORRUTINA.
        // Esto le pide al Driver que saque una conexión fresca del Pool de Hyperf.
        $connection = DriverManager::getConnection(
            params: ORMSetup::getConfig($poolName)['connection'],
            config: $configuration
        );

        // 4. Creamos un EM nuevo ligado a la conexión de esta corrutina
        $em = static::createManager($connection, $configuration);
        ORMSetup::buildFilters($poolName, $configuration, $em);
        ORMSetup::buildListeners($poolName, $em);

        Context::set(static::getManagerKey($poolName), $em);

        return $em;
    }

    /**
     * Devuelve la Configuration cacheada a nivel del Worker.
     */
    private static function getWorkerConfiguration(string $poolName): Configuration
    {
        if (!isset(static::$workerConfigCache[$poolName])) {
            $configuration = ORMSetup::create($poolName);
            ORMSetup::buildCustomFunctions($poolName, $configuration);

            static::$workerConfigCache[$poolName] = $configuration;
        }

        return static::$workerConfigCache[$poolName];
    }

    public static function getManagerByWrapped(object $wrapped): EntityManager
    {
        $em = Context::get(static::getWrapKey($wrapped));
        if (empty($em)) {
            throw new RuntimeException('The associated manager could not be found');
        }

        return $em;
    }

    public static function createManager(Connection $conn, Configuration $config): EntityManager
    {
        $doctrineEntityManager = new DoctrineEntityManager(
            $conn,
            $config,
            new EventManager(
                ApplicationContext::getContainer()->get(EventDispatcherInterface::class)
            )
        );
        $em = new EntityManager($doctrineEntityManager);
        Context::set(static::getWrapKey($doctrineEntityManager), $em);

        return $em;
    }

    private static function getWrapKey(object $obj): string
    {
        return static::$contextKeys['entityManagerMap'] . '.' . spl_object_id($obj);
    }

    private static function getManagerKey(string $poolName): string
    {
        return static::$contextKeys['entityManager'] . '.' . $poolName;
    }
}