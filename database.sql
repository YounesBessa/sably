-- Sably - custom tables used by the theme (wp-content/themes/sably)
-- Reconstructed from the queries in the theme; the original project did not ship a SQL file.
--
-- WordPress creates its own tables during installation. The theme expects the
-- WordPress table prefix "wp_sbl_" ($table_prefix = 'wp_sbl_'; in wp-config.php),
-- because the contact table name is built from it (wp_sbl_contact).
-- The CV tables are NOT prefixed (sbl_cv, sbl_experience, ...), as in the original code.
--
-- Import into the WordPress database AFTER running the WordPress installer.

-- Contact form (template-contact.php), listed in the admin "Contact" menu (inc/main.php)
CREATE TABLE IF NOT EXISTS `wp_sbl_contact` (
  `id`        INT(11)      NOT NULL AUTO_INCREMENT,
  `lastname`  VARCHAR(50)  NOT NULL,
  `firstname` VARCHAR(50)  NOT NULL,
  `email`     VARCHAR(200) NOT NULL,
  `subject`   VARCHAR(100) NOT NULL,
  `message`   TEXT         NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One CV per candidate (status 0 = deleted)
-- (databases imported from an older copy of this file: ALTER TABLE sbl_cv ADD `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;)
CREATE TABLE IF NOT EXISTS `sbl_cv` (
  `id`      INT(11)    NOT NULL AUTO_INCREMENT,
  `id_user` BIGINT(20) UNSIGNED NOT NULL, -- wp_sbl_users.ID
  `status`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP, -- shown in the recruiter CV list
  PRIMARY KEY (`id`),
  KEY `idx_cv_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sbl_experience` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `id_cv`       INT(11)      NOT NULL,
  `title`       VARCHAR(100) NOT NULL,
  `subtitle`    VARCHAR(100) NOT NULL,
  `description` TEXT         NOT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_experience_cv` (`id_cv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sbl_formation` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `id_cv`       INT(11)      NOT NULL,
  `title`       VARCHAR(100) NOT NULL,
  `subtitle`    VARCHAR(100) NOT NULL,
  `description` TEXT         NOT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_formation_cv` (`id_cv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sbl_skill` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `id_cv`       INT(11)      NOT NULL,
  `title`       VARCHAR(100) NOT NULL,
  `subtitle`    VARCHAR(100) DEFAULT NULL,
  `description` TEXT         DEFAULT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_skill_cv` (`id_cv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sbl_loisir` (
  `id`       INT(11)      NOT NULL AUTO_INCREMENT,
  `id_cv`    INT(11)      NOT NULL,
  `title`    VARCHAR(100) NOT NULL,
  `subtitle` VARCHAR(100) DEFAULT NULL,
  `status`   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_loisir_cv` (`id_cv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sbl_reward` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `id_cv`       INT(11)      NOT NULL,
  `title`       VARCHAR(100) NOT NULL,
  `date`        VARCHAR(30)  NOT NULL, -- free text, e.g. "2020"
  `description` TEXT         DEFAULT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_reward_cv` (`id_cv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
