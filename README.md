# Plánovač tréninků - Training Planner

Kompletní webová aplikace pro plánování sportovních tréninků s podporou tří uživatelských rolí, hromadného generování termínů, správy účasti a emailových připomínek.

## 🎯 Hlavní funkce

### Role a oprávnění

- **ADMIN** - Správa uživatelů (vytvoření, změna role, reset hesla, deaktivace) + všechna oprávnění EDITOR a USER
- **EDITOR** - Vytváření/úprava/mazání tréninků + hromadné generování termínů podle pravidel opakování
- **USER** - Zobrazení tréninků a nastavení účasti (Půjdu/Nepůjdu/Nezvoleno) + úprava vlastního profilu

### Funkce aplikace

- ✅ **Správa tréninků** - Vytváření jednotlivých termínů nebo hromadné generování (např. každý čtvrtek na 6 měsíců)
- ✅ **Systém účasti** - Jednoduché nastavení účasti s přehledem statistik
- ✅ **Emailové připomínky** - Automatické připomínky 24h před tréninkem pro uživatele bez vyplněné účasti
- ✅ **Export do kalendáře** - ICS soubory pro import do Google Calendar, Apple Calendar, Outlook
- ✅ **Bezpečnost** - CSRF ochrana, password hashing, prepared statements, rate limiting
- ✅ **Responzivní design** - Funguje na desktopu i mobilu

## 📋 Požadavky

- **PHP** 8.0 nebo vyšší
- **MySQL/MariaDB** 5.7+ nebo 10.2+
- **Apache/Nginx** s mod_rewrite (nebo ekvivalent)
- **PHP extensions**: PDO, pdo_mysql, mbstring, openssl

## 🚀 Instalace

### 1. Stažení a rozbalení

Nahrajte všechny soubory do složky na vašem webovém serveru (např. `/public_html/tymujCt/`).

### 2. Vytvoření databáze

Přihlaste se do phpMyAdmin nebo MySQL klienta a spusťte:

```bash
# Import databázového schématu
mysql -u username -p < db/schema.sql

# Import ukázkových dat (volitelné)
mysql -u username -p training_planner < db/seed.sql
```

Případně v phpMyAdmin:

1. Vytvořte databázi `training_planner`
2. Importujte `db/schema.sql`
3. Importujte `db/seed.sql` (pro testovací účty)

### 3. Konfigurace aplikace

Upravte soubor `config.php`:

```php
// Databázové připojení
define('DB_HOST', 'localhost');
define('DB_NAME', 'training_planner');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');

// URL aplikace
define('BASE_URL', 'https://vase-domena.cz/tymujCt');

// Email nastavení
define('MAIL_FROM_EMAIL', 'noreply@vase-domena.cz');
define('MAIL_FROM_NAME', 'Plánovač tréninků');
```

### 4. Nastavení oprávnění

Ujistěte se, že webový server má právo číst všechny soubory:

```bash
# Na Linuxu
chmod -R 755 /path/to/tymujCt/
chown -R www-data:www-data /path/to/tymujCt/
```

### 5. Testování

Otevřete aplikaci v prohlížeči: `https://vase-domena.cz/tymujCt/`

## 👥 Testovací účty

Po importu `seed.sql` máte k dispozici tyto účty:

| Email              | Heslo     | Role   |
| ------------------ | --------- | ------ |
| admin@example.com  | admin123  | ADMIN  |
| editor@example.com | editor123 | EDITOR |
| petr@example.com   | user123   | USER   |
| jana@example.com   | user123   | USER   |
| martin@example.com | user123   | USER   |

**⚠️ DŮLEŽITÉ:** Po nasazení změňte všechna testovací hesla!

## ⏰ Nastavení CRON pro emailové připomínky

### Linux/Unix (crontab)

Otevřete crontab:

```bash
crontab -e
```

Přidejte řádek (spouští se každých 15 minut):

```bash
*/15 * * * * php /path/to/tymujCt/cron/send_reminders.php >> /path/to/logs/reminders.log 2>&1
```

### Windows (Task Scheduler)

1. Otevřete Task Scheduler
2. Vytvořte novou úlohu (Create Basic Task)
3. Nastavte trigger: každých 15 minut
4. Akce: Start a program
   - Program: `C:\xampp\php\php.exe`
   - Arguments: `"D:\xampp\htdocs\tymujCt\cron\send_reminders.php"`

### Hosting s cPanel

1. Přihlaste se do cPanel
2. Najděte "Cron Jobs"
3. Přidejte nový cron job:
   - Interval: _/15 _ \* \* \* (každých 15 minut)
   - Příkaz: `php /home/username/public_html/tymujCt/cron/send_reminders.php`

### Testování cron scriptu

Spusťte ručně:

```bash
php /path/to/tymujCt/cron/send_reminders.php
```

Výstup by měl zobrazit počet odeslaných připomínek.

## 📧 Konfigurace emailů

### PHP mail() (výchozí)

Aplikace defaultně používá PHP funkci `mail()`. Žádná další konfigurace není potřeba, ale vaše hosting musí podporovat odesílání emailů.

### SMTP (doporučeno pro produkci)

Pro spolehlivější odesílání použijte SMTP:

1. Nainstalujte PHPMailer:

```bash
composer require phpmailer/phpmailer
```

2. V `config.php` změňte:

```php
define('MAIL_USE_SMTP', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'vas-email@gmail.com');
define('SMTP_PASSWORD', 'vase-heslo');
define('SMTP_ENCRYPTION', 'tls');
```

3. V `includes/mailer.php` odkomentujte SMTP sekci.

## 🗂️ Struktura projektu

```
tymujCt/
├── config.php                 # Hlavní konfigurace
├── index.php                  # Redirectuje na login/trainings
├── login.php                  # Přihlašovací stránka
├── logout.php                 # Odhlášení
├── trainings.php              # Seznam tréninků (hlavní stránka)
├── profile.php                # Uživatelský profil
├── calendar.php               # ICS export
│
├── db/
│   ├── schema.sql             # Databázové schéma
│   └── seed.sql               # Ukázková data
│
├── api/                       # API endpointy (JSON)
│   ├── attendance_set.php     # Nastavení účasti
│   ├── trainings_create.php   # Vytvoření tréninku
│   ├── trainings_bulk_create.php  # Hromadné vytvoření
│   ├── trainings_delete.php   # Smazání tréninku
│   └── profile_update.php     # Aktualizace profilu
│
├── admin/                     # Admin panel
│   ├── users.php              # Správa uživatelů
│   └── api/
│       ├── user_create.php    # Vytvoření uživatele
│       ├── user_update.php    # Aktualizace uživatele
│       └── user_delete.php    # Smazání uživatele
│
├── editor/                    # Editor panel
│   └── trainings_form.php     # Formulář pro tréninky
│
├── cron/
│   └── send_reminders.php     # Skript pro odesílání připomínek
│
├── includes/                  # Pomocné knihovny
│   ├── db.php                 # Databázové připojení (PDO)
│   ├── auth.php               # Autentizace a autorizace
│   ├── csrf.php               # CSRF ochrana
│   └── mailer.php             # Emailový systém
│
└── assets/
    ├── css/
    │   └── style.css          # Stylesheet
    └── js/
        ├── trainings.js       # JS pro tréninky
        ├── main.js            # JS pro formuláře
        └── admin.js           # JS pro admin panel
```

## 🔒 Bezpečnost

Aplikace implementuje:

- ✅ **Password hashing** - `password_hash()` a `password_verify()`
- ✅ **CSRF ochrana** - Token v session pro všechny POST requesty
- ✅ **Prepared statements** - PDO s parametry všude
- ✅ **Session security** - HttpOnly, SameSite cookies
- ✅ **Input validace** - Server-side validace všech vstupů
- ✅ **Rate limiting** - Ochrana proti brute-force útokům na login (5 pokusů / 5 minut)
- ✅ **Role-based access** - Kontrola oprávnění na serveru

### Doporučené zabezpečení pro produkci

1. **HTTPS** - Vždy používejte SSL certifikát
2. **Secure cookies** - V `config.php` odkomentujte:
   ```php
   ini_set('session.cookie_secure', '1');
   ```
3. **Error reporting** - V produkci nastavte:
   ```php
   error_reporting(0);
   ini_set('display_errors', '0');
   ```
4. **Silná hesla** - Změňte všechna testovací hesla
5. **Databázové oprávnění** - Vytvořte DB uživatele jen s potřebnými právy

## 🎨 Přizpůsobení

### Změna barev

Upravte CSS proměnné v `assets/css/style.css`:

```css
:root {
  --primary-color: #007bff; /* Hlavní barva */
  --success-color: #28a745; /* Zelená */
  --danger-color: #dc3545; /* Červená */
  --warning-color: #ffc107; /* Žlutá */
}
```

### Přidání nové aktivity

1. Přihlaste se jako ADMIN
2. Otevřete phpMyAdmin nebo MySQL klient
3. Spusťte SQL:

```sql
INSERT INTO activities (name, description)
VALUES ('Volejbal', 'Volejbalový trénink');
```

### Změna času připomínek

V `config.php`:

```php
define('REMINDER_HOURS_BEFORE', 48);  // 48 hodin před tréninkem
```

## 📱 API Dokumentace

Všechny API endpointy vrací JSON:

### Nastavení účasti

```
POST /api/attendance_set.php
Body: { "training_id": 123, "status": "YES"|"NO"|null, "csrf_token": "..." }
Response: { "ok": true }
```

### Vytvoření tréninku

```
POST /api/trainings_create.php
Body: {
  "activity_id": 1,
  "start_datetime": "2026-01-15 19:00",
  "end_datetime": "2026-01-15 20:00",
  "location": "Hala",
  "note": "Poznámka",
  "csrf_token": "..."
}
Response: { "ok": true, "training_id": 45 }
```

### Hromadné vytvoření

```
POST /api/trainings_bulk_create.php
Body: {
  "activity_id": 1,
  "day_of_week": 4,              // 0=neděle, 4=čtvrtek
  "time_from": "19:00",
  "time_to": "20:00",
  "date_from": "2026-01-01",
  "date_to": "2026-06-30",
  "location": "Hala",
  "note": "Poznámka",
  "csrf_token": "..."
}
Response: { "ok": true, "created": 26, "skipped": 0 }
```

## 🐛 Řešení problémů

### Problém: "Database connection failed"

- Zkontrolujte údaje v `config.php`
- Ověřte, že MySQL server běží
- Zkontrolujte, že databáze `training_planner` existuje

### Problém: "Page not found" nebo 404 chyby

- Zkontrolujte `BASE_URL` v `config.php`
- Ujistěte se, že Apache má povolený mod_rewrite
- Zkontrolujte oprávnění souborů

### Problém: Emailové připomínky se neodesílají

- Otevřete `cron/send_reminders.php` v prohlížeči a zkontrolujte chyby
- Zkontrolujte, že cron job běží: `grep CRON /var/log/syslog` (Linux)
- Ověřte email konfiguraci v `config.php`
- Zkuste spustit ručně: `php cron/send_reminders.php`

### Problém: Session chyby nebo neustálé odhlašování

- Zkontrolujte oprávnění složky pro session (obvykle `/tmp`)
- Ujistěte se, že `session_start()` je volán na všech stránkách
- Zkontrolujte nastavení cookies v prohlížeči

### Problém: CSRF token chyby

- Vyčistěte cache prohlížeče
- Odhlaste se a přihlaste znovu
- Zkontrolujte, že máte správně nastavené session cookies

## 📝 Akceptační kritéria (testování)

Aplikace splňuje požadavky, když:

- ✅ USER se přihlásí a u termínu nastaví účast (YES/NO/NULL) a po reloadu to drží
- ✅ EDITOR vytvoří jeden termín ručně přes formulář
- ✅ EDITOR hromadně vygeneruje tréninky "každý čtvrtek na půl roku"
- ✅ Reminder cron pošle email jen těm, co nemají vyplněnou účast
- ✅ ICS export jde stáhnout a importovat do Google Calendar / Apple Calendar
- ✅ ADMIN spravuje uživatele (vytváří, upravuje, maže, mění role)

## 🔄 Pravidelná údržba

### Záloha databáze

```bash
mysqldump -u username -p training_planner > backup_$(date +%Y%m%d).sql
```

### Čištění starých logů

Doporučujeme rotovat logy připomínek každý měsíc.

### Aktualizace dat tréninků

Pravidelně kontrolujte a odstraňujte velmi staré tréninky (starší než 1 rok):

```sql
DELETE FROM trainings
WHERE start_datetime < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

## 📞 Podpora

Pro více informací nebo pomoc s nasazením:

- Dokumentace: tento soubor
- GitHub Issues: [link]
- Email: support@example.com

## 📄 Licence

Tento projekt je poskytován "jak je" bez jakýchkoliv záruk.

---

**Vytvořeno**: 2026  
**Verze**: 1.0  
**Autor**: Training Planner Team
