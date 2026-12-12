# Kraśnik dla młodych przedsiębiorców

Platforma do sprawdzania pomysłów na usługi w Kraśniku: mapa firm/luk/hotspotów, ankieta mieszkańców, forum z oceną AI oraz karta wyniku.

## Wymagania

- Docker Desktop (zalecane) **lub** XAMPP / hosting z PHP 8.1+ i MySQL

## Uruchomienie (Docker)

```bash
cp .env.example .env
# opcjonalnie: AI_API_KEY=sk-...  GOOGLE_MAPS_KEY=...  ADMIN_PASSWORD=...
docker compose up -d --build
```

- Strona: http://localhost:8080  
- phpMyAdmin: http://localhost:8081 (root / rootsecret)  
- Panel admina: http://localhost:8080/admin/ (hasło z `.env`, domyślnie `admin123`)

## Wagi wyniku (karta pomysłu)

Zapisane w `config.php` i używane w `api/results.php`:

| Składnik              | Waga |
|-----------------------|------|
| Konkurencja (mapa)    | 0,30 |
| Potrzeba mieszkańców  | 0,30 |
| Opinia społeczności   | 0,25 |
| Gotowość do zakupu    | 0,15 |

Obliczenia wykonuje wyłącznie PHP na danych z bazy. AI (jeśli skonfigurowane) opisuje wynik słowami i ocenia posty forum – **nie generuje liczb**.

Poziomy wiarygodności: &lt;30 punktów danych → orientacyjnie; 30–100 → średnia; &gt;100 → dobra.

## Struktura

- `public/` – frontend (HTML/CSS/JS)
- `api/` – endpointy JSON (PHP)
- `schema.sql` – baza + dane startowe
- `config.php` – połączenie i stałe (klucze ze zmiennych środowiskowych)

## Mapa

Domyślnie używany jest **Leaflet + OpenStreetMap** (bez klucza Google).  
Opcjonalnie możesz podmienić warstwę na Google Maps JS API – klucz publiczny ustaw w `.env` jako `GOOGLE_MAPS_KEY` i ogranicz referrerem w konsoli Google.

## AI

- Chat: `api/chat.php` – przy braku `AI_API_KEY` działa tryb regułowy na danych z bazy.
- Ocena postów: przy dodaniu posta generowany jest wynik deterministyczny z danych bazy (luki, firmy); przy kluczu można rozszerzyć o wywołanie modelu.

## Bezpieczeństwo (prototyp)

- Hasła/klucze tylko w env / `config.php`
- Tekst użytkowników do DOM przez `textContent`
- Głosy: jeden na hash urządzenia
- Honeypot w ankiecie
- Limit chatbota: 20 zapytań / h / urządzenie

Przed produkcją: HTTPS, silne hasło admina, pełna polityka RODO, backup bazy.
