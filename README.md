# bhpnorma.pl

Strona bhpnorma.pl (October CMS, build 443, Laravel 5.1) przeniesiona 1:1 z hostingu AZ.pl
do kontenera Docker pod Coolify. Front i backend (`/backend`) działają tak jak wcześniej.

| Element | Wartość |
| --- | --- |
| Obraz bazowy | `webdevops/php-apache:7.1` (PHP 7.1 + Apache, gd, zip, pdo_sqlite) |
| Baza danych | SQLite, `/app/storage/db/database.sqlite` (przeniesiona z MySQL 5.7, 32 tabele) |
| Pliki z panelu | `/app/storage/app` (media i uploads) |
| Port | 80 |

## Wdrożenie w Coolify

1. **New Resource → Private Repository (GitHub App)** → `rudnikbartek/bhpnorma`, gałąź `main`.
2. **Build Pack: Dockerfile**, Base Directory `/`, Ports Exposes `80`.
3. **Domains:** `https://bhpnorma.pl,https://www.bhpnorma.pl`. Na czas testów przed zmianą DNS
   zostaw domenę wygenerowaną przez Coolify (sslip.io).
4. **Environment Variables:**

   | Zmienna | Wartość | Uwagi |
   | --- | --- | --- |
   | `APP_KEY` | 32 znaki, np. wynik `openssl rand -hex 16` | wymagana; bez prefiksu `base64:` (Laravel 5.1 go nie obsługuje) |
   | `APP_URL` | `https://bhpnorma.pl` | |
   | `APP_DEBUG` | `false` | `true` tylko do diagnozy |
   | `LINK_POLICY` | `detect` | po przełączeniu DNS można dać `force` (linki zawsze z `APP_URL`) |

5. **Persistent Storage** (koniecznie, inaczej po redeployu znikną zmiany z panelu):

   | Nazwa | Ścieżka w kontenerze |
   | --- | --- |
   | `bhpnorma-db` | `/app/storage/db` |
   | `bhpnorma-files` | `/app/storage/app` |

   Przy pierwszym starcie puste wolumeny wypełniają się danymi z obrazu (baza i pliki ze starego hostingu).
   Kolejne deploye ich nie nadpisują.
6. **Health check:** ścieżka `/`, port `80`.
7. Deploy. Strona powinna odpowiadać pod adresem testowym, a `/backend` przekierować na logowanie.
   Loginy i hasła do panelu są te same co na AZ.pl.

## Kopia zapasowa

Wystarczy skopiować dwa wolumeny: plik `database.sqlite` i katalog `storage/app`.
W Coolify można ustawić zaplanowane zadanie albo kopiować je z serwera, np.:

```sh
docker cp <kontener>:/app/storage/db/database.sqlite ./backup-$(date +%F).sqlite
```

## Co zmieniono względem AZ.pl

- `config/database.php`, `config/app.php`, `config/cms.php`, `config/services.php`, `config/mail.php`:
  ustawienia czytane ze zmiennych środowiskowych; hasło do starej bazy MySQL, stary klucz aplikacji
  i klucz Mailgun usunięte z kodu. `debug` domyślnie wyłączony.
- `.htaccess`: usunięte przekierowanie na HTTPS i `CGI_HANDLER` z AZ.pl (HTTPS obsługuje Coolify/Traefik;
  przekierowanie w Apache dawałoby pętlę za proxy).
- `plugins/rdnk/mediacontents/models/ContentsImages.php` i `plugins/rainlab/blog/models/Post.php`:
  losowe sortowanie działa na SQLite (`RANDOM()` zamiast MySQL-owego `RAND()`).
- Usunięte śmieci hostingu: `stats/`, `cgi-bin/`, `error/`, `rudnik/`, pusty `index.html`
  (Apache pokazywałby go zamiast strony), pliki `.DS_Store`, cache i logi.

## Bezpieczeństwo

PHP 7.1 i Laravel 5.1 nie dostają już poprawek bezpieczeństwa. Kontener izoluje stronę od reszty serwera,
ale warto ograniczyć dostęp do `/backend` (np. Basic Auth albo whitelist IP w Coolify/Traefik)
i w przyszłości rozważyć aktualizację October CMS.

## Narzędzia

`tools/mysql2sqlite.php` to skrypt, którym przeniesiono bazę z MySQL do SQLite (schemat, indeksy, dane):

```sh
php tools/mysql2sqlite.php HOST BAZA UZYTKOWNIK HASLO docker/database.sqlite
```
