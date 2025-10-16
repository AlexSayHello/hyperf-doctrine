CREATE SCHEMA IF NOT EXISTS `hyperf`;


--
-- Estructura de tabla para la tabla `user`
-- Basada en la entidad UserWithSoftDeleteable que extiende AbstractUser
--

CREATE TABLE `user` (
                        `id` INT AUTO_INCREMENT NOT NULL,
                        `name` VARCHAR(255) NOT NULL,
                        `gender` SMALLINT NOT NULL,
                        `version` INT NOT NULL default 0,
                        `deletedAt` DATETIME DEFAULT NULL,
                        PRIMARY KEY(`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;

--
-- Estructura de tabla para la tabla `sub`
-- Basada en la entidad Sub
--

CREATE TABLE `sub` (
                       `id` INT AUTO_INCREMENT NOT NULL,
                       `value` INT NOT NULL,
                       PRIMARY KEY(`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;