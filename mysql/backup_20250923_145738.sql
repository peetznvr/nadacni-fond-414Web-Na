/* Záloha databáze - 2025-09-23 14:57:38 */
/* Vygenerováno skriptem admin_zal_mysql.php */


--
-- Struktura tabulky `admin_modules`
--
;

--
-- Data pro tabulku `admin_modules`
--
INSERT INTO `admin_modules` (`id`, `name`, `slug`, `description`, `required_level`, `enabled`, `icon`) VALUES ('1', 'Správa uživatelů', 'sprava_uzivatelu', 'Schvalování, mazání, editace uživatelů', '10', '1', '👥');
INSERT INTO `admin_modules` (`id`, `name`, `slug`, `description`, `required_level`, `enabled`, `icon`) VALUES ('2', 'Správa dokumentů', 'sprava_dokumentu', 'Přidávání a úprava zákoníku Podhoubí', '10', '1', '📚');
INSERT INTO `admin_modules` (`id`, `name`, `slug`, `description`, `required_level`, `enabled`, `icon`) VALUES ('3', 'Správa levelů', 'sprava_levelu', 'Názvy a popisy úrovní zapojení', '10', '1', '⭐');
INSERT INTO `admin_modules` (`id`, `name`, `slug`, `description`, `required_level`, `enabled`, `icon`) VALUES ('4', 'Přístupová práva', 'pristupova_prava', 'Přístup k modulům podle úrovně', '10', '1', '🔐');


--
-- Struktura tabulky `dokumenty`
--
;

--
-- Data pro tabulku `dokumenty`
--
INSERT INTO `dokumenty` (`id`, `title`, `content`, `level_required`, `nazev`, `popis`, `cesta`, `typ`, `created_at`) VALUES ('1', 'Test', 'TestTestTest', '5', NULL, NULL, NULL, NULL, '2025-09-21 16:44:50');


--
-- Struktura tabulky `levely_nazvy`
--
;

--
-- Data pro tabulku `levely_nazvy`
--
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('0', 'Neaktivní', 'Uživatel nebyl schválen');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('1', 'Srdcař', 'Základní úroveň zapojení');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('2', 'Asistent', 'Aktivní dobrovolník');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('3', 'Koordinátor', 'Organizuje akce');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('4', 'Mentor', 'Podporuje nové srdcáře');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('5', 'Střední manažer', 'Správce skupiny');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('6', 'Senior manažer', 'Vedoucí oddělení');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('7', 'Dobrovolný ředitel', 'Strategická podpora');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('8', 'Zástupce ředitele', 'Vedoucí fondu');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('9', 'Ředitel', 'Hlavní odpovědný');
INSERT INTO `levely_nazvy` (`level`, `nazev`, `popis`) VALUES ('10', 'Administrátor', 'Má plný přístup');


--
-- Struktura tabulky `news`
--
;

--
-- Data pro tabulku `news`
--
INSERT INTO `news` (`id`, `titulek`, `obsah`, `datum`) VALUES ('1', 'Máme pro vás připraveno nové rozhraní...', '2025.09.22 - upgrade asi všeho...:)', '2025-09-22 17:22:28');
INSERT INTO `news` (`id`, `titulek`, `obsah`, `datum`) VALUES ('2', 'Hledáme správce webových stránek.', 'Hledáme správce webových stránek.', '2025-09-23 09:13:16');


--
-- Struktura tabulky `reset_tokens`
--
;


--
-- Struktura tabulky `revize`
--
;

--
-- Data pro tabulku `revize`
--
INSERT INTO `revize` (`id`, `typ`, `posledni_datum`, `pristi_datum`, `stav`, `poznamka`, `created_at`) VALUES ('1', 'elektroinstalace', '2024-03-15', '2025-03-15', 'v_poradku', NULL, '2025-09-21 12:27:33');
INSERT INTO `revize` (`id`, `typ`, `posledni_datum`, `pristi_datum`, `stav`, `poznamka`, `created_at`) VALUES ('2', 'komíny', '2023-11-05', '2024-11-05', 'v_poradku', NULL, '2025-09-21 12:27:33');
INSERT INTO `revize` (`id`, `typ`, `posledni_datum`, `pristi_datum`, `stav`, `poznamka`, `created_at`) VALUES ('3', 'hasicí přístroje', '2024-01-20', '2025-01-20', 'v_poradku', NULL, '2025-09-21 12:27:33');
INSERT INTO `revize` (`id`, `typ`, `posledni_datum`, `pristi_datum`, `stav`, `poznamka`, `created_at`) VALUES ('4', 'plyn', '2024-06-10', '2025-06-10', 'v_poradku', NULL, '2025-09-21 12:27:33');


--
-- Struktura tabulky `schuze`
--
;


--
-- Struktura tabulky `uzivatele`
--
;

--
-- Data pro tabulku `uzivatele`
--
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `jmeno`, `pohlavi`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `foto_path`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`) VALUES ('1', '2025-09-21 16:23:14', 'peetznvr@seznam.cz', 'Petr Zeman', '', NULL, NULL, NULL, NULL, '$2y$10$FhllHpMYn9eCCzqGZSJDDuX1o4hd0Xzwh3AsfK4s7fEg5HRWubx8.', '10', 'schvaleny', 'fotky/peetznvr_seznam.cz.png', NULL, NULL, NULL, NULL, '2025-09-21 14:23:50');
INSERT INTO `uzivatele` (`id`, `datum_registrace`, `email`, `jmeno`, `pohlavi`, `telefon`, `oblast`, `cas`, `misto`, `heslo`, `level`, `stav`, `foto_path`, `pribehy`, `poznamka`, `posledni_kontakt`, `level_popis`, `created_at`) VALUES ('2', '2025-09-21 16:23:14', 'zemanova.lida@seznam.cz', 'Ludmila Zemanová', 'žena', '732505079', 'administrativa', 'ráno', 'Vrchlabí', '$2y$10$9E6cO3Iks.1xKiD.icJPreVOIqKPWvzCdfqkOc61ivH/PuJ9HM1p2', '1', 'schvaleny', 'fotky/zemanova.lida_seznam.cz.png', '[]', '', NULL, '', '2025-09-21 15:59:51');


--
-- Struktura tabulky `vyuctovani`
--
;


--
-- Struktura tabulky `zpravy`
--
;

