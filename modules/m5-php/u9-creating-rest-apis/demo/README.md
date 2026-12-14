# Demo: my first API

A very small API and a web page that uses it. Run it first, before the checkpoints, to see the whole idea working: a page in the browser asks a PHP file for data, the PHP file reads the database, and the answer comes back as JSON.

## Run it

Run these in the repository root. The first one creates and fills a tiny database called `apidemo`:

```sh
./sql reset apidemo
cd modules/m5-php/u9-creating-rest-apis/demo
php -S localhost:8000
```

*Check: the first command prints `apidemo now matches the reference state after m5u9.` In phpMyAdmin at <http://localhost:8080> there is an `apidemo` database with a `Note` table and three notes.*

Open <http://localhost:8000>. You see the three notes. Add one, and delete one. Reload the page: the changes are still there, because they are in the database.

## Test the endpoint without the page

The page is only one client. The API is [`api.php`](api.php), and you can talk to it directly. In a second terminal:

```sh
curl http://localhost:8000/api.php
curl -i -X POST -F text="Water the plants" http://localhost:8000/api.php
curl -i -X POST http://localhost:8000/api.php
curl -X DELETE "http://localhost:8000/api.php?id=1"
```

*Check: the first prints the notes as JSON, inside `{"data": [...]}`. The second answers `201 Created` with the new note. The third sends no text and answers `400 Bad Request` with `{"error": ...}`. The fourth prints `{"data":true}`, and the note is gone from the page after a reload.*

## The files

It has the same shape as TodoPal, only smaller:

| File | Job |
|---|---|
| `index.html` | The page: a form and an empty list |
| `app.js` | The JavaScript: calls the API with `fetch()` and draws the list |
| `api.php` | The API: reads the request, calls the model, answers with JSON |
| `model/Note.php` | The model: an object that carries a note, and static methods `save()`, `load()` and `delete()` |
| `model/DBConnect.php` | The database connection (the Singleton from Unit 8) |

## How it works

1. `app.js` calls `fetch('api.php')`. That is a `GET`, so `api.php` calls `Note::load()` and answers with the notes.
2. The form sends a `POST` with the new text. `api.php` builds a `Note`, calls `Note::save()` and answers `201`.
3. Each Delete button sends a `DELETE` with the note's id, and `api.php` calls `Note::delete()`.
4. `api.php` looks at `$_SERVER['REQUEST_METHOD']` to decide what to do. The verb says what, and the status code says how it went. Every answer has the same shape: `{"data": ...}` or `{"error": "..."}`. That is the REST idea, and it is what the checkpoints build on.

The page and the API come from the same server, so the browser lets them talk. In checkpoint 07 they will be on different servers, and you will meet CORS.

## Try it yourself

- Add a note with the text `<b>hello</b>` and see how the page shows it. Why is it not bold? (Look at `textContent` in `app.js`.)
- Send `curl -i -X PUT http://localhost:8000/api.php`. *Check: `405 Method Not Allowed`. Find the line in `api.php` that does it.*
- Change `api.php` so that a note longer than 200 characters answers `400`. Test it with `curl`.
