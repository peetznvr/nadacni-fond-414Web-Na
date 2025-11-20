<?php
// Modul: Hádanka týdne - Týdenní logická výzva.
// Tento modul zobrazuje každý týden novou hádanku. Řešení se odesílá a správné odpovědi jsou odměněny body.
// Napojení: Data z tabulek 'weekly_riddles', 'user_scores'.
// Logika: Přístup od úrovně 1+. Body se přičítají do 'user_stats'.
echo '<h2>Hádanka týdne</h2>';
echo '<p>Dokážete vyřešit tuto týdenní výzvu?</p>';
