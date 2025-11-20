

-- STRUKTURA: `admin_modules`
CREATE TABLE `admin_modules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` text,
  `required_level` int DEFAULT '10',
  `enabled` tinyint(1) DEFAULT '1',
  `icon` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- DATA: `admin_modules`
INSERT INTO `admin_modules` (`id`,`name`,`slug`,`description`,`required_level`,`enabled`,`icon`) VALUES ('1','S','s','S','1','1','');
INSERT INTO `admin_modules` (`id`,`name`,`slug`,`description`,`required_level`,`enabled`,`icon`) VALUES ('2','S','s','P','1','1','');
INSERT INTO `admin_modules` (`id`,`name`,`slug`,`description`,`required_level`,`enabled`,`icon`) VALUES ('3','S','s','N','1','1','‚');
INSERT INTO `admin_modules` (`id`,`name`,`slug`,`description`,`required_level`,`enabled`,`icon`) VALUES ('4','P','p','P','1','1','');


-- STRUKTURA: `dokumenty`
CREATE TABLE `dokumenty` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `level_required` int DEFAULT '5',
  `nazev` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `popis` text COLLATE utf8mb4_unicode_ci,
  `cesta` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `typ` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'smlouva, protokol, faktura',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA: `dokumenty`
INSERT INTO `dokumenty` (`id`,`title`,`content`,`level_required`,`nazev`,`popis`,`cesta`,`typ`,`created_at`) VALUES ('1','T','T','5',NULL,NULL,NULL,NULL,'2');


-- STRUKTURA: `levely_nazvy`
CREATE TABLE `levely_nazvy` (
  `level` tinyint NOT NULL,
  `nazev` varchar(50) NOT NULL,
  `popis` text,
  PRIMARY KEY (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- DATA: `levely_nazvy`
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('0','N','U');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('1','S','Z');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('2','A','A');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('3','K','O');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('4','M','P');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('5','S','S');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('6','S','V');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('7','D','S');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('8','Z','V');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('9','≈','H');
INSERT INTO `levely_nazvy` (`level`,`nazev`,`popis`) VALUES ('1','A','M');


-- STRUKTURA: `reset_tokens`
CREATE TABLE `reset_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `used` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_email` (`email`),
  KEY `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- STRUKTURA: `revize`
CREATE TABLE `revize` (
  `id` int NOT NULL AUTO_INCREMENT,
  `typ` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'elektro, kom√≠n, plyn, hasic√≠ p≈ô√≠stroj',
  `posledni_datum` date DEFAULT NULL,
  `pristi_datum` date NOT NULL,
  `stav` enum('v_poradku','blizi_se','po_terminu') COLLATE utf8mb4_unicode_ci DEFAULT 'v_poradku',
  `poznamka` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA: `revize`
INSERT INTO `revize` (`id`,`typ`,`posledni_datum`,`pristi_datum`,`stav`,`poznamka`,`created_at`) VALUES ('1','e','2','2','v',NULL,'2');
INSERT INTO `revize` (`id`,`typ`,`posledni_datum`,`pristi_datum`,`stav`,`poznamka`,`created_at`) VALUES ('2','k','2','2','v',NULL,'2');
INSERT INTO `revize` (`id`,`typ`,`posledni_datum`,`pristi_datum`,`stav`,`poznamka`,`created_at`) VALUES ('3','h','2','2','v',NULL,'2');
INSERT INTO `revize` (`id`,`typ`,`posledni_datum`,`pristi_datum`,`stav`,`poznamka`,`created_at`) VALUES ('4','p','2','2','v',NULL,'2');


-- STRUKTURA: `schuze`
CREATE TABLE `schuze` (
  `id` int NOT NULL AUTO_INCREMENT,
  `datum` datetime NOT NULL,
  `misto` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'Spoleƒçn√° m√≠stnost',
  `popis` text COLLATE utf8mb4_unicode_ci,
  `zapis_pdf` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- STRUKTURA: `uzivatele`
CREATE TABLE `uzivatele` (
  `id` int NOT NULL AUTO_INCREMENT,
  `datum_registrace` datetime DEFAULT CURRENT_TIMESTAMP,
  `email` varchar(255) NOT NULL,
  `jmeno` varchar(255) NOT NULL,
  `pohlavi` varchar(10) NOT NULL DEFAULT '',
  `telefon` varchar(30) DEFAULT NULL,
  `oblast` varchar(255) DEFAULT NULL,
  `cas` varchar(50) DEFAULT NULL,
  `misto` varchar(255) DEFAULT NULL,
  `heslo` varchar(255) NOT NULL,
  `level` int NOT NULL DEFAULT '5',
  `stav` varchar(20) NOT NULL DEFAULT 'nechvaleny',
  `foto_path` varchar(255) DEFAULT '',
  `pribehy` text,
  `poznamka` text,
  `posledni_kontakt` datetime DEFAULT NULL,
  `level_popis` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;

-- DATA: `uzivatele`
INSERT INTO `uzivatele` (`id`,`datum_registrace`,`email`,`jmeno`,`pohlavi`,`telefon`,`oblast`,`cas`,`misto`,`heslo`,`level`,`stav`,`foto_path`,`pribehy`,`poznamka`,`posledni_kontakt`,`level_popis`,`created_at`) VALUES ('1','2','p','P',''',NULL,NULL,NULL,NULL,'$','1','s',''',NULL,NULL,NULL,NULL,'2');
INSERT INTO `uzivatele` (`id`,`datum_registrace`,`email`,`jmeno`,`pohlavi`,`telefon`,`oblast`,`cas`,`misto`,`heslo`,`level`,`stav`,`foto_path`,`pribehy`,`poznamka`,`posledni_kontakt`,`level_popis`,`created_at`) VALUES ('2','2','z','L','≈','7','a','r','V','$','1','s',''','[',''',NULL,''','2');


-- STRUKTURA: `vyuctovani`
CREATE TABLE `vyuctovani` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rok` year NOT NULL,
  `byt` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `voda_m3` decimal(6,2) DEFAULT NULL,
  `elektro_kwh` decimal(8,2) DEFAULT NULL,
  `fond_oprav_kc` decimal(10,2) DEFAULT NULL,
  `celkem_kc` decimal(10,2) DEFAULT NULL,
  `stav` enum('vytvoreno','odeslano','zaplaceno') COLLATE utf8mb4_unicode_ci DEFAULT 'vytvoreno',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- STRUKTURA: `zpravy`
CREATE TABLE `zpravy` (
  `id` int NOT NULL AUTO_INCREMENT,
  `odesilatel_id` int NOT NULL,
  `prijemce_id` int DEFAULT NULL COMMENT 'NULL = v≈°ichni',
  `predmet` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `precteno` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
