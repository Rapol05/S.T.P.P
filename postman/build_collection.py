import json
H = [{"key": "Accept", "value": "application/json"}]
def tests(code, extra=""):
    return {"listen": "test", "script": {"type": "text/javascript", "exec":
        [f"pm.test('Status is {code}', () => pm.response.to.have.status({code}));"] + ([extra] if extra else [])}}
def req(name, method, path, token=None, body=None, code=200, extra="", form=None):
    r = {"method": method, "header": list(H), "url": "{{base_url}}" + path}
    if token:
        r["auth"] = {"type": "bearer", "bearer": [{"key": "token", "value": "{{%s}}" % token, "type": "string"}]}
    else:
        r["auth"] = {"type": "noauth"}
    if body is not None:
        r["header"].append({"key": "Content-Type", "value": "application/json"})
        r["body"] = {"mode": "raw", "raw": json.dumps(body, indent=2)}
    if form is not None:
        r["body"] = {"mode": "formdata", "formdata": form}
    return {"name": name, "request": r, "event": [tests(code, extra)]}
def save(var, expr): return f"pm.collectionVariables.set('{var}', {expr});"

login = lambda n, e, v: req(n, "POST", "/login", body={"email": e, "password": "password"}, code=200,
                            extra=save(v, "pm.response.json().token"))
items = [
 {"name": "1. Auth", "item": [
   login("Login admin", "admin@musicstream.lt", "admin_token"),
   login("Login listener 1", "listener1@musicstream.lt", "l1_token"),
   login("Login listener 2", "listener2@musicstream.lt", "l2_token"),
   login("Login artist 1", "artist1@musicstream.lt", "a1_token"),
   req("Register artist (201)", "POST", "/register", body={"name": "New Artist", "email": "new.artist.{{$timestamp}}@example.com", "password": "secret123", "role": "artist"},
       code=201, extra=save("new_artist_id", "pm.response.json().user.id") + save("new_artist_email", "pm.response.json().user.email")),
   req("Login unapproved artist (403)", "POST", "/login", body={"email": "{{new_artist_email}}", "password": "secret123"}, code=403),
   req("Login wrong password (401)", "POST", "/login", body={"email": "admin@musicstream.lt", "password": "wrong"}, code=401),
   req("Register invalid payload (422)", "POST", "/register", body={"email": "not-an-email"}, code=422),
   req("Admin approves artist", "PATCH", "/users/{{new_artist_id}}/approve", token="admin_token", code=200),
   {"name": "Login new artist (approved)", "request": {"method": "POST", "header": H + [{"key": "Content-Type", "value": "application/json"}], "auth": {"type": "noauth"},
     "url": "{{base_url}}/login", "body": {"mode": "raw", "raw": json.dumps({"email": "{{new_artist_email}}", "password": "secret123"})}},
    "event": [tests(200, save("new_artist_token", "pm.response.json().token"))]},
   req("No token (401)", "GET", "/genres", code=401),
 ]},
 {"name": "2. Genres (level 1: CRUD + LIST)", "item": [
   req("LIST genres (pagination)", "GET", "/genres?page=1", token="l1_token", code=200, extra="pm.test('paginated', () => pm.expect(pm.response.json()).to.have.property('per_page'));"),
   req("LIST genres filtered (search=Jazz)", "GET", "/genres?search=Jazz", token="l1_token", code=200, extra="pm.test('1 result', () => pm.expect(pm.response.json().data.length).to.eql(1));"),
   req("CREATE genre (201)", "POST", "/genres", token="admin_token", body={"name": "Hip-Hop {{$timestamp}}", "description": "Rap, beats and sampling"}, code=201, extra=save("genre_id", "pm.response.json().id")),
   req("CREATE genre as listener (403)", "POST", "/genres", token="l1_token", body={"name": "Nope"}, code=403),
   req("CREATE genre invalid (422)", "POST", "/genres", token="admin_token", body={"description": "no name"}, code=422),
   req("READ genre (hypermedia _links)", "GET", "/genres/{{genre_id}}", token="l1_token", code=200, extra="pm.test('has _links', () => pm.expect(pm.response.json()._links).to.have.property('tracks'));"),
   req("READ genre not found (404)", "GET", "/genres/999999", token="l1_token", code=404),
   req("UPDATE genre", "PUT", "/genres/{{genre_id}}", token="admin_token", body={"description": "Updated description"}, code=200),
 ]},
 {"name": "3. Tracks (level 2: /genres/{genre}/tracks)", "item": [
   req("CREATE track (201, multipart)", "POST", "/genres/{{genre_id}}/tracks", token="new_artist_token", code=201,
       form=[{"key": "title", "value": "Demo Track", "type": "text"}, {"key": "description", "value": "Uploaded from Postman", "type": "text"},
             {"key": "audio", "type": "file", "src": "samples/demo.wav"}], extra=save("track_id", "pm.response.json().id")),
   req("CREATE track as listener (403)", "POST", "/genres/{{genre_id}}/tracks", token="l1_token", code=403),
   req("CREATE track invalid (422)", "POST", "/genres/{{genre_id}}/tracks", token="new_artist_token", code=422, form=[{"key": "title", "value": "", "type": "text"}]),
   req("Admin approves track", "PATCH", "/tracks/{{track_id}}/approve", token="admin_token", code=200),
   req("LIST tracks of genre (pagination)", "GET", "/genres/{{genre_id}}/tracks", token="l1_token", code=200, extra="pm.test('1 track', () => pm.expect(pm.response.json().data.length).to.eql(1));"),
   req("LIST tracks filtered (title=Demo)", "GET", "/genres/{{genre_id}}/tracks?title=Demo", token="l1_token", code=200),
   req("READ track", "GET", "/genres/{{genre_id}}/tracks/{{track_id}}", token="l1_token", code=200),
   req("READ track under WRONG genre (scoping 404)", "GET", "/genres/1/tracks/{{track_id}}", token="l1_token", code=404),
   req("UPDATE track", "PUT", "/genres/{{genre_id}}/tracks/{{track_id}}", token="new_artist_token", body={"description": "Updated by artist"}, code=200),
   req("UPDATE track by other user (403)", "PUT", "/genres/{{genre_id}}/tracks/{{track_id}}", token="l1_token", body={"title": "Hacked"}, code=403),
   req("Catalog /tracks (filter genre_id)", "GET", "/tracks?genre_id={{genre_id}}", token="l1_token", code=200),
 ]},
 {"name": "4. Comments (level 3: /genres/{genre}/tracks/{track}/comments)", "item": [
   req("CREATE comment (201)", "POST", "/genres/{{genre_id}}/tracks/{{track_id}}/comments", token="l1_token", body={"body": "Great track, love the atmosphere!"}, code=201, extra=save("comment_id", "pm.response.json().id")),
   req("CREATE comment invalid (422)", "POST", "/genres/{{genre_id}}/tracks/{{track_id}}/comments", token="l1_token", body={"body": ""}, code=422),
   req("LIST comments (pagination)", "GET", "/genres/{{genre_id}}/tracks/{{track_id}}/comments", token="l2_token", code=200),
   req("LIST comments filtered (search)", "GET", "/genres/{{genre_id}}/tracks/{{track_id}}/comments?search=atmosphere", token="l2_token", code=200),
   req("READ comment", "GET", "/genres/{{genre_id}}/tracks/{{track_id}}/comments/{{comment_id}}", token="l2_token", code=200),
   req("READ comment wrong track (scoping 404)", "GET", "/genres/{{genre_id}}/tracks/1/comments/{{comment_id}}", token="l2_token", code=404),
   req("UPDATE comment (author)", "PUT", "/genres/{{genre_id}}/tracks/{{track_id}}/comments/{{comment_id}}", token="l1_token", body={"body": "Edited: still a great track!"}, code=200),
   req("UPDATE comment by other user (403)", "PUT", "/genres/{{genre_id}}/tracks/{{track_id}}/comments/{{comment_id}}", token="l2_token", body={"body": "Hijack"}, code=403),
   req("DELETE comment (204)", "DELETE", "/genres/{{genre_id}}/tracks/{{track_id}}/comments/{{comment_id}}", token="l1_token", code=204),
   req("READ deleted comment (404)", "GET", "/genres/{{genre_id}}/tracks/{{track_id}}/comments/{{comment_id}}", token="l1_token", code=404),
 ]},
 {"name": "5. Playlists", "item": [
   req("CREATE playlist (201)", "POST", "/playlists", token="l1_token", body={"title": "Postman Mix", "description": "Created by test"}, code=201, extra=save("playlist_id", "pm.response.json().id")),
   req("CREATE playlist invalid (422)", "POST", "/playlists", token="l1_token", body={}, code=422),
   req("Add track to playlist (201)", "POST", "/playlists/{{playlist_id}}/tracks", token="l1_token", body={"track_id": "{{track_id}}"}, code=201),
   req("Add same track again (409)", "POST", "/playlists/{{playlist_id}}/tracks", token="l1_token", body={"track_id": "{{track_id}}"}, code=409),
   req("UPDATE / publish playlist", "PUT", "/playlists/{{playlist_id}}", token="l1_token", body={"description": "Published!", "is_published": True}, code=200),
   req("LIST playlists (pagination)", "GET", "/playlists", token="l2_token", code=200),
   req("LIST playlists filtered (search)", "GET", "/playlists?search=Postman", token="l2_token", code=200),
   req("READ playlist", "GET", "/playlists/{{playlist_id}}", token="l2_token", code=200),
   req("READ playlist not found (404)", "GET", "/playlists/999999", token="l2_token", code=404),
   req("Rate playlist (201)", "POST", "/playlists/{{playlist_id}}/ratings", token="l2_token", body={"score": 5}, code=201),
   req("Rate own playlist (403)", "POST", "/playlists/{{playlist_id}}/ratings", token="l1_token", body={"score": 5}, code=403),
   req("Rate invalid score (422)", "POST", "/playlists/{{playlist_id}}/ratings", token="l2_token", body={"score": 9}, code=422),
 ]},
 {"name": "6. User profile (composite resource)", "item": [
   req("Get user profile (user + playlists + tracks + stats)", "GET", "/users/{{new_artist_id}}", token="l1_token", code=200, extra="pm.test('composite', () => pm.expect(pm.response.json()).to.have.keys('id','name','role','joined_at','stats','published_playlists','tracks','_links'));"),
   req("Get user not found (404)", "GET", "/users/999999", token="l1_token", code=404),
 ]},
 {"name": "7. Delete / cleanup", "item": [
   req("DELETE playlist (204)", "DELETE", "/playlists/{{playlist_id}}", token="l1_token", code=204),
   req("DELETE genre with tracks (409)", "DELETE", "/genres/{{genre_id}}", token="admin_token", code=409),
   req("DELETE track (200 + body)", "DELETE", "/genres/{{genre_id}}/tracks/{{track_id}}", token="admin_token", code=200),
   req("DELETE genre (204)", "DELETE", "/genres/{{genre_id}}", token="admin_token", code=204),
   req("DELETE user (204)", "DELETE", "/users/{{new_artist_id}}", token="admin_token", code=204),
   req("DELETE user again (404)", "DELETE", "/users/{{new_artist_id}}", token="admin_token", code=404),
   req("Logout", "POST", "/logout", token="l1_token", code=200),
 ]},
]
col = {"info": {"name": "MusicStream API", "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"},
       "variable": [{"key": "base_url", "value": "http://localhost:8000/api"}], "item": items}
json.dump(col, open("postman/MusicStream.postman_collection.json", "w"), indent=2)
print("ok")
