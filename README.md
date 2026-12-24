# Termin za fudbal

Web aplikacija za rezervaciju termina na fudbalskim terenima. Igrač pronađe centar, izabere teren i slobodan termin i rezerviše ga, a vlasnik uređuje svoje centre i prati rezervacije.

## Tehnologije

| Deo | Tehnologija |
|---|---|
| Backend | Laravel 12 (PHP 8.2), REST API, Laravel Sanctum |
| Frontend | React 19, TypeScript, Vite, React Router |
| Baza | MySQL / MariaDB (XAMPP) |
| Prognoza | Open-Meteo |
| API dokumentacija | Scramble |

## Uloge

| | Gost | Igrač | Vlasnik | Admin |
|---|---|---|---|---|
| Pregled centara, terena, slobodnih termina i recenzija | ✅ | ✅ | ✅ | ✅ |
| Rezervisanje na svoje ime | | ✅ | ✅ | ✅ |
| Ocenjivanje svog završenog termina | | ✅ | ✅ | ✅ |
| Dodavanje centara | | | ✅ | |
| Izmena i brisanje centara i terena, dodavanje terena | | | svojih | svih |
| Pregled i otkazivanje tuđih rezervacija | | | na svojim terenima | svih |
| Pregled korisnika i promena uloge | | | | ✅ |

## Pravila

- Termin počinje na pun sat, traje 1 do 3 sata i mora biti između 08 i 24 h.
- Termini na istom terenu ne mogu da se preklapaju, a ista osoba ne može da ima dva termina u isto vreme.
- Igrač otkazuje najkasnije 2 sata pre početka, a vlasnik terena i admin do početka.
- Kada vreme prođe, termin sam dobija status završenog.
- Termin može da se oceni jednom, tek kada se završi. Niko ne ocenjuje teren u svom centru.
- Teren ili centar sa zakazanim terminom ne može da se obriše. Posle brisanja istorija rezervacija ostaje sačuvana.

## Pokretanje (Windows + XAMPP)

Potrebno je: XAMPP sa PHP 8.2, Composer i Node.js 22.12 ili noviji.

### 1. Baza

U XAMPP-u pokreni **Apache** i **MySQL**, otvori http://localhost/phpmyadmin i napravi praznu bazu `rezervacija_termina` (`utf8mb4_unicode_ci`).

### 2. Backend

```powershell
cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API radi na http://127.0.0.1:8000. Ako MySQL ne koristi port 3306, promeni `DB_PORT` u fajlu `.env` pre migracija.

### 3. Automatsko završavanje termina

U drugom prozoru:

```powershell
cd backend
php artisan schedule:work
```

### 4. Frontend

U trećem prozoru:

```powershell
cd frontend
npm install
npm run dev
```

Aplikacija je na http://localhost:5173.

## Probni nalozi

Prave se komandom `php artisan migrate --seed`. Lozinka za sve je `lozinka123`.

| Uloga | Email |
|---|---|
| Igrač | `igrac@example.com` |
| Vlasnik | `vlasnik@example.com` |
| Admin | `admin@example.com` |

## API

Interaktivna dokumentacija je na http://127.0.0.1:8000/docs/api. Sve adrese počinju sa `/api`, a zaštićene rute traže zaglavlje `Authorization: Bearer <token>`.

| Metoda | Adresa | Pristup |
|---|---|---|
| POST | `/register`, `/login` | svi |
| POST | `/logout` | prijavljeni |
| GET | `/me` | prijavljeni |
| GET | `/sports-centers`, `/sports-centers/{id}`, `/sports-centers/{id}/pitches` | svi |
| POST | `/sports-centers` | vlasnik |
| PUT, DELETE | `/sports-centers/{id}` | vlasnik centra, admin |
| GET | `/pitches/{id}`, `/pitches/{id}/busy-slots`, `/pitches/{id}/reviews`, `/pitches/{id}/weather` | svi |
| POST | `/sports-centers/{id}/pitches` | vlasnik centra, admin |
| PUT, DELETE | `/pitches/{id}` | vlasnik centra, admin |
| POST | `/pitches/{id}/reservations` | prijavljeni |
| GET | `/reservations` | prijavljeni |
| PATCH | `/reservations/{id}/cancel` | onaj ko je rezervisao, vlasnik terena, admin |
| POST | `/reservations/{id}/review` | onaj ko je rezervisao |
| DELETE | `/reviews/{id}` | autor, admin |
| GET | `/users` | admin |
| PATCH | `/users/{id}/role` | admin |

## Testovi

```powershell
cd backend
php artisan test
```

Testovi koriste zasebnu bazu u memoriji, pa ne menjaju podatke aplikacije.

## Struktura

```
backend/    Laravel REST API, migracije i testovi
frontend/   React aplikacija
```
