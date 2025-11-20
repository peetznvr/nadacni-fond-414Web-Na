# Knowledge Base - Nadační fond 414

## O projektu

### Základní info:
- **Název:** Nadační fond 414
- **Web:** www.nf414.cz
- **Cíl:** Vybudování trvale udržitelného modelu 24/7 péče (komunitní dům) + systém "filantroo"
- **Zakladatel:** Petr ZEMAN (kvadruplegik, na vozíku, nesoběstačný)
- **Email:** peetznvr@seznam.cz

### Technologie:
- **Backend:** Čisté PHP 8.4.13 (žádný framework)
- **Frontend:** HTML5, čisté CSS, Vanilla JavaScript
- **Databáze:** MySQL
- **Verzování:** Git 2.52.0
- **Debugging:** Tracy Debugger

## Architektura

### Struktura projektu:
```
g:\www\
├── index.php              # Hlavní soubor (skládá moduly)
├── css/
│   └── index.css          # Hlavní styly
├── moduly/
│   └── system/
│       └── index/
│           ├── header_.php    # Hlavička
│           ├── footer_.php    # Patička
│           ├── scripts_.php   # JavaScript
│           ├── uvod.php       # Podstránka Úvod
│           ├── onas.php       # Podstránka O nás
│           └── ...
├── .cursorrules           # Pravidla pro AI
└── .ai/                   # Paměťový systém AI
    ├── README.md
    ├── CURRENT_STATE.md
    ├── knowledge_base.md  # Tento soubor
    └── sessions/
```

### Jak fungují stránky:
1. **Hlavní stránka (`index.php`):**
   - Načítá Tracy debugger
   - Include jednotlivých sekcí (`header_.php`, `uvod_.php`, atd.)
   - Include `scripts_.php` na konci

2. **Podstránky (např. `uvod.php`):**
   - Samostatné PHP soubory
   - Načítají: `header_.php` → obsah (`uvod_.php`) → `footer_.php` → `scripts_.php`

## Důležitá rozhodnutí

### Přístupnost (A11y):
- **KRITICKÉ:** Vše musí být ovladatelné klávesnicí
- Důvod: Uživatel je kvadruplegik
- Menu: Tab, Enter, Šipky, Escape
- ARIA atributy povinné

### Styl kódu:
- Jednoduchý, čitelný
- Žádné zbytečné závislosti
- Preferovat vanilla řešení před knihovnami

### Komunikace s uživatelem:
- Být proaktivní ("ruce na klávesnici")
- Minimalizovat nutnost psaní
- Nabízet kompletní řešení, ne jen návody

## Časté problémy a řešení

### 1. Menu nefunguje na podstránkách
**Příčina:** Duplicitní JS kód nebo špatné cesty
**Řešení:** Sjednotit logiku do `scripts_.php`, zkontrolovat include paths

### 2. Focus nefunguje v animovaném menu
**Příčina:** Race condition - JS nastavuje focus dříve, než CSS animace dokončí
**Řešení:** Timeout musí být delší než CSS transition (350ms pro 300ms animaci)

### 3. Změny nefungují na živém webu
**Příčina:** Soubory nejsou nahrány na server
**Řešení:** Deploy přes FTP (g:\ může být lokální disk, ne síťový)

## Nástroje a příkazy

### Lokální server:
```bash
php -S localhost:8000
```
Spustit v `g:\www`

### Git:
```bash
git status              # Zobrazit změny
git add .               # Připravit všechny změny
git commit -m "zpráva"  # Uložit změny
git log                 # Historie
```

## Kontakty a přístupy
(Doplnit podle potřeby)

- FTP: (zatím neznámo)
- Databáze: (zatím neznámo)
- Hosting: (zatím neznámo)
