# Aktuální stav projektu
**Poslední aktualizace:** 20. 11. 2025, 16:35

## 🎯 Právě řešíme:
- Vytváření komplexního systému paměti pro AI
- Instalace a konfigurace Git (DOKONČENO)

## ✅ Nedávno dokončeno (dnes):
1. **Oprava menu na podstránkách** (13:55)
   - Problém: Race condition mezi CSS animací a JS focus
   - Řešení: Timeout zvýšen na 350ms v `scripts_.php`
   - Status: Funguje na localhostu, **čeká na deploy na nf414.cz**

2. **Instalace Git** (15:50 - 16:25)
   - Nainstalováno přes winget
   - Nakonfigurováno: Petr ZEMAN <peetznvr@seznam.cz>
   - Repository inicializováno v `g:\www`

3. **První pokus o paměťový systém** (15:01)
   - Vytvořen `AI_MEMORY.md` a `.cursorrules`
   - Zjištěno: Automatické čtení nefunguje spolehlivě
   - Nyní: Vytváříme lepší systém

## 📋 Next Steps (Priority):
- [ ] **DEPLOY:** Nahrát opravené menu soubory na FTP (`scripts_.php`, `header_.php`, `index.php`)
- [ ] Otestovat Git workflow (commit, historie)
- [ ] Refactoring: Přesun inline stylů do CSS

## 💡 Důležité poznámky:
- Uživatel: Petr ZEMAN (kvadruplegik, zakladatel NF 414)
- Preferuje: Proaktivitu, minimalizaci psaní, automatizaci
- Lokální server: `php -S localhost:8000` v `g:\www`
- Web: www.nf414.cz (PHP bez frameworku)

## 🔧 Technický kontext:
- PHP 8.4.13
- Git 2.52.0
- Struktura: Modulární PHP systém v `moduly/system/`
- CSS: `css/index.css` (čisté CSS, žádné frameworky)
