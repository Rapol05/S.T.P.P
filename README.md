# MusicStream API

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
| Auth | POST /register, POST /login, POST /logout |
| Genres | GET /genres, POST /genres, GET/PUT/DELETE /genres/{genre} |
| Tracks | GET, POST /genres/{genre}/tracks; GET/PUT/DELETE /genres/{genre}/tracks/{track}; GET /tracks (catalog); PATCH /tracks/{track}/approve |
| Comments | GET, POST …/tracks/{track}/comments; GET/PUT/DELETE …/comments/{comment} |
| Playlists | GET, POST /playlists; GET/PUT/DELETE /playlists/{playlist}; POST …/tracks; POST …/ratings |
| Users | GET /users/{user} (profile – composite resource), PATCH /users/{user}/approve, DELETE /users/{user} |

- **Pagination:** all lists (`?page=`). **Filtering:** genres `?search=`, tracks `?title=&artist_id=`, comments `?search=&user_id=`, playlists `?search=&user_id=`, catalog `?genre_id=&title=`.
- **Hypermedia:** genres, tracks, comments and playlists contain `_links` (self, parent/children, collection).
- **Status codes:** 200, 201, 204, 401, 403, 404, 409, 422 – no 500s expected.

Full contract: [`openapi.yaml`](openapi.yaml) (open at https://editor.swagger.io).

## Postman

Import `postman/MusicStream.postman_collection.json` and run the collection (the upload request uses
`samples/demo.wav`; re-select the file in the Postman app if needed).
CLI: `newman run postman/MusicStream.postman_collection.json --working-dir .`
Restart the containers before a second run (seed data resets on start).

`postman/build_collection.py` and `build_openapi.py` regenerate the collection and spec.
