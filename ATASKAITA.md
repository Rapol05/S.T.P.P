# KAUNO TECHNOLOGIJŲ UNIVERSITETAS
## INFORMATIKOS FAKULTETAS

**Rapolas Turauskas**

Studijų modulio **T120B165 Saityno taikomųjų programų projektavimas**

# Projekto „MusicStream“ ataskaita

Kaunas, 2026

**Kodo saugykla:** https://github.com/Rapol05/S.T.P.P  
**Prieiga internete:** _[įrašyti nuorodas į patalpintą API ir sąsają po patalpinimo debesyje]_

---

## TURINYS

1. [Sprendžiamo uždavinio aprašymas](#1-sprendžiamo-uždavinio-aprašymas)
2. [Sistemos architektūra](#2-sistemos-architektūra)
3. [Naudotojo sąsajos projektas](#3-naudotojo-sąsajos-projektas)
4. [API specifikacija](#4-api-specifikacija)
5. [Testavimas](#5-testavimas)
6. [Išvados](#6-išvados)

---

## 1. SPRENDŽIAMO UŽDAVINIO APRAŠYMAS

### 1.1. Sistemos paskirtis

Projekto tikslas – palengvinti muzikos klausytojams naujos muzikos atradimą, o atlikėjams ir turinio kūrėjams suteikti patogią priemonę savo kūrybai skelbti.

Kuriama platforma susideda iš dviejų dalių: internetinės aplikacijos (naudotojo sąsajos), kuria naudojasi klausytojai, atlikėjai ir administratorius, ir aplikacijų programavimo sąsajos (angl. *API*), veikiančios REST principais ir grąžinančios duomenis JSON formatu.

Klausytojas užsiregistruoja, naršo muzikos žanrus ir juose esančius takelius, komentuoja takelius, sudarinėja ir skelbia grojaraščius, vertina kitų naudotojų grojaraščius. Atlikėjas įkelia savo takelius (garso failą, pavadinimą, aprašymą). Prieš tapdami viešais, atlikėjų paskyros ir takeliai turi būti patvirtinti administratoriaus, kuris taip pat tvarko žanrus ir šalina netinkamą turinį.

Duomenys sutvarkyti hierarchiškai: **žanras → takelis → komentaras** (kiekvienas ryšys „vienas su daug“), todėl adresai atspindi priklausomybę, pvz. `/genres/{genre}/tracks/{track}/comments`.

### 1.2. Funkciniai reikalavimai

**Neregistruotas sistemos naudotojas gali:**
1. Peržiūrėti pradinį (reprezentacinį) platformos puslapį;
2. Užsiregistruoti kaip klausytojas arba atlikėjas;
3. Prisijungti prie sistemos.

**Prisijungęs naudotojas (visos rolės) gali:**
1. Atsijungti (atsijungus žetonai anuliuojami);
2. Nuolat naudotis sistema neprisijungdamas iš naujo – prieigos žetonas atnaujinamas pagal atnaujinimo žetoną;
3. Peržiūrėti žanrų sąrašą (puslapiavimas, paieška pagal pavadinimą);
4. Peržiūrėti pasirinkto žanro takelius (filtravimas pagal pavadinimą ir atlikėją);
5. Peržiūrėti takelio komentarus (paieška, filtravimas pagal autorių);
6. Parašyti komentarą, redaguoti ir šalinti **tik savo** komentarus;
7. Sukurti grojaraštį, jį redaguoti, paskelbti ir ištrinti, pridėti į jį patvirtintus takelius;
8. Peržiūrėti kitų naudotojų paskelbtus grojaraščius ir juos įvertinti (1–5);
9. Peržiūrėti naudotojo profilį (naudotojo duomenys, jo grojaraščiai, takeliai, statistika).

**Atlikėjas papildomai gali:**
1. Įkelti takelį su garso failu (takelis laukia administratoriaus patvirtinimo);
2. Redaguoti ir šalinti savo takelius.

**Administratorius papildomai gali:**
1. Kurti, redaguoti ir šalinti žanrus (šalinami tik žanrai be takelių);
2. Patvirtinti atlikėjų registracijas;
3. Patvirtinti takelius prieš paskelbiant viešai;
4. Šalinti naudotojus, takelius, bet kokius komentarus ir grojaraščius.

> Sąsajoje (3 skyrius) realizuoti registracija, prisijungimas, žetonų atnaujinimas ir pilni CRUD veiksmai su žanrais, takeliais ir komentarais. Grojaraščių, įvertinimų ir profilio metodai pasiekiami per API (Postman).

---

## 2. SISTEMOS ARCHITEKTŪRA

### 2.1. Sistemos sudedamosios dalys

| Dalis | Technologija |
|---|---|
| Kliento pusė (angl. *Front-End*) | HTML, CSS ir JavaScript (vieno failo programa be karkaso), šriftas Poppins, SVG ikonos |
| Serverio pusė (angl. *Back-End*) | PHP 8.3, Laravel 12, REST API |
| Autentifikacija | JWT prieigos žetonas (HS256, 15 min.) ir atnaujinimo žetonas (7 d.), biblioteka `firebase/php-jwt` |
| Duomenų bazė | MySQL 8.4, Eloquent ORM |
| Paleidimo aplinka | Docker Compose (nginx, PHP, MySQL, Adminer) |
| Dokumentacija ir testai | OpenAPI 3.0, Postman rinkinys su automatiniais testais |

### 2.2. Diegimo diagrama

![2.1 pav. UML diegimo diagrama](docs/deployment-diagram.svg)

Diagrama parengta pagal UML standartą (mazgai su stereotipais «device», «execution environment», «container», artefaktai «artifact»).

- **Naudotojo įrenginys.** Naršyklėje veikia vieno puslapio programa (`index.html`), o gauti JWT žetonai saugomi naršyklės `localStorage`.
- **Debesų serveris.** Numatoma sistemą talpinti Azure virtualioje mašinoje, kurioje veikia Docker Engine ir trys konteineriai: `web` (nginx, pateikia statinius sąsajos failus), `app` (Laravel REST API ir įkeltų garso failų katalogas) ir `db` (MySQL su duomenų baze `musicstream`, duomenys laikomi Docker tome).
- **Ryšiai.** Naršyklė su `web` konteineriu bendrauja HTTP(S) protokolu (statiniai failai), o su `app` – HTTP(S) REST užklausomis, siunčiant JSON ir antraštę `Authorization: Bearer <JWT>`. `app` su `db` bendrauja TCP 3306 prievadu per ORM (PDO).

Kūrimo metu ta pati konfigūracija paleidžiama vietiniame kompiuteryje viena komanda `docker compose up --build`. Duomenų bazė kiekvieno paleidimo metu sukuriama iš migracijų ir užpildoma prasmingais duomenimis (6 žanrai, 12 takelių, 10 komentarų, grojaraščiai, įvertinimai).

### 2.3. Duomenų modelis

| Lentelė | Svarbiausi laukai | Ryšiai |
|---|---|---|
| `users` | vardas, el. paštas, slaptažodis (hash), `role` (listener / artist / admin), `is_approved` | – |
| `genres` | pavadinimas (unikalus), aprašymas | 1 : N `tracks` |
| `tracks` | pavadinimas, aprašymas, garso failo kelias, `is_approved`, `user_id`, `genre_id` | N : 1 `genres`, 1 : N `comments` |
| `comments` | tekstas, `track_id`, `user_id` | N : 1 `tracks` |
| `playlists`, `playlist_track`, `ratings` | grojaraščio duomenys, tarpinė lentelė, įvertinimas 1–5 | N : M su `tracks`, unikalus įvertinimas vienam naudotojui |
| `refresh_tokens`, `revoked_tokens` | atnaujinimo žetonų santraukos (SHA-256), anuliuotų prieigos žetonų `jti` | – |

### 2.4. Autentifikacija ir autorizacija

- Prisijungus (`POST /login`) grąžinami du žetonai: **prieigos žetonas** (JWT, galioja 15 min.) ir **atnaujinimo žetonas** (atsitiktinė eilutė, galioja 7 d., duomenų bazėje saugoma tik jo SHA-256 santrauka).
- JWT turi teiginius (angl. *claims*): `sub` (naudotojo ID), `role`, `jti`, `iss`, `iat`, `nbf`, `exp`. Pasirašomas HS256 algoritmu; slaptas raktas `JWT_SECRET` saugomas `.env` faile ir nėra Git saugykloje. Tikrinant algoritmas fiksuotas (apsauga nuo `alg: none` atakų).
- Žetonas perduodamas antraštėje `Authorization: Bearer`. Slapukai nenaudojami, todėl nereikia apsaugos nuo CSRF, tačiau žetoną gali nuskaityti JavaScript (XSS rizika), todėl visas išvedamas tekstas sąsajoje filtruojamas.
- `POST /refresh` išduoda naują žetonų porą, o panaudotas atnaujinimo žetonas anuliuojamas (rotacija). Pakartotinai pateikus jau panaudotą atnaujinimo žetoną anuliuojami visi naudotojo žetonai.
- `POST /logout` įrašo prieigos žetono `jti` į juodąjį sąrašą ir anuliuoja visus naudotojo atnaujinimo žetonus.
- Autorizacija pagal rolę (`role:admin`, atlikėjo veiksmai) tikrinama pagal žetone esantį teiginį `role`, o pagal ID – patikrinant, ar naudotojas yra įrašo savininkas (komentarai, takeliai, grojaraščiai). Pavyzdžiui, kito naudotojo komentaro redaguoti ar ištrinti negalima (403).
- Papildomos apsaugos: parametrų susiejimas (SQL injekcijos prevencija), įvedamų duomenų validacija, registracijoje leidžiamos tik rolės `listener` ir `artist`, užklausų dažnio ribojimas (429), slaptažodžių maiša (bcrypt).

---

## 3. NAUDOTOJO SĄSAJOS PROJEKTAS

### 3.1. Dizaino sprendimai

- **Spalvų paletė:** tamsiai mėlyna antraštė (`#1E1B4B`), violetinė ir rožinė akcento spalvos (`#6D28D9`, `#EC4899`), šviesus fonas (`#F6F4FF`), tamsiausia poraštė (`#0F0D2E`).
- **Šriftas:** Poppins (Google Fonts) su atsarginiu sisteminiu šriftu.
- **Skirtingas antraštės, turinio ir poraštės stilius:** antraštėje nuorodos – permatomos „piliulės“, turinyje – pilni gradiento mygtukai, poraštėje – pabrauktos tekstinės nuorodos.
- **Išdėstymas:** CSS tinklelis (`grid`), kortelės išlyginamos pagal stulpelius; lūžio taškas 768 px, po kurio meniu virsta „hamburgeriu“, o kortelės išsidėsto vienu stulpeliu.
- **Paveikslėliai:** `max-width: 100%`, todėl keičiantis lango dydžiui jie mažėja neišeidami iš konteinerio.
- **Ikonos:** vektorinės SVG ikonos meniu, mygtukuose ir poraštėje.
- **Modaliniai langai:** registracijai, prisijungimui, kūrimo, redagavimo ir trynimo patvirtinimo formoms.
- **Grįžtamasis ryšys:** pranešimai (angl. *toast*) ir klaidos modaliniame lange; naršyklės `alert` langai nenaudojami.
- **Animacijos:** kortelių atsiradimas, kėlimasis užvedus pelę, modalinio lango ir pranešimų animacijos (CSS `transition` ir `@keyframes`).
- **Įvedimo elementai:** tekstas, el. paštas, slaptažodis, tekstinė sritis, pasirinkimo mygtukai (radio), sąrašas (select), failo įkėlimas, paieškos laukas.

### 3.2. Langų projektas (wireframe)

![3.1 pav. Žanrų puslapis](docs/wireframes/wireframe-1-genres.svg)

![3.2 pav. Registracijos modalinis langas](docs/wireframes/wireframe-2-register-modal.svg)

![3.3 pav. Žanro takelių puslapis](docs/wireframes/wireframe-3-tracks.svg)

![3.4 pav. Takelio komentarų puslapis](docs/wireframes/wireframe-4-comments.svg)

![3.5 pav. Mobili versija su hamburger meniu](docs/wireframes/wireframe-5-mobile.svg)

### 3.3. Realizuotos sąsajos langai

<!-- Įkelkite ekrano iškarpas į docs/screenshots/ su žemiau nurodytais pavadinimais. -->

![3.6 pav. Pradinis puslapis (neprisijungus)](docs/screenshots/01-home.png)

![3.7 pav. Registracijos langas](docs/screenshots/02-register.png)

![3.8 pav. Žanrų sąrašas (administratoriaus vaizdas)](docs/screenshots/03-genres.png)

![3.9 pav. Naujo žanro forma ir trynimo patvirtinimas](docs/screenshots/04-genre-modal.png)

![3.10 pav. Žanro takeliai](docs/screenshots/05-tracks.png)

![3.11 pav. Takelio įkėlimo forma](docs/screenshots/06-upload.png)

![3.12 pav. Takelio komentarai](docs/screenshots/07-comments.png)

![3.13 pav. Mobili versija su atidarytu meniu](docs/screenshots/08-mobile.png)

---

## 4. API SPECIFIKACIJA

Pilna specifikacija OpenAPI 3.0 formatu pateikta faile [`api-spec.yaml`](api-spec.yaml) (atidaroma https://editor.swagger.io). Kiekvienam metodui joje nurodyti galimi atsako kodai, užklausos ir atsakymų pavyzdžiai. Skaitoma versija su `curl` pavyzdžiais kiekvienam metodui – [`docs/API.md`](docs/API.md).

### 4.1. API metodai ir galimi atsako kodai

| Metodas | Kelias | Aprašymas | Žetonas | Atsako kodai |
|---|---|---|---|---|
| POST | `/api/register` | Register a listener or artist | ne | 201, 422, 429 |
| POST | `/api/login` | Log in: returns a short-lived JWT access token and a long-lived refresh token | ne | 200, 401, 403, 422, 429 |
| POST | `/api/logout` | Revoke the current access token and all refresh tokens of the user | taip | 200, 401 |
| POST | `/api/refresh` | Exchange a refresh token for a new access + refresh token (rotation) | ne | 200, 401, 422, 429 |
| GET | `/api/me` | Current user and the claims stored inside the access token | taip | 200, 401 |
| GET | `/api/genres` | LIST genres (paginated, filter by name) | taip | 200, 401 |
| POST | `/api/genres` | CREATE genre (admin) | taip | 201, 401, 403, 422 |
| GET | `/api/genres/{genre}` | READ genre | taip | 200, 401, 404 |
| PUT | `/api/genres/{genre}` | UPDATE genre (admin) | taip | 200, 401, 403, 404, 422 |
| DELETE | `/api/genres/{genre}` | DELETE genre (admin, must be empty) | taip | 204, 401, 403, 404, 409 |
| GET | `/api/genres/{genre}/tracks` | LIST tracks of a genre (paginated, filter title / artist_id) | taip | 200, 401, 404 |
| POST | `/api/genres/{genre}/tracks` | CREATE (upload) track in a genre (approved artist) | taip | 201, 401, 403, 404, 422 |
| GET | `/api/genres/{genre}/tracks/{track}` | READ track | taip | 200, 401, 404 |
| PUT | `/api/genres/{genre}/tracks/{track}` | UPDATE track (owner or admin) | taip | 200, 401, 403, 404, 422 |
| DELETE | `/api/genres/{genre}/tracks/{track}` | DELETE track (owner or admin) | taip | 200, 401, 403, 404 |
| GET | `/api/genres/{genre}/tracks/{track}/comments` | LIST comments of a track (paginated, filter search / user_id) | taip | 200, 401, 404 |
| POST | `/api/genres/{genre}/tracks/{track}/comments` | CREATE comment | taip | 201, 401, 404, 422 |
| GET | `/api/genres/{genre}/tracks/{track}/comments/{comment}` | READ comment | taip | 200, 401, 404 |
| PUT | `/api/genres/{genre}/tracks/{track}/comments/{comment}` | UPDATE comment (author) | taip | 200, 401, 403, 404, 422 |
| DELETE | `/api/genres/{genre}/tracks/{track}/comments/{comment}` | DELETE comment (author or admin) | taip | 204, 401, 403, 404 |
| GET | `/api/tracks` | Flat catalog of approved tracks (filter genre_id, title) | taip | 200, 401 |
| PATCH | `/api/tracks/{track}/approve` | Approve track (admin) | taip | 200, 401, 403, 404 |
| GET | `/api/playlists` | LIST published playlists (paginated, filter search / user_id) | taip | 200, 401 |
| POST | `/api/playlists` | CREATE playlist | taip | 201, 401, 422 |
| GET | `/api/playlists/{playlist}` | READ playlist with tracks and average rating | taip | 200, 401, 403, 404 |
| PUT | `/api/playlists/{playlist}` | UPDATE / publish own playlist | taip | 200, 401, 403, 404, 422 |
| DELETE | `/api/playlists/{playlist}` | DELETE playlist (owner or admin) | taip | 204, 401, 403, 404 |
| POST | `/api/playlists/{playlist}/tracks` | Add approved track to own playlist | taip | 201, 401, 403, 404, 409, 422 |
| POST | `/api/playlists/{playlist}/ratings` | Rate another user's published playlist (1-5) | taip | 200, 201, 401, 403, 404, 422 |
| GET | `/api/users/{user}` | Profile composed of user, playlists, tracks and statistics | taip | 200, 401, 404 |
| DELETE | `/api/users/{user}` | Delete user (admin) | taip | 204, 401, 403, 404, 422 |
| PATCH | `/api/users/{user}/approve` | Approve user registration (admin) | taip | 200, 401, 403, 404 |

### 4.2. Atsako kodų reikšmės

| Kodas | Reikšmė |
|---|---|
| 200 | Užklausa įvykdyta, grąžinamas turinys |
| 201 | Resursas sukurtas |
| 204 | Veiksmas įvykdytas, turinio negrąžinama (ištrynimas) |
| 401 | Nėra, netinkamas, pasibaigęs ar anuliuotas žetonas; neteisingi prisijungimo duomenys |
| 403 | Naudotojas autentifikuotas, bet neturi teisių (rolė arba ne savininkas) |
| 404 | Resursas nerastas (taip pat kai takelis ar komentaras nepriklauso nurodytam tėviniam resursui) |
| 409 | Konfliktas su esama būsena (takelis jau grojaraštyje, žanras dar turi takelių) |
| 422 | Neteisingi įvesties duomenys (validacija) |
| 429 | Per daug užklausų |

### 4.3. Naudojimo pavyzdžiai

**Prisijungimas** – `POST /api/login`

```http
POST /api/login
Content-Type: application/json

{"email": "listener1@musicstream.lt", "password": "password"}
```

Atsakymas `200 OK`:

```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "expires_in": 900,
  "refresh_token": "9f2c4b1e7a6d03c58e1b92f4d7a0c3e6...",
  "user": {"id": 6, "name": "Jonas Petraitis", "role": "listener", "is_approved": true}
}
```

**Komentaro sukūrimas** – `POST /api/genres/1/tracks/1/comments`

```http
POST /api/genres/1/tracks/1/comments
Authorization: Bearer <access_token>
Content-Type: application/json

{"body": "Great track!"}
```

Atsakymas `201 Created`:

```json
{
  "id": 11,
  "track_id": 1,
  "user_id": 6,
  "body": "Great track!",
  "_links": {
    "self": "http://localhost:8000/api/genres/1/tracks/1/comments/11",
    "collection": "http://localhost:8000/api/genres/1/tracks/1/comments",
    "track": "http://localhost:8000/api/genres/1/tracks/1",
    "author": "http://localhost:8000/api/users/6"
  }
}
```

**Žetono atnaujinimas** – `POST /api/refresh` su `{"refresh_token": "..."}` grąžina naują žetonų porą (`200`); pakartotinai panaudotas atnaujinimo žetonas grąžina `401`.

**Klaidos pavyzdys** – bandymas ištrinti kito naudotojo komentarą:

```json
HTTP/1.1 403 Forbidden
{"message": "You can only delete your own comments."}
```

---

## 5. TESTAVIMAS

Sukurtas Postman užklausų rinkinys (`postman/MusicStream.postman_collection.json`, 73 užklausos), kurio kiekviena užklausa turi automatinį testą, tikrinantį atsako kodą. Rinkinys apima visus metodus, taip pat klaidų atvejus: 401 (nėra žetono, sugadintas žetonas, po atsijungimo), 403 (netinkama rolė, svetimas įrašas), 404 (neegzistuojantis resursas ar netinkamas tėvinis resursas), 409, 422 ir sėkmingus 201 bei 204 atvejus. Rinkinys paleidžiamas Postman arba komandine eilute su *Newman*.

---

## 6. IŠVADOS

1. **Sukurta REST API su 32 metodais ir hierarchine struktūra žanras → takelis → komentaras.** Hierarchija atsispindi adresuose, o tėvinio resurso tikrinimas (404 netinkamam tėviniam resursui) neleidžia pasiekti duomenų pro neteisingą kelią. Dėl to API lengva suprasti, o klientai gali naršyti tik pagal nuorodas (`_links`), nekonstruodami adresų patys.

2. **Autentifikacija įgyvendinta JWT prieigos ir atnaujinimo žetonais.** Trumpai (15 min.) galiojantis prieigos žetonas riboja žalą, jei jis būtų pavogtas, o 7 dienų atnaujinimo žetonas leidžia naudotojui nuolat neprisijungti iš naujo. Atnaujinimo žetonų rotacija ir pakartotinio panaudojimo aptikimas leidžia pastebėti pavogtą žetoną, o atsijungimas realiai anuliuoja žetonus serveryje, o ne tik kliente.

3. **Rolė ir naudotojo ID saugomi pasirašytame žetone.** Tai leidžia autorizuoti užklausą nesikreipiant į duomenų bazę dėl rolės, o parašas neleidžia naudotojui pačiam pasikeisti rolės. Kadangi rolė žetone gali pasenti, serveris papildomai patikrina, ar naudotojas vis dar egzistuoja ir turi tą pačią rolę. Svarbiausia, kad vien rolių nepakanka: savininko patikra neleidžia redaguoti ar trinti svetimų komentarų, takelių ir grojaraščių.

4. **Naudotojo sąsaja be karkaso leido greitai ir paprastai patalpinti projektą.** Vieno failo programa nereikalauja kompiliavimo ir veikia bet kuriame statinių failų serveryje. Kita vertus, plečiant sąsają (pvz., grojaraščiai ir įvertinimai, kurie kol kas pasiekiami tik per API) būtų patogiau naudoti karkasą, pavyzdžiui, React, kuris buvo numatytas pirmoje ataskaitoje.

5. **Docker Compose užtikrina atkartojamą aplinką.** Visą sistemą (API, duomenų bazę, sąsają ir duomenų bazės naršyklę) galima paleisti viena komanda su užpildytais duomenimis, todėl gynimo metu nereikia nieko konfigūruoti rankiniu būdu, o rezultatas nepriklauso nuo kompiuterio.

6. **OpenAPI specifikacija ir Postman rinkinys sudaro dokumentaciją ir automatinius testus.** Specifikacija su pavyzdžiais leidžia kitam kūrėjui naudoti API neskaitant kodo, o automatiniai testai greitai parodo, ar pakeitimas nesugadino esamų metodų, ir apima ne tik sėkmingus, bet ir klaidų atvejus.

7. **Žinomi apribojimai ir tobulinimo kryptys.** Naudojamas simetrinis HS256 pasirašymas (kai žetonus tikrintų kitos paslaugos, tiktų RS256), anuliuotų žetonų lentelė nevalo savęs, nėra dviejų veiksnių autentifikacijos, garso failai tik saugomi (nėra srautinio grojimo), o projektas turi būti patalpintas debesyje su HTTPS. Šie darbai yra natūralus tolesnio vystymo planas.

8. **Dirbant paaiškėjo praktinių pamokų.** Pavyzdžiui, kūrimo serveris skaitė `.env`, o ne Docker kintamuosius, o API turi atsakyti JSON ir nukreipimų į prisijungimo puslapį nenaudoti. Tokios klaidos parodė, kad aplinkos nustatymus ir klaidų atsakymus verta testuoti nuo pat pradžių.

_[Papildyti po patalpinimo: kur ir kaip projektas patalpintas, prieigos nuorodos.]_
