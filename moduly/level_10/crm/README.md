# 📌 CRM – Systém pro správu kontaktů

## 🔧 Funkce
- **Vyhledávání a stránkování** kontaktů
- **Historie interakcí** (volání, emaily, poznámky)
- **Kalendář schůzek** s plánováním a upozorněními
- **Hromadný email** přes PHPMailer:
  - Náhled zprávy
  - Možnost přiložit soubor
- **Export do `csv.csv`** (oddělovač `;`)
- **Automatické notifikace**:
  - Email při blížící se akci
  - SMS přes Forpsi SMS Gate
  - Google Calendar integrace
- **Permanentní dark theme** (`css.css`)

## 📁 Požadavky
- PHP 7.4+
- Composer
- MySQL
- Přístup k SMTP (Forpsi)
- Přístup k SMS Gate (Forpsi)

## ⚙️ Instalace

### 1. Composer
```bash
composer require phpmailer/phpmailer google/apiclient