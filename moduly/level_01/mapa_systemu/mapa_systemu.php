<?php
// Modul: Mapa systému s Avatary - Živá mapa aktivity uživatelů.
// Tento modul zobrazuje interaktivní mapu webu, kde se zobrazují avataři aktivních uživatelů.
// Napojení: Data z tabulky 'user_activity' (aktualizováno JavaScriptem v reálném čase).
// Logika: Přístup od úrovně 3+. Uživatelé neaktivní >5 minut jsou skryti.
echo '<h2>Mapa systému</h2>';
echo '<p>Živá mapa našeho systému. Vidíte, kde se právě nacházejí ostatní srdcaři.</p>';
