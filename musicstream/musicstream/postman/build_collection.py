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
 ]},
 {"name": "2. Admin", "item": [
   req("Approve user", "PATCH", "/users/{{new_artist_id}}/approve", token="admin_token", code=200, extra="pm.test('is_approved', () => pm.expect(pm.response.json().is_approved).to.eql(true));"),
   {"name": "Login new artist (now approved)", "request": {"method": "POST", "header": H + [{"key": "Content-Type", "value": "application/json"}], "auth": {"type": "noauth"},
     "url": "{{base_url}}/login", "body": {"mode": "raw", "raw": json.dumps({"email": "{{new_artist_email}}", "password": "secret123"})}},
    "event": [tests(200, save("new_artist_token", "pm.response.json().token"))]},
 ]},
 {"name": "3. Tracks", "item": [
   req("Upload track (201)", "POST", "/tracks", token="new_artist_token", code=201,
       form=[{"key": "title", "value": "Demo Track", "type": "text"}, {"key": "genre", "value": "Ambient", "type": "text"},
             {"key": "description", "value": "Uploaded from Postman", "type": "text"}, {"key": "audio", "type": "file", "src": "samples/demo.wav"}],
       extra=save("new_track_id", "pm.response.json().id")),
   req("Upload as listener (403)", "POST", "/tracks", token="l1_token", code=403),
   req("Upload invalid payload (422)", "POST", "/tracks", token="a1_token", code=422, form=[{"key": "title", "value": "", "type": "text"}]),
   req("Approve track", "PATCH", "/tracks/{{new_track_id}}/approve", token="admin_token", code=200),
   req("List tracks", "GET", "/tracks", token="l1_token", code=200, extra="pm.test('has data', () => pm.expect(pm.response.json().data.length).to.be.above(0));"),
 ]},
 {"name": "4. Playlists", "item": [
   req("Create playlist (201)", "POST", "/playlists", token="l1_token", body={"title": "Postman Mix", "description": "Created by test"}, code=201, extra=save("playlist_id", "pm.response.json().id")),
   req("Create playlist invalid (422)", "POST", "/playlists", token="l1_token", body={}, code=422),
   req("Add track (201)", "POST", "/playlists/{{playlist_id}}/tracks", token="l1_token", body={"track_id": "{{new_track_id}}"}, code=201),
   req("Add same track again (409)", "POST", "/playlists/{{playlist_id}}/tracks", token="l1_token", body={"track_id": "{{new_track_id}}"}, code=409),
   req("Update / publish", "PUT", "/playlists/{{playlist_id}}", token="l1_token", body={"description": "Published!", "is_published": True}, code=200),
   req("List playlists", "GET", "/playlists", token="l2_token", code=200),
   req("Get playlist", "GET", "/playlists/{{playlist_id}}", token="l2_token", code=200),
   req("Get playlist not found (404)", "GET", "/playlists/999999", token="l2_token", code=404),
   req("Rate playlist (201)", "POST", "/playlists/{{playlist_id}}/ratings", token="l2_token", body={"score": 5}, code=201),
   req("Rate own playlist (403)", "POST", "/playlists/{{playlist_id}}/ratings", token="l1_token", body={"score": 5}, code=403),
   req("Rate invalid score (422)", "POST", "/playlists/{{playlist_id}}/ratings", token="l2_token", body={"score": 9}, code=422),
 ]},
 {"name": "5. Users", "item": [
   req("Get user profile", "GET", "/users/{{new_artist_id}}", token="l1_token", code=200),
   req("Get user not found (404)", "GET", "/users/999999", token="l1_token", code=404),
   req("No token (401)", "GET", "/playlists", code=401),
 ]},
 {"name": "6. Cleanup / delete", "item": [
   req("Delete track (200 + body)", "DELETE", "/tracks/{{new_track_id}}", token="admin_token", code=200),
   req("Delete user (204)", "DELETE", "/users/{{new_artist_id}}", token="admin_token", code=204),
   req("Delete user again (404)", "DELETE", "/users/{{new_artist_id}}", token="admin_token", code=404),
   req("Logout", "POST", "/logout", token="l1_token", code=200),
 ]},
]
col = {"info": {"name": "MusicStream API", "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"},
       "variable": [{"key": "base_url", "value": "http://localhost:8000/api"}], "item": items}
json.dump(col, open("postman/MusicStream.postman_collection.json", "w"), indent=2)
print("ok")
