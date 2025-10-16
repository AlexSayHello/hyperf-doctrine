<?php

declare(strict_types=1);

use Doctrine\ORM\EntityManagerInterface;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Doctrine\EntityManagerFactory;
use Hyperf\Doctrine\ORM\Repository\CoRepositoryFactory;
use HyperfTest\Mock\Entity\UserWithRepository;
use HyperfTest\Mock\Framework\config\ConfigFactory;
use HyperfTest\Mock\Repository\UserRepository;
use Psr\Container\ContainerInterface;

return [
    ConfigInterface::class => ConfigFactory::class,
    UserRepository::class => function () {
        return new UserRepository();
    },
    EntityManagerInterface::class => function () {
        return EntityManagerFactory::getManager();
    },
];
