# MusicStream API – naudojimo pavyzdžiai

Dokumentas sugeneruotas iš [`api-spec.yaml`](../api-spec.yaml). Bazinis adresas: `http://localhost:8000/api`. 
Visi atsakymai – JSON. Apsaugotiems metodams reikalinga antraštė `Authorization: Bearer <access_token>` (gaunama per `POST /login`).

## `POST /register`

**Register a listener or artist** · sritis: Auth · vieša (be žetono)

| Kodas | Reikšmė |
|---|---|
| 201 | Created (artists need admin approval) |
| 422 | Validation failed |
| 429 | Too many requests (rate limit: 60 per minute) |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/register" \
  -H "Content-Type: application/json" \
  -d '{"name": "Jonas", "email": "jonas@example.com", "password": "secret123", "role": "listener"}'
```

**Atsakymas (201)**

```json
{
  "message": "Registered successfully.",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis",
    "email": "listener1@musicstream.lt",
    "role": "listener",
    "is_approved": true,
    "created_at": "2026-12-01T10:00:00.000000Z",
    "updated_at": "2026-12-01T10:00:00.000000Z"
  }
}
```

## `POST /login`

**Log in: returns a short-lived JWT access token and a long-lived refresh token** · sritis: Auth · vieša (be žetono)

| Kodas | Reikšmė |
|---|---|
| 200 | Logged in |
| 401 | Invalid credentials |
| 403 | Account not approved |
| 422 | Validation failed |
| 429 | Too many requests (rate limit: 60 per minute) |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/login" \
  -H "Content-Type: application/json" \
  -d '{"email": "listener1@musicstream.lt", "password": "password"}'
```

**Atsakymas (200)**

```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiI2Iiwicm9sZSI6Imxpc3RlbmVyIiwiZXhwIjoxNzk2MDAwOTAwfQ.4mQ...",
  "expires_in": 900,
  "refresh_token": "9f2c4b1e7a6d03c58e1b92f4d7a0c3e6b5a8f1d2c4e7096a3b5d8f0e1c2a4b6d",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis",
    "email": "listener1@musicstream.lt",
    "role": "listener",
    "is_approved": true,
    "created_at": "2026-12-01T10:00:00.000000Z",
    "updated_at": "2026-12-01T10:00:00.000000Z"
  }
}
```

## `POST /logout`

**Revoke the current access token and all refresh tokens of the user** · sritis: Auth · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Logged out |
| 401 | Missing or invalid token |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/logout" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "message": "Logged out."
}
```

## `POST /refresh`

**Exchange a refresh token for a new access + refresh token (rotation)** · sritis: Auth · vieša (be žetono)

| Kodas | Reikšmė |
|---|---|
| 200 | New token pair |
| 401 | Invalid, expired, revoked or reused refresh token |
| 422 | Validation failed |
| 429 | Too many requests (rate limit: 60 per minute) |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/refresh" \
  -H "Content-Type: application/json" \
  -d '{"refresh_token": "9f2c4b1e7a6d03c58e1b92f4d7a0c3e6b5a8f1d2c4e7096a3b5d8f0e1c2a4b6d"}'
```

**Atsakymas (200)**

```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiI2Iiwicm9sZSI6Imxpc3RlbmVyIiwiZXhwIjoxNzk2MDAwOTAwfQ.4mQ...",
  "expires_in": 900,
  "refresh_token": "9f2c4b1e7a6d03c58e1b92f4d7a0c3e6b5a8f1d2c4e7096a3b5d8f0e1c2a4b6d",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis",
    "email": "listener1@musicstream.lt",
    "role": "listener",
    "is_approved": true,
    "created_at": "2026-12-01T10:00:00.000000Z",
    "updated_at": "2026-12-01T10:00:00.000000Z"
  }
}
```

## `GET /me`

**Current user and the claims stored inside the access token** · sritis: Auth · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | User and claims |
| 401 | Missing or invalid token |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/me" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "user": {
    "id": 6,
    "name": "Jonas Petraitis",
    "email": "listener1@musicstream.lt",
    "role": "listener",
    "is_approved": true,
    "created_at": "2026-12-01T10:00:00.000000Z",
    "updated_at": "2026-12-01T10:00:00.000000Z"
  },
  "claims": {
    "iss": "http://localhost:8000",
    "iat": 1796000000,
    "nbf": 1796000000,
    "exp": 1796000900,
    "sub": "6",
    "role": "listener",
    "jti": "3f1c9e2a-6b4d-4c8e-9a17-5d2b8e0f7a31"
  }
}
```

## `GET /genres`

**LIST genres (paginated, filter by name)** · sritis: Genres · reikalingas JWT

Užklausos parametrai: `search`, `page`

| Kodas | Reikšmė |
|---|---|
| 200 | Page of genres |
| 401 | Missing or invalid token |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 6,
      "name": "Jazz",
      "description": "Modern and classic jazz, from trios to big bands.",
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "tracks_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/6",
        "tracks": "http://localhost:8000/api/genres/6/tracks",
        "collection": "http://localhost:8000/api/genres"
      }
    }
  ],
  "per_page": 10,
  "last_page": 1,
  "total": 1,
  "next_page_url": null,
  "prev_page_url": null,
  "path": "http://localhost:8000/api/genres"
}
```

## `POST /genres`

**CREATE genre (admin)** · sritis: Genres · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 201 | Created |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/genres" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"name": "Hip-Hop", "description": "Rap and beats"}'
```

**Atsakymas (201)**

```json
{
  "id": 6,
  "name": "Jazz",
  "description": "Modern and classic jazz, from trios to big bands.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "tracks_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/6",
    "tracks": "http://localhost:8000/api/genres/6/tracks",
    "collection": "http://localhost:8000/api/genres"
  }
}
```

## `GET /genres/{genre}`

**READ genre** · sritis: Genres · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Genre |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 6,
  "name": "Jazz",
  "description": "Modern and classic jazz, from trios to big bands.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "tracks_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/6",
    "tracks": "http://localhost:8000/api/genres/6/tracks",
    "collection": "http://localhost:8000/api/genres"
  }
}
```

## `PUT /genres/{genre}`

**UPDATE genre (admin)** · sritis: Genres · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Updated |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X PUT "http://localhost:8000/api/genres/1" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"description": "Updated description"}'
```

**Atsakymas (200)**

```json
{
  "id": 6,
  "name": "Jazz",
  "description": "Modern and classic jazz, from trios to big bands.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "tracks_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/6",
    "tracks": "http://localhost:8000/api/genres/6/tracks",
    "collection": "http://localhost:8000/api/genres"
  }
}
```

## `DELETE /genres/{genre}`

**DELETE genre (admin, must be empty)** · sritis: Genres · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 204 | Deleted, no content |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 409 | Conflict |

**Užklausa**

```bash
curl -X DELETE "http://localhost:8000/api/genres/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (204)** – be turinio.

## `GET /genres/{genre}/tracks`

**LIST tracks of a genre (paginated, filter title / artist_id)** · sritis: Tracks · reikalingas JWT

Užklausos parametrai: `title`, `artist_id`, `page`

| Kodas | Reikšmė |
|---|---|
| 200 | Page of tracks |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres/1/tracks" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "genre_id": 1,
      "title": "Midnight Pier",
      "description": "Late-night drive through a neon-lit harbour.",
      "is_approved": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
      "artist": {
        "id": 2,
        "name": "Neon Harbor"
      },
      "comments_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1",
        "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "genre": "http://localhost:8000/api/genres/1",
        "artist": "http://localhost:8000/api/users/2",
        "collection": "http://localhost:8000/api/genres/1/tracks"
      }
    }
  ],
  "per_page": 10,
  "last_page": 1,
  "total": 1,
  "next_page_url": null,
  "prev_page_url": null,
  "path": "http://localhost:8000/api/genres/1/tracks"
}
```

## `POST /genres/{genre}/tracks`

**CREATE (upload) track in a genre (approved artist)** · sritis: Tracks · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 201 | Created, awaiting approval |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/genres/1/tracks" \
  -H "Authorization: Bearer <access_token>" \
  -F "title=Demo Track" -F "description=Uploaded from the web UI" -F "audio=@samples/demo.wav"
```

**Atsakymas (201)**

```json
{
  "id": 13,
  "user_id": 2,
  "genre_id": 1,
  "title": "Midnight Pier",
  "description": "Late-night drive through a neon-lit harbour.",
  "is_approved": false,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
  "artist": {
    "id": 2,
    "name": "Neon Harbor"
  },
  "comments_count": null,
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1",
    "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "genre": "http://localhost:8000/api/genres/1",
    "artist": "http://localhost:8000/api/users/2",
    "collection": "http://localhost:8000/api/genres/1/tracks"
  }
}
```

## `GET /genres/{genre}/tracks/{track}`

**READ track** · sritis: Tracks · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Track |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres/1/tracks/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "user_id": 2,
  "genre_id": 1,
  "title": "Midnight Pier",
  "description": "Late-night drive through a neon-lit harbour.",
  "is_approved": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
  "artist": {
    "id": 2,
    "name": "Neon Harbor"
  },
  "comments_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1",
    "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "genre": "http://localhost:8000/api/genres/1",
    "artist": "http://localhost:8000/api/users/2",
    "collection": "http://localhost:8000/api/genres/1/tracks"
  }
}
```

## `PUT /genres/{genre}/tracks/{track}`

**UPDATE track (owner or admin)** · sritis: Tracks · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Updated |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X PUT "http://localhost:8000/api/genres/1/tracks/1" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"title": "Midnight Pier (remastered)", "description": "New description", "genre_id": 1}'
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "user_id": 2,
  "genre_id": 1,
  "title": "Midnight Pier",
  "description": "Late-night drive through a neon-lit harbour.",
  "is_approved": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
  "artist": {
    "id": 2,
    "name": "Neon Harbor"
  },
  "comments_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1",
    "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "genre": "http://localhost:8000/api/genres/1",
    "artist": "http://localhost:8000/api/users/2",
    "collection": "http://localhost:8000/api/genres/1/tracks"
  }
}
```

## `DELETE /genres/{genre}/tracks/{track}`

**DELETE track (owner or admin)** · sritis: Tracks · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Deleted |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X DELETE "http://localhost:8000/api/genres/1/tracks/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "message": "Track deleted."
}
```

## `GET /genres/{genre}/tracks/{track}/comments`

**LIST comments of a track (paginated, filter search / user_id)** · sritis: Comments · reikalingas JWT

Užklausos parametrai: `search`, `user_id`, `page`

| Kodas | Reikšmė |
|---|---|
| 200 | Page of comments |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres/1/tracks/1/comments" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "track_id": 1,
      "user_id": 6,
      "body": "Perfect soundtrack for a night drive. The synth lead is fantastic.",
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "user": {
        "id": 6,
        "name": "Jonas Petraitis"
      },
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1/comments/1",
        "collection": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "track": "http://localhost:8000/api/genres/1/tracks/1",
        "author": "http://localhost:8000/api/users/6"
      }
    }
  ],
  "per_page": 10,
  "last_page": 1,
  "total": 1,
  "next_page_url": null,
  "prev_page_url": null,
  "path": "http://localhost:8000/api/genres/1/tracks/1/comments"
}
```

## `POST /genres/{genre}/tracks/{track}/comments`

**CREATE comment** · sritis: Comments · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 201 | Created |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/genres/1/tracks/1/comments" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"body": "Great track!"}'
```

**Atsakymas (201)**

```json
{
  "id": 1,
  "track_id": 1,
  "user_id": 6,
  "body": "Perfect soundtrack for a night drive. The synth lead is fantastic.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1/comments/1",
    "collection": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "track": "http://localhost:8000/api/genres/1/tracks/1",
    "author": "http://localhost:8000/api/users/6"
  }
}
```

## `GET /genres/{genre}/tracks/{track}/comments/{comment}`

**READ comment** · sritis: Comments · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Comment |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/genres/1/tracks/1/comments/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "track_id": 1,
  "user_id": 6,
  "body": "Perfect soundtrack for a night drive. The synth lead is fantastic.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1/comments/1",
    "collection": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "track": "http://localhost:8000/api/genres/1/tracks/1",
    "author": "http://localhost:8000/api/users/6"
  }
}
```

## `PUT /genres/{genre}/tracks/{track}/comments/{comment}`

**UPDATE comment (author)** · sritis: Comments · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Updated |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X PUT "http://localhost:8000/api/genres/1/tracks/1/comments/1" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"body": "Edited: still a great track!"}'
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "track_id": 1,
  "user_id": 6,
  "body": "Perfect soundtrack for a night drive. The synth lead is fantastic.",
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1/comments/1",
    "collection": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "track": "http://localhost:8000/api/genres/1/tracks/1",
    "author": "http://localhost:8000/api/users/6"
  }
}
```

## `DELETE /genres/{genre}/tracks/{track}/comments/{comment}`

**DELETE comment (author or admin)** · sritis: Comments · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 204 | Deleted, no content |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X DELETE "http://localhost:8000/api/genres/1/tracks/1/comments/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (204)** – be turinio.

## `GET /tracks`

**Flat catalog of approved tracks (filter genre_id, title)** · sritis: Tracks · reikalingas JWT

Užklausos parametrai: `genre_id`, `title`, `page`

| Kodas | Reikšmė |
|---|---|
| 200 | Page of tracks |
| 401 | Missing or invalid token |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/tracks" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "genre_id": 1,
      "title": "Midnight Pier",
      "description": "Late-night drive through a neon-lit harbour.",
      "is_approved": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
      "artist": {
        "id": 2,
        "name": "Neon Harbor"
      },
      "comments_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1",
        "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "genre": "http://localhost:8000/api/genres/1",
        "artist": "http://localhost:8000/api/users/2",
        "collection": "http://localhost:8000/api/genres/1/tracks"
      }
    }
  ],
  "per_page": 10,
  "last_page": 1,
  "total": 1,
  "next_page_url": null,
  "prev_page_url": null,
  "path": "http://localhost:8000/api/tracks"
}
```

## `PATCH /tracks/{track}/approve`

**Approve track (admin)** · sritis: Admin · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Approved |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X PATCH "http://localhost:8000/api/tracks/1/approve" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "user_id": 2,
  "genre_id": 1,
  "title": "Midnight Pier",
  "description": "Late-night drive through a neon-lit harbour.",
  "is_approved": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
  "artist": {
    "id": 2,
    "name": "Neon Harbor"
  },
  "comments_count": 2,
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1",
    "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "genre": "http://localhost:8000/api/genres/1",
    "artist": "http://localhost:8000/api/users/2",
    "collection": "http://localhost:8000/api/genres/1/tracks"
  }
}
```

## `GET /playlists`

**LIST published playlists (paginated, filter search / user_id)** · sritis: Playlists · reikalingas JWT

Užklausos parametrai: `search`, `user_id`, `page`

| Kodas | Reikšmė |
|---|---|
| 200 | Page of playlists |
| 401 | Missing or invalid token |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/playlists" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "user_id": 6,
      "title": "Night Drive",
      "description": "Synth and electronic for long roads.",
      "is_published": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "user": {
        "id": 6,
        "name": "Jonas Petraitis"
      },
      "tracks_count": 3,
      "ratings_avg_score": 4.5,
      "_links": {
        "self": "http://localhost:8000/api/playlists/1",
        "tracks": "http://localhost:8000/api/playlists/1/tracks",
        "ratings": "http://localhost:8000/api/playlists/1/ratings",
        "owner": "http://localhost:8000/api/users/6",
        "collection": "http://localhost:8000/api/playlists"
      }
    }
  ],
  "per_page": 10,
  "last_page": 1,
  "total": 1,
  "next_page_url": null,
  "prev_page_url": null,
  "path": "http://localhost:8000/api/playlists"
}
```

## `POST /playlists`

**CREATE playlist** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 201 | Created |
| 401 | Missing or invalid token |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/playlists" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"title": "Road trip", "description": "Songs for the road"}'
```

**Atsakymas (201)**

```json
{
  "id": 1,
  "user_id": 6,
  "title": "Night Drive",
  "description": "Synth and electronic for long roads.",
  "is_published": false,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "tracks_count": null,
  "ratings_avg_score": null,
  "_links": {
    "self": "http://localhost:8000/api/playlists/1",
    "tracks": "http://localhost:8000/api/playlists/1/tracks",
    "ratings": "http://localhost:8000/api/playlists/1/ratings",
    "owner": "http://localhost:8000/api/users/6",
    "collection": "http://localhost:8000/api/playlists"
  }
}
```

## `GET /playlists/{playlist}`

**READ playlist with tracks and average rating** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Playlist |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/playlists/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "user_id": 6,
  "title": "Night Drive",
  "description": "Synth and electronic for long roads.",
  "is_published": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "tracks_count": 3,
  "ratings_avg_score": 4.5,
  "_links": {
    "self": "http://localhost:8000/api/playlists/1",
    "tracks": "http://localhost:8000/api/playlists/1/tracks",
    "ratings": "http://localhost:8000/api/playlists/1/ratings",
    "owner": "http://localhost:8000/api/users/6",
    "collection": "http://localhost:8000/api/playlists"
  },
  "tracks": [
    {
      "id": 1,
      "user_id": 2,
      "genre_id": 1,
      "title": "Midnight Pier",
      "description": "Late-night drive through a neon-lit harbour.",
      "is_approved": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
      "artist": {
        "id": 2,
        "name": "Neon Harbor"
      },
      "comments_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1",
        "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "genre": "http://localhost:8000/api/genres/1",
        "artist": "http://localhost:8000/api/users/2",
        "collection": "http://localhost:8000/api/genres/1/tracks"
      }
    }
  ],
  "ratings_count": 2
}
```

## `PUT /playlists/{playlist}`

**UPDATE / publish own playlist** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Updated |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X PUT "http://localhost:8000/api/playlists/1" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"description": "Published!", "is_published": true}'
```

**Atsakymas (200)**

```json
{
  "id": 1,
  "user_id": 6,
  "title": "Night Drive",
  "description": "Synth and electronic for long roads.",
  "is_published": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "tracks_count": 3,
  "ratings_avg_score": 4.5,
  "_links": {
    "self": "http://localhost:8000/api/playlists/1",
    "tracks": "http://localhost:8000/api/playlists/1/tracks",
    "ratings": "http://localhost:8000/api/playlists/1/ratings",
    "owner": "http://localhost:8000/api/users/6",
    "collection": "http://localhost:8000/api/playlists"
  }
}
```

## `DELETE /playlists/{playlist}`

**DELETE playlist (owner or admin)** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 204 | Deleted, no content |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X DELETE "http://localhost:8000/api/playlists/1" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (204)** – be turinio.

## `POST /playlists/{playlist}/tracks`

**Add approved track to own playlist** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 201 | Added |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 409 | Conflict |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/playlists/1/tracks" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"track_id": 1}'
```

**Atsakymas (201)**

```json
{
  "id": 1,
  "user_id": 6,
  "title": "Night Drive",
  "description": "Synth and electronic for long roads.",
  "is_published": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z",
  "user": {
    "id": 6,
    "name": "Jonas Petraitis"
  },
  "tracks_count": 3,
  "ratings_avg_score": 4.5,
  "_links": {
    "self": "http://localhost:8000/api/playlists/1",
    "tracks": "http://localhost:8000/api/playlists/1/tracks",
    "ratings": "http://localhost:8000/api/playlists/1/ratings",
    "owner": "http://localhost:8000/api/users/6",
    "collection": "http://localhost:8000/api/playlists"
  },
  "tracks": [
    {
      "id": 1,
      "user_id": 2,
      "genre_id": 1,
      "title": "Midnight Pier",
      "description": "Late-night drive through a neon-lit harbour.",
      "is_approved": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
      "artist": {
        "id": 2,
        "name": "Neon Harbor"
      },
      "comments_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1",
        "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "genre": "http://localhost:8000/api/genres/1",
        "artist": "http://localhost:8000/api/users/2",
        "collection": "http://localhost:8000/api/genres/1/tracks"
      }
    }
  ]
}
```

## `POST /playlists/{playlist}/ratings`

**Rate another user's published playlist (1-5)** · sritis: Playlists · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Rating updated |
| 201 | Rating created |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X POST "http://localhost:8000/api/playlists/1/ratings" \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"score": 5}'
```

**Atsakymas (200)**

```json
{
  "id": 9,
  "playlist_id": 1,
  "user_id": 7,
  "score": 4,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z"
}
```

## `GET /users/{user}`

**Profile composed of user, playlists, tracks and statistics** · sritis: Users · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Profile |
| 401 | Missing or invalid token |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X GET "http://localhost:8000/api/users/5" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 2,
  "name": "Neon Harbor",
  "role": "artist",
  "joined_at": "2026-12-01T10:00:00.000000Z",
  "stats": {
    "published_playlists": 0,
    "approved_tracks": 3,
    "comments": 0
  },
  "published_playlists": [],
  "tracks": [
    {
      "id": 1,
      "user_id": 2,
      "genre_id": 1,
      "title": "Midnight Pier",
      "description": "Late-night drive through a neon-lit harbour.",
      "is_approved": true,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z",
      "audio_url": "http://localhost:8000/storage/tracks/seed-1.mp3",
      "artist": {
        "id": 2,
        "name": "Neon Harbor"
      },
      "comments_count": 2,
      "_links": {
        "self": "http://localhost:8000/api/genres/1/tracks/1",
        "comments": "http://localhost:8000/api/genres/1/tracks/1/comments",
        "genre": "http://localhost:8000/api/genres/1",
        "artist": "http://localhost:8000/api/users/2",
        "collection": "http://localhost:8000/api/genres/1/tracks"
      }
    }
  ],
  "_links": {
    "self": "http://localhost:8000/api/users/2",
    "playlists": "http://localhost:8000/api/playlists?user_id=2"
  }
}
```

## `DELETE /users/{user}`

**Delete user (admin)** · sritis: Admin · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 204 | Deleted, no content |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |
| 422 | Validation failed |

**Užklausa**

```bash
curl -X DELETE "http://localhost:8000/api/users/5" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (204)** – be turinio.

## `PATCH /users/{user}/approve`

**Approve user registration (admin)** · sritis: Admin · reikalingas JWT

| Kodas | Reikšmė |
|---|---|
| 200 | Approved |
| 401 | Missing or invalid token |
| 403 | Not allowed for this role/user |
| 404 | Resource not found (or not inside the given parent) |

**Užklausa**

```bash
curl -X PATCH "http://localhost:8000/api/users/5/approve" \
  -H "Authorization: Bearer <access_token>"
```

**Atsakymas (200)**

```json
{
  "id": 5,
  "name": "Jonas Petraitis",
  "email": "listener1@musicstream.lt",
  "role": "artist",
  "is_approved": true,
  "created_at": "2026-12-01T10:00:00.000000Z",
  "updated_at": "2026-12-01T10:00:00.000000Z"
}
```
