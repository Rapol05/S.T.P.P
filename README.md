# MusicStream API

> Galutinė projekto ataskaita: [ATASKAITA.md](ATASKAITA.md) · API specifikacija: [api-spec.yaml](api-spec.yaml) · API pavyzdžiai: [docs/API.md](docs/API.md)

REST API for the MusicStream platform (KTU, T120B165, lab 1). Laravel 12 + Sanctum + MySQL 8.

## Run (Docker)

```bash
docker compose up --build
```

First start downloads Laravel, applies the code from `overlay/`, migrates, seeds and serves the API at
**http://localhost:8000/api** (health check: http://localhost:8000/up). Every start resets the DB with seed data.
`api/` is the generated Laravel project (commit it).

## Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Admin | admin@musicstream.lt |
| Artist | artist1@musicstream.lt, artist2@..., artist3@... |
| Artist (pending approval) | pending.artist@musicstream.lt |
| Listener | listener1@musicstream.lt … listener4@... |

## Resource hierarchy (one-to-many chain, users are not part of it)

```
Genre  ->  Track  ->  Comment
/genres/{genre}/tracks/{track}/comments/{comment}
```
Scoping is enforced: a track requested under the wrong genre (or a comment under the wrong track) returns 404.
Seed data: 6 genres, 12 tracks, 10 comments, plus 6 playlists with ratings.

## Endpoints

| Resource | Endpoints |
|---|---|
| Auth | POST /register, POST /login, POST /refresh, POST /logout, GET /me |
| Genres | GET /genres, POST /genres, GET/PUT/DELETE /genres/{genre} |
| Tracks | GET, POST /genres/{genre}/tracks; GET/PUT/DELETE /genres/{genre}/tracks/{track}; GET /tracks (catalog); PATCH /tracks/{track}/approve |
| Comments | GET, POST …/tracks/{track}/comments; GET/PUT/DELETE …/comments/{comment} |
| Playlists | GET, POST /playlists; GET/PUT/DELETE /playlists/{playlist}; POST …/tracks; POST …/ratings |
| Users | GET /users/{user} (profile – composite resource), PATCH /users/{user}/approve, DELETE /users/{user} |

- **Pagination:** all lists (`?page=`). **Filtering:** genres `?search=`, tracks `?title=&artist_id=`, comments `?search=&user_id=`, playlists `?search=&user_id=`, catalog `?genre_id=&title=`.
- **Hypermedia:** genres, tracks, comments and playlists contain `_links` (self, parent/children, collection).
- **Status codes:** 200, 201, 204, 401, 403, 404, 409, 422 – no 500s expected.

Full contract: [`api-spec.yaml`](api-spec.yaml) (open at https://editor.swagger.io).

## Postman

Import `postman/MusicStream.postman_collection.json` and run the collection (the upload request uses
`samples/demo.wav`; re-select the file in the Postman app if needed).
CLI: `newman run postman/MusicStream.postman_collection.json --working-dir .`
Restart the containers before a second run (seed data resets on start).

`postman/build_collection.py` and `build_openapi.py` regenerate the collection and spec.

## Authentication and authorization (Lab 2)

- **JWT access token** (HS256, 15 min) with claims `sub` (user ID), `role`, `jti`, `iss`, `iat`, `nbf`, `exp`; sent as `Authorization: Bearer <token>`.
- **Refresh token** (random, 7 days, stored hashed in DB, rotated on every use, reuse detection).
- `POST /login` returns both, `POST /refresh` exchanges a refresh token for a new pair, `POST /logout` revokes the access token (by `jti`) and all refresh tokens.
- Roles `listener`, `artist`, `admin` are checked from the token claim (`role:` middleware); ownership checks protect other users' playlists, tracks and comments.
- The signing secret `JWT_SECRET` is generated into `api/.env` on first start (never committed). TTLs: `JWT_ACCESS_TTL`, `JWT_REFRESH_TTL` (seconds) in `api/.env`.
- Details for the defence: see `DEFENCE.md`, section 13.

## Frontend (Lab 3)

`frontend/index.html` is a single-file responsive web app (HTML + CSS + JavaScript, no build step) that uses the API:
register, login, automatic token refresh, and create/read/update/delete for genres, tracks and comments with modal forms.
With Docker running, open **http://localhost:8081**. For hosting, upload the `frontend/` folder to any static host and set
`API_URL` at the top of the script in `index.html` to the deployed API address.

