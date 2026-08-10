<?php

declare(strict_types=1);

namespace Hyperf\Doctrine\ORM;

use Doctrine\ORM\Configuration;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Mapping\Driver\XmlDriver;
use Doctrine\ORM\Mapping\NamingStrategy;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use Doctrine\Persistence\Mapping\Driver\PHPDriver;
use Doctrine\Persistence\Mapping\Driver\StaticPHPDriver;
use Hyperf\Context\ApplicationContext;
use Hyperf\Context\Context;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Doctrine\ORM\Repository\CoRepositoryFactory;
use Hypervision\Component\Doctrine\Hydrator\StaticHydrator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ORMSetup
{
    private static ?MappingDriver $cachedMappingDriver = null;
    private static ?NamingStrategy $namingStrategy = null;

    public static function getConfig(string $poolName): array
    {
        $config = ApplicationContext::getContainer()->get(ConfigInterface::class);
        $systemConfig = $config->get('doctrine-orm');

        if (! isset($systemConfig[$poolName])) {
            throw new RuntimeException('Hyperf-Doctrine-ORM cannot find the configuration');
        }

        return $systemConfig[$poolName];
    }

    public static function create(string $poolName): Configuration
    {
        $configurationConfig = self::getConfig($poolName)['configuration'];
        $cache = (isset($configurationConfig['cache']) && $configurationConfig['cache']) ? ApplicationContext::getContainer()->make($configurationConfig['cache']['class'], $configurationConfig['cache']['constructor']) : null;

        $configuration = \Doctrine\ORM\ORMSetup::createConfig(
            isDevMode: $configurationConfig['isDevMode'],
            cache: $cache,
        );

        $configuration->setMetadataDriverImpl(self::createMappingDriver($poolName,$configurationConfig['mapping'] ?? []));
        $configuration->setProxyDir($configurationConfig['proxyDir']);
        $configuration->setProxyNamespace('DoctrineProxies');
        $configuration->setAutoGenerateProxyClasses($configurationConfig['isDevMode']);
        $configuration->setRepositoryFactory(new CoRepositoryFactory());
        $configuration->setDefaultRepositoryClassName(EntityRepository::class);
        $configuration->enableNativeLazyObjects(true);
        $configuration->setNamingStrategy(
            self::$namingStrategy = self::$namingStrategy ?? new UnderscoreNamingStrategy()
        );

        $configuration->setCustomHydrationModes([
            'STATIC' => StaticHydrator::class,
        ]);

        if (isset($configurationConfig['metadataCache']) && $configurationConfig['metadataCache']) {
            $configuration->setMetadataCache(ApplicationContext::getContainer()->make($configurationConfig['metadataCache']['class'], $configurationConfig['metadataCache']['constructor']));
        }
        if (isset($configurationConfig['queryCache']) && $configurationConfig['queryCache']) {
            $configuration->setQueryCache(ApplicationContext::getContainer()->make($configurationConfig['queryCache']['class'], $configurationConfig['queryCache']['constructor']));
        }
        if (isset($configurationConfig['resultCache']) && $configurationConfig['resultCache']) {
            $configuration->setResultCache(ApplicationContext::getContainer()->make($configurationConfig['resultCache']['class'], $configurationConfig['resultCache']['constructor']));
        }

        return $configuration;
    }

    /**
     * Creates a mapping driver based on framework config.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public static function createMappingDriver(string $poolName, array $mappingConfig): MappingDriver
    {
        if ($driver = self::$cachedMappingDriver) {
            return $driver;
        }

        $driver = $mappingConfig['driver'] ?? 'attribute';
        $paths = $mappingConfig['paths'] ?? [];

        $tryLoadFromContainer = function ($driver) {
            $container = ApplicationContext::getContainer();

            return $container->has($driver)
                ? $container->get($driver)
                : throw new RuntimeException("Cannot find a valid driver for {$driver}");
        };

        ApplicationContext::getContainer()
            ->get(LoggerInterface::class)->info('Built new cached mapping driver');

        $driver = match ($driver) {
            'attribute' => new AttributeDriver($paths),
            'xml' => new XmlDriver($paths),
            'php' => new PHPDriver($paths),
            'php-static' => new StaticPHPDriver($paths),
            default => $tryLoadFromContainer($driver),
        };

        return self::$cachedMappingDriver = $driver;
    }

    public static function buildFilters(string $poolName, Configuration $configuration, EntityManager $em): void
    {
        $config = self::getConfig($poolName)['configuration'];

        if (! isset($config['filters']) || ! is_array($config['filters'])) {
            return;
        }

        foreach ($config['filters'] as $filter) {
            if (! isset($filter['name']) || ! isset($filter['className'])) {
                continue;
            }

            $configuration->addFilter($filter['name'], $filter['className']);
            isset($filter['enable']) && $filter['enable'] == true && $em->getFilters()->enable($filter['name']);
        }
    }

    public static function buildListeners(string $poolName, EntityManager $em): void
    {
        $config = self::getConfig($poolName)['configuration'];

        if (! isset($config['listeners']) || ! is_array($config['listeners'])) {
            return;
        }

        foreach ($config['listeners'] as $listener) {
            $listenerObj = is_callable($listener) ? $listener($em) : ApplicationContext::getContainer()->make($listener);
            $em->getEventManager()->addEventSubscriber($listenerObj);
        }
    }

    public static function buildCustomFunctions(string $poolName, Configuration $configuration): void
    {
        $config = self::getConfig($poolName)['configuration'];

        if (! isset($config['functions']) || ! is_array($config['functions'])) {
            return;
        }

        foreach ($config['functions'] as $function) {
            if (! isset($function['type'])) {
                continue;
            }

            match ($function['type']) {
                'string' => $configuration->addCustomStringFunction($function['name'], $function['className']),
                'numeric' => $configuration->addCustomNumericFunction($function['name'], $function['className']),
                'datetime' => $configuration->addCustomDatetimeFunction($function['name'], $function['className']),
                default => null ,
            };
        }
    }
}
