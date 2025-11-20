# AI Project Memory Log
Tento soubor slouží jako trvalá paměť pro AI asistenty pracující na projektu Nadačního fondu 414.
Zapisujte sem chronologicky všechny významné změny, rozhodnutí a stav projektu.

## 20. 11. 2025 - Oprava navigace a nastavení prostředí

### Průběh dne (Timeline):
- **13:43** - Začátek řešení problému s prázdným `header_.php`.
- **13:50** - Uživatel hlásí nefunkční "sendvič" menu na podstránkách.
- **13:55** - **FIX:** Sjednocení logiky do `scripts_.php` a odstranění duplicit z `header_.php`.
- **14:00** - Přidán chybějící odkaz na CSS do hlavičky.
- **14:14** - Spuštěn lokální PHP server (`localhost:8000`).
- **14:22** - Zjištěno, že navigace klávesnicí (šipky) v menu stále nefunguje správně.
- **14:30** - **FIX:** Odhalen "Race condition" (konflikt animace vs. JS). Zvýšen timeout pro focus na 350ms.
- **14:34** - Ověřeno, že na živém webu (`nf414.cz`) problém přetrvává (starý kód), na lokálu opraveno.
- **14:47** - Vytvořen soubor `.cursorrules` (kontext uživatele a projektu).
- **15:01** - Založen tento soubor `AI_MEMORY.md`.

### Detail řešení:
1.  **Nefunkční "sendvič" menu na podstránkách:**
    *   **Problém:** Menu nefungovalo na podstránkách (např. `uvod.php`), na hlavní stránce ano.
    *   **Příčina:**
        *   Duplicitní JavaScript kód v `header_.php` a `scripts_.php`.
        *   Chybná cesta k `scripts_.php` v souboru `index.php`.
        *   Časový konflikt (Race condition): JS se snažil nastavit `focus()` na položky menu dříve, než CSS animace (`transition: 0.3s`) menu zobrazila.
    *   **Řešení:**
        *   Odstraněn redundantní `<script>` z `header_.php`.
        *   Sjednocena logika do `moduly/system/index/scripts_.php`.
        *   Přidána funkce `beep()` do `scripts_.php` (chyběla).
        *   Zvýšen timeout pro `focus()` z 10ms na **350ms** v `scripts_.php`.
        *   Opraven `include` v `index.php`.
    *   **Výsledek:** Menu funguje a je ovladatelné klávesnicí (Tab, Šipky) na localhostu.

2.  **Chybějící CSS v hlavičce:**
    *   Do `header_.php` přidán odkaz na `/css/index.css`.

3.  **Nastavení spolupráce:**
    *   Vytvořen soubor `.cursorrules` s kontextem o uživateli (Petr Zeman, kvadruplegik) a projektu.
    *   Vytvořen tento soubor `AI_MEMORY.md`.

### Co je třeba udělat (Next Steps):
- [ ] **DEPLOY:** Nahrát změněné soubory (`scripts_.php`, `header_.php`, `index.php`) na ostrý server (FTP). Na webu `www.nf414.cz` zatím běží stará verze.
- [ ] **Refactoring:** Zvážit přesun inline stylů z PHP souborů (např. `footer_.php`) do `index.css`.
- [ ] **HTML Struktura:** Sjednotit `<!DOCTYPE>` a strukturu hlavičky/patičky (nyní je doctype v patičce).

### Poznámky pro příště:
- Uživatel preferuje proaktivní přístup a minimalizaci psaní.
- Projekt běží na čistém PHP, žádný framework.
- Lokální server lze spustit příkazem `php -S localhost:8000` v `g:\www`.
