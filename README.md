# MusicStream API

REST API for the MusicStream platform (KTU, T120B165). Laravel 12 + Sanctum + MySQL 8.

## Run (Docker)

```bash
docker compose up --build
```

First start downloads Laravel, applies the code from `overlay/`, runs migrations and seeders, and serves
the API at **http://localhost:8000/api**. Later starts are fast. `api/` contains the full Laravel project (commit it).

## Demo accounts (password for all: `password`)

| Role | Email |
|---|---|
| Admin | admin@musicstream.lt |
| Artist | artist1@musicstream.lt, artist2@..., artist3@... |
| Artist (pending approval) | pending.artist@musicstream.lt |
| Listener | listener1@musicstream.lt … listener4@... |

## Endpoints (16)

| # | Method | Path | Who | Success |
|---|---|---|---|---|
| 1 | POST | /register | public | 201 |
| 2 | POST | /login | public | 200 |
| 3 | POST | /logout | any | 200 |
| 4 | POST | /playlists | any | 201 |
| 5 | PUT | /playlists/{id} | owner | 200 |
| 6 | POST | /playlists/{id}/tracks | owner | 201 |
| 7 | GET | /playlists | any | 200 |
| 8 | GET | /playlists/{id} | any | 200 |
| 9 | POST | /playlists/{id}/ratings | any (not owner) | 201 / 200 |
| 10 | GET | /users/{id} | any | 200 |
| 11 | POST | /tracks (multipart) | artist | 201 |
| 12 | GET | /tracks | any | 200 |
| 13 | PATCH | /users/{id}/approve | admin | 200 |
| 14 | PATCH | /tracks/{id}/approve | admin | 200 |
| 15 | DELETE | /users/{id} | admin | 204 |
| 16 | DELETE | /tracks/{id} | admin | 200 |

Errors: 401 no token, 403 wrong role/owner, 404 not found, 409 duplicate track, 422 validation.
Full contract: [`openapi.yaml`](openapi.yaml) (open in https://editor.swagger.io).

## Postman demo

Import `postman/MusicStream.postman_collection.json` and run the collection (the audio upload uses
`samples/demo.wav`; in the Postman app re-select the file on the "Upload track" request).
CLI: `newman run postman/MusicStream.postman_collection.json --working-dir .`
The collection runs the happy path for all 16 methods plus 401/403/404/409/422 and 201/204 cases.
Re-seed before a second run: `docker compose exec app sh -c "cd api && php artisan migrate:fresh --seed"`.

## Structure

`overlay/` – our code copied over a fresh Laravel install (routes, controllers, models, migrations, seeder).
