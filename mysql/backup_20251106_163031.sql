/* Záloha databáze - 2025-11-06 16:30:30 */
/* Vygenerováno skriptem admin_zal_mysql.php */


--
-- Struktura tabulky `crm_akce`
--
;


--
-- Struktura tabulky `crm_interakce`
--
;


--
-- Struktura tabulky `documents`
--
;

--
-- Data pro tabulku `documents`
--
INSERT INTO `documents` (`id`, `filename`, `title`, `groups`, `created_at`, `updated_at`) VALUES ('1', '17-23 12.09.2025.txt', '', '[]', '2025-10-04 08:26:21', '2025-10-04 08:26:58');


--
-- Struktura tabulky `investicni_listy`
--
;


--
-- Struktura tabulky `levely_nazvy`
--
;

--
-- Data pro tabulku `levely_nazvy`
--
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('0', 'Neaktivní', 'Uživatel nebyl schválen');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('1', 'Srdcař', 'Základní úroveň zapojení');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('2', 'Dobrovolník', 'Aktivní dobrovolník');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('3', 'Filantrop začátečník', 'Organizuje akce');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('4', 'Operátor', 'Podporuje nové srdcáře');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('5', 'Střední manažer', 'Správce skupiny');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('6', 'Filantrop', 'Vedoucí oddělení');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('7', 'Redaktor', 'Strategická podpora');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('8', 'Radní', 'Vedoucí orgín fondu');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('9', 'Administrátori', 'Hlavní odpovědný');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('10', 'Super Administrátor', 'Má plný přístup');


--
-- Struktura tabulky `news`
--
;

--
-- Data pro tabulku `news`
--
INSERT INTO `news` (`id`, `titulek`, `obsah`, `datum`) VALUES ('1', 'Máme pro vás připraveno nové rozhraní...', '2025.09.22 - upgrade asi všeho...:)', '2025-09-22 17:22:28');
INSERT INTO `news` (`id`, `titulek`, `obsah`, `datum`) VALUES ('2', 'Hledáme správce webových stránek.', 'Hledáme správce webových stránek, htm, php, myaql.', '2025-09-23 09:13:16');
INSERT INTO `news` (`id`, `titulek`, `obsah`, `datum`) VALUES ('5', 'Hledáme koordinátora', 'Hledáme koordinátora procesů...', '2025-10-05 15:50:24');


--
-- Struktura tabulky `players`
--
;

--
-- Data pro tabulku `players`
--
INSERT INTO `players` (`id`, `nickname`, `max_level`, `success_rate`, `total_time`, `total_errors`, `last_played`, `player_id`) VALUES ('1', 'DebugHráč', '8', '95.00', '0', '2', '2025-10-05 14:07:44', 'p_debug1');
INSERT INTO `players` (`id`, `nickname`, `max_level`, `success_rate`, `total_time`, `total_errors`, `last_played`, `player_id`) VALUES ('2', 'TestUser', '5', '80.00', '0', '7', '2025-10-05 14:07:44', 'p_debug2');
INSERT INTO `players` (`id`, `nickname`, `max_level`, `success_rate`, `total_time`, `total_errors`, `last_played`, `player_id`) VALUES ('3', 'hynek.marek', '1', '50.00', '0', '1', '2025-10-07 11:24:48', '7');


--
-- Struktura tabulky `prsi_karty`
--
;

--
-- Data pro tabulku `prsi_karty`
--
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('1', '1', 'km5hq29d9gdmin7k6lpi3ma3rq', 'pK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('2', '1', 'km5hq29d9gdmin7k6lpi3ma3rq', 'p8');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('3', '1', 'km5hq29d9gdmin7k6lpi3ma3rq', 'k10');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('4', '1', 'km5hq29d9gdmin7k6lpi3ma3rq', 'sK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('5', '1', 'temp2', 'p9');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('6', '1', 'temp2', 'kK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('7', '1', 'temp2', 'k9');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('8', '1', 'temp2', 'tK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('9', '2', 'vu46vmcr7e2mlcbulj7aph74pk', 'tK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('10', '2', 'vu46vmcr7e2mlcbulj7aph74pk', 'p8');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('11', '2', 'vu46vmcr7e2mlcbulj7aph74pk', 'p10');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('12', '2', 'vu46vmcr7e2mlcbulj7aph74pk', 'sA');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('13', '2', 'temp2', 'pA');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('14', '2', 'temp2', 'sK');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('15', '2', 'temp2', 'tQ');
INSERT INTO `prsi_karty` (`id`, `hra_id`, `hrac_id`, `karta`) VALUES ('16', '2', 'temp2', 't7');


--
-- Struktura tabulky `remember_tokens`
--
;

--
-- Data pro tabulku `remember_tokens`
--
INSERT INTO `remember_tokens` (`id`, `user_id`, `selector`, `validator_hash`, `expires_at`, `created_at`) VALUES ('1', '7', '154c90a83e88', '134d75ee044b3cd94661704c2237cb5ac2fe5559a73927770c5efdd4316ad664', '2025-11-29 10:16:02', '2025-10-13 22:20:15');
INSERT INTO `remember_tokens` (`id`, `user_id`, `selector`, `validator_hash`, `expires_at`, `created_at`) VALUES ('2', '1', '40964278c73f', '3c41bc3e7780880cd90d7d9c74ebcc45c4b66bd5193343021808d010edb9fc09', '2025-12-06 15:32:13', '2025-11-06 15:32:13');


--
-- Struktura tabulky `reset_heslo_tokeny`
--
;


--
-- Struktura tabulky `reset_tokens`
--
;


--
-- Struktura tabulky `uzivatele`
--
;

--
-- Data pro tabulku `uzivatele`
--
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('1', '2025-09-21 16:23:14', 'peetznvr@seznam.cz', 'http://www.nf414.cz', 'Petr', 'Zeman', 'Lidická 1122', 'Vrchlabí', '54301', 'Česká republika', 'osoba', '', '0', '', '', 'muž', NULL, '+420 739 356 403', '', '', '', '$2y$10$FhllHpMYn9eCCzqGZSJDDuX1o4hd0Xzwh3AsfK4s7fEg5HRWubx8.', '10', 'aktivni', '1', 'fotky/peetznvr_seznam.cz.png', '1', '', '', '', '', '1', '1000000.00', '100000.00', NULL, '', NULL, '', '', '2025-10-28 13:19:00', 'Super admin', '2025-09-21 14:23:50', '2025-10-28', '2025-10-05 13:13:00', '', NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('2', '2025-09-21 16:23:14', 'zemanova.lida@seznam.cz', NULL, 'Ludmila', 'Zemanová', NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', NULL, '', 'žena', NULL, '732505079', 'administrativa', 'ráno', 'Vrchlabí', '$2y$10$G3l/DefJxO/VW3OX7MPH8eyth5NoJ/hADhHNmryrq5BtK/IBJ49fK', '1', 'schvaleny', '1', 'fotky/zemanova.lida_seznam.cz.png', '1', '', '', '', NULL, '0', '0.00', NULL, NULL, '', NULL, '[]', '', NULL, '', '2025-09-21 15:59:51', NULL, '2025-10-05 13:13:24', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('3', '2025-09-25 08:08:38', 'petrznvr@gmail.com', NULL, 'Petr', 'ZEMAN', NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', NULL, '', 'muž', NULL, '739356403', 'administrativa', 'ráno', 'Vrchlabí', '$2y$10$l8rgS5mkRQSvcsOqY8MgeemNMxRPtxStQ0vYX5Q26NlyraEm4Sy1W', '1', 'schvaleny', '0', '', '1', '', '', '', NULL, '0', '0.00', NULL, NULL, '', NULL, '[]', '', NULL, '', '2025-09-25 08:08:38', NULL, '2025-10-05 13:13:24', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('4', '2025-09-25 17:39:57', 'annakristofova96@gmail.com', NULL, 'Anna', 'Krištofová', NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', NULL, '', 'žena', NULL, '733562208', 'administrativa', 'ráno', 'Vrchlabí', '$2y$10$FHaHhrnBzV1r0fPS/q6j/epEHK7n4P5j5fbIkmTUZpAEZtTlbsnee', '1', 'schvaleny', '0', '', '1', '', '', '', NULL, '0', '0.00', NULL, NULL, '', NULL, '[]', '', NULL, '', '2025-09-25 17:39:57', NULL, '2025-10-05 13:13:24', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('6', '2025-10-05 21:04:13', 'simon.cervenka@email.cz', NULL, 'Šimon', 'Červenka', NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', NULL, '', '', NULL, '', '', '', '', '$2y$10$jx4BDKkeOf1ItkfwBBNov.3HEMsEUpkIFvld4IX963J/zfG1AHUWy', '10', 'schvaleny', '0', '', '1', '', '', '', NULL, '0', '0.00', NULL, NULL, '', NULL, '[]', '', NULL, '', '2025-10-05 21:04:13', NULL, '2025-10-05 21:04:13', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('7', '2025-10-06 20:45:48', 'hynek.marek@gmail.com', NULL, 'Marek', 'Hynek', NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', NULL, '', '', NULL, '', '', '', '', '$2y$10$bbFqR8/zvp/GFAyvk3w9/epvYi8K37yJ4oY2W13Ka8DTzcR3IYmOC', '10', 'schvaleny', '0', '', '1', '', '', '', NULL, '0', '0.00', NULL, NULL, '', NULL, '[]', '', NULL, '', '2025-10-06 20:45:48', NULL, '2025-10-06 20:45:48', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('14', '2025-10-19 16:35:06', 'petrzeman@nf414.cz', 'http://www.nf414.cz', 'Petr', 'ZEMAN', '', '', '', 'Česká republika', 'osoba', '', '0', '', 'peet', '', NULL, '739356403', 'Vrchlabí', '', '', '$2y$10$gAgGKB0Df14mLsFf/qMJCeQ3TJewsxdNZeCctT4YVyXCmg.LDi0yC', '1', 'aktivni', '0', '/uploads/profil/petrzeman_nf414_cz_1760884506.jpg', '1', '', '', '', '[\"texty\",\"marketing\",\"preklady\",\"pravni\",\"fyzicka\",\"jina\"]', '0', '0.00', '0.00', NULL, 'hjkl', '2025-10-19 16:35:00', '', '', NULL, '', '2025-10-19 16:35:06', NULL, '2025-10-19 16:35:00', '', NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('15', '2025-10-28 11:21:17', 'k.skladanova@seznam.cz', '', 'Kateřina ', 'Skladanová', 'U Hřiště 257', 'Srch', '533 52', 'ČR', 'firma', '', '0', '', '', 'žena', NULL, '607582355', 'oceňování nemovitostí', '', '', NULL, '1', 'aktivni', '0', '', '0', 'Nabídka služeb v oblasti oceňování nemovitostí', '', '', '', '0', '0.00', '0.00', NULL, 'na oslovení...', NULL, '', 'Nabídka služeb v oblasti oceňování nemovitostí', '2025-10-28 12:41:00', '', '2025-10-28 11:21:17', '2025-08-14', '2025-10-28 12:40:00', '', NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('16', '2025-11-02 16:05:42', 'petr.kolar@asociacecr.cz', NULL, 'Petr Kolář', NULL, NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', '', 'Pitrs77', 'muz', NULL, '605393886', 'Jihlava', NULL, NULL, '$2y$10$QHYNvWoTiBD4Jdb/VeaHn.wVnp16IYUgAaXxKP5NZdEStzQjZ/ab2', '1', 'aktivni', '0', '/uploads/profil/petr_kolar_asociacecr_cz_1762095942.png', '0', '', '', '', '[\"marketing\",\"pravni\",\"fyzicka\"]', '0', '0.00', NULL, NULL, 'Chci pomáhat dobré věci', '2025-11-02 16:05:42', NULL, NULL, NULL, NULL, '2025-11-02 16:05:42', NULL, '2025-11-02 16:05:42', NULL, NULL);
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `www`, `jmeno`, `prijmeni`, `adresa_ulice`, `adresa_mesto`, `adresa_psc`, `adresa_stat`, `typ`, `vztah_k_nf`, `dulezity`, `zobraz_jmeno`, `nick`, `pohlavi`, `datum_narozeni`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `schvalen`, `foto_path`, `zobraz_fotku`, `oblast_pusobeni`, `role`, `dovednosti`, `dovednosti_list`, `chce_financne_pomahat`, `celkem_darovano`, `posledni_dar`, `datum_posledniho_daru`, `motivace`, `gdpr_souhlas`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`, `datum_vztahu`, `datum_vytvoreni`, `reset_token`, `reset_token_expires`) VALUES ('17', '2025-11-02 17:31:23', 'jan.brinar@gmail.com', NULL, 'Jan Brinar', NULL, NULL, NULL, NULL, 'Česká republika', 'osoba', NULL, '0', '', 'Gifrou', 'muz', NULL, '607036157', 'Praha', NULL, NULL, '$2y$10$.Vqi8yia.DyhlK0VItZGh..mrfh1sT26TGNYGYiBg4K5Urj7NHhES', '1', 'aktivni', '0', '/uploads/profil/jan_brinar_gmail_com_1762101083.png', '0', '', '', '', '[\"jina\"]', '0', '0.00', NULL, NULL, 'Vývoj webu, mám volný čas.', '2025-11-02 17:31:23', NULL, NULL, NULL, NULL, '2025-11-02 17:31:23', NULL, '2025-11-02 17:31:23', NULL, NULL);


--
-- Struktura tabulky `visits`
--
;


--
-- Struktura tabulky `zpravy`
--
;

