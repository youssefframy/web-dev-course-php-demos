# Checkpoint 01: REST concepts and small demos

## Goal

Understand what an API and a REST API are, how HTTP verbs and status codes describe what a request does, how tokens prove who you are, and why browsers block some requests until the server allows them (CORS). You try each idea in a tiny PHP file of your own, then answer a few questions and look at the endpoints TodoPal will have.

## Concepts

- An **API** (Application Programming Interface) is a way for one program to use another. A user interface is made for people. An API is made for programs.
- Modern web apps are split in two. A **server** keeps the data and rules (for us: PHP and MariaDB). A **client** shows pages and talks to the server (for us: HTML, CSS and JavaScript). The server exposes an API. Because they only talk through that API, you can replace the client, or add a second one such as a phone app, without touching the server.
- **REST** is a style for these APIs, and it is how the web already works. Every request is **stateless**: the server remembers nothing between requests, so each request has to carry everything the server needs, including who you are.
- A REST request has three parts you choose:
  1. A **verb**, which says what to do.
  2. An **endpoint**, a URL that names the thing, such as `/todo` or `/todo/3`.
  3. Some **data**, in the URL, headers or body.
  
  The server answers with a **status code** and, usually, **JSON**.
- The verbs we use:

  | Verb | Meaning | Safe | Idempotent |
  |---|---|---|---|
  | GET | read | yes | yes |
  | POST | create | no | no |
  | PATCH | change part of something | no | no, in general |
  | PUT | replace something | no | yes |
  | DELETE | remove | no | yes |
  | OPTIONS | ask what is allowed | yes | yes |

  *Safe* means it does not change anything on the server. *Idempotent* means that doing it twice leaves the server in the same state as doing it once. Posting twice creates two todos, so POST is not idempotent. Deleting twice still leaves no todo. (The second delete should get a 404, because there is nothing left to find, but the state is the same.)
- Status codes are grouped by their first digit: 2xx worked, 3xx redirect, 4xx the client got it wrong, 5xx the server got it wrong. The ones you will use: 200 OK, 201 Created, 204 No Content, 400 Bad Request, 401 Unauthorized, 403 Forbidden, 404 Not Found, 405 Method Not Allowed, 409 Conflict, 500 Internal Server Error, 501 Not Implemented.
- **Tokens.** Sending your password with every request would be risky. Instead the client logs in once and receives a random **token**. It sends the token (and its user id) with each later request. The server looks the token up. Tokens expire, so a stolen one stops working. Ours last one hour.
- **Same-origin policy and CORS.** An origin is the protocol, host and port together. A page on `http://localhost:8001` may freely call `http://localhost:8001/anything`, but a call to `http://localhost:8000` is a different origin, and the browser blocks it unless the server says it is allowed. The server says so with `Access-Control-Allow-*` headers. This is called Cross-Origin Resource Sharing (CORS).
- For some requests (any method other than GET, POST or HEAD, or any custom header) the browser first sends a **pre-flight** request: an `OPTIONS` request that asks "may I send this?". Only if the answer allows it does it send the real request. Our API will be on port 8000 and our client on 8001, so we will meet this.

## The TodoPal API

TodoPal lets people register, log in, and keep a list of todos with notes that they can tick off or delete. We will build this API, and then a client for it. Our API will be at `http://localhost:8000/todopal/api/`.

| Verb | Endpoint | Does |
|---|---|---|
| GET | `/todo` | Get all of the user's todos |
| GET | `/todo/:id` | Get one todo |
| GET | `/token` | Check that a token is still valid |
| POST | `/login` | Log in. Returns a token |
| POST | `/logout` | Log out. Deletes the user's tokens |
| POST | `/user` | Register a new account |
| POST | `/todo` | Add a todo |
| PATCH | `/user` | Change an account |
| PATCH | `/todo` | Change a todo (including ticking it complete) |
| DELETE | `/user/:id` | Delete an account |
| DELETE | `/todo/:id` | Delete a todo |
| OPTIONS | any | Pre-flight requests for CORS |

## Before you start

You need the dev container from the earlier units. All the demos are single PHP files in a new folder, served by PHP's built-in web server. You test them with `curl`, a command line program that sends one HTTP request and prints the answer. (`curl -i` also prints the status line and headers. `-X PATCH` chooses the verb. `-H "Name: value"` adds a header.) In checkpoint 02 you will do the same with Postman.

Create a folder `demos` inside the unit's folder (`modules/m5-php/u9-creating-rest-apis/demos`), and start the server there:

```sh
cd modules/m5-php/u9-creating-rest-apis/demos
php -S localhost:8000
```

Leave it running, and use a second terminal for `curl`. Errors from your PHP appear in the first one.

## Steps

### Part 1: five small demos

1. Follow along: a response in JSON. A REST API answers in a common format, and JSON is the usual one. Create `json.php`:

   ```php
   <?php
   header('Content-Type: application/json; charset=UTF-8');

   $todo = [
       'id' => 3,
       'title' => 'Buy milk',
       'notes' => 'Try the organic stuff'
   ];

   echo json_encode($todo, JSON_PRETTY_PRINT);
   ```

   Open <http://localhost:8000/json.php> in a browser, then run:

   ```sh
   curl -i http://localhost:8000/json.php
   ```

   *Check: the body is the todo as JSON. The headers include `Content-Type: application/json; charset=UTF-8`, which tells the client what the body is.*

2. Follow along: verbs. The same URL can do different things depending on the HTTP verb. `$_SERVER['REQUEST_METHOD']` tells PHP which one was used. Create `verbs.php`:

   ```php
   <?php
   header('Content-Type: application/json; charset=UTF-8');

   $method = $_SERVER['REQUEST_METHOD'];

   switch ($method) {
       case 'GET':
           $code = 200;
           $message = 'Here is the todo.';
           break;
       case 'POST':
           $code = 201;
           $message = 'Todo created.';
           break;
       case 'PATCH':
           $code = 200;
           $message = 'Todo changed.';
           break;
       case 'DELETE':
           $code = 200;
           $message = 'Todo deleted.';
           break;
       default:
           $code = 405;
           $message = 'Method not allowed.';
   }

   http_response_code($code);
   echo json_encode(['method' => $method, 'message' => $message], JSON_PRETTY_PRINT);
   ```

   Send each verb:

   ```sh
   curl -i http://localhost:8000/verbs.php
   curl -i -X POST http://localhost:8000/verbs.php
   curl -i -X PATCH http://localhost:8000/verbs.php
   curl -i -X DELETE http://localhost:8000/verbs.php
   curl -i -X PUT http://localhost:8000/verbs.php
   ```

   *Check: GET, PATCH and DELETE answer `200 OK`, POST answers `201 Created`, and PUT answers `405 Method Not Allowed`.*

3. Follow along: status codes. The code is how a client knows what happened without reading the body. Create `status.php`, which answers with whatever code you ask for in the query string:

   ```php
   <?php
   header('Content-Type: application/json; charset=UTF-8');

   $names = [
       200 => 'OK',
       201 => 'Created',
       400 => 'Bad Request',
       401 => 'Unauthorized',
       403 => 'Forbidden',
       404 => 'Not Found',
       405 => 'Method Not Allowed',
       500 => 'Internal Server Error'
   ];

   $code = (int) ($_GET['code'] ?? 200);

   if (!isset($names[$code])) {
       http_response_code(400);
       echo json_encode(['error' => 'Try one of: ' . implode(', ', array_keys($names))], JSON_PRETTY_PRINT);
       exit;
   }

   http_response_code($code);
   echo json_encode(['status' => $code, 'name' => $names[$code]], JSON_PRETTY_PRINT);
   ```

   ```sh
   curl -i "http://localhost:8000/status.php?code=404"
   curl -i "http://localhost:8000/status.php?code=201"
   curl -i "http://localhost:8000/status.php?code=999"
   ```

   *Check: the first line of each answer shows the code you asked for (`404 Not Found`, `201 Created`), and `999` gives `400 Bad Request` with a list of the codes to try.*

4. Your turn: in `status.php`, move `http_response_code($code);` below the line that echoes the JSON, and ask for `?code=404` again. *Check: in the dev container the answer is `200 OK`, although the body says 404. PHP sends the headers the first time anything is printed, so the status must be set first. (On some computers `php.ini` buffers the output and hides the mistake. It is still a mistake.)* Put the line back.

5. Follow along: a token in the headers. A client proves who it is by sending a user id and a token in headers. PHP gives you a request header `X-Api-Key` as `$_SERVER['HTTP_X_API_KEY']`: upper case, dashes turned into underscores, and `HTTP_` in front. Create `token.php`, which accepts one pretend user and token:

   ```php
   <?php
   header('Content-Type: application/json; charset=UTF-8');

   // PHP stores the request header X-Api-User as $_SERVER['HTTP_X_API_USER'], and X-Api-Key as HTTP_X_API_KEY.
   $user = $_SERVER['HTTP_X_API_USER'] ?? null;
   $key = $_SERVER['HTTP_X_API_KEY'] ?? null;

   // A pretend login: this user and this token are the only ones the demo accepts.
   if ($user === '1' && $key === 'secret-token') {
       http_response_code(200);
       echo json_encode(['data' => 'Welcome back, user 1.'], JSON_PRETTY_PRINT);
   } else {
       http_response_code(403);
       echo json_encode(['error' => 'Missing, invalid or expired token.'], JSON_PRETTY_PRINT);
   }
   ```

   ```sh
   curl -i http://localhost:8000/token.php
   curl -i -H "X-Api-User: 1" -H "X-Api-Key: wrong" http://localhost:8000/token.php
   curl -i -H "X-Api-User: 1" -H "X-Api-Key: secret-token" http://localhost:8000/token.php
   ```

   *Check: the first two answer `403 Forbidden`, and the third answers `200 OK` with the welcome message.* In TodoPal the token will be random, kept in the database, and will expire.

6. Follow along: CORS, in the browser. You need two servers: the API on port 8000, which you already have running, and a web page on port 8001. They are different origins.

   Make a folder `cors` inside `demos`, and create `cors/api.php`. The `cors()` function is written but its call is a comment, so the API starts out without CORS support:

   ```php
   <?php
   function cors()
   {
       // Allow from any origin (fine for testing, too open for a real API)
       if (isset($_SERVER['HTTP_ORIGIN'])) {
           header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
           header('Access-Control-Max-Age: 86400'); // cache for 1 day
       }

       // A pre-flight request: the browser asks what is allowed before it sends the real request
       if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
           if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
               header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE');
           }
           if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
               header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
           }
           exit(0);
       }
   }

   // cors();

   header('Content-Type: application/json; charset=UTF-8');
   echo json_encode([
       'message' => 'Hello from the API on port 8000.',
       'method' => $_SERVER['REQUEST_METHOD']
   ]);
   ```

   Then create `cors/page.html`, a page that calls the API:

   ```html
   <!doctype html>
   <html lang="en">

   <head>
       <meta charset="utf-8">
       <title>CORS demo</title>
   </head>

   <body>
       <h1>CORS demo</h1>
       <p id="result">Loading...</p>
       <button id="patch">Send a PATCH with a header</button>

       <script>
           const API = 'http://localhost:8000/cors/api.php';
           const result = document.getElementById('result');

           function show(text) {
               result.textContent = text;
           }

           // A plain GET
           fetch(API)
               .then(res => res.json())
               .then(data => show(data.message + ' (' + data.method + ')'))
               .catch(err => show('Blocked by the browser: ' + err.message + '. See the Console.'));

           // A PATCH with a custom header: the browser sends a pre-flight OPTIONS request first
           document.getElementById('patch').addEventListener('click', () => {
               fetch(API, { method: 'PATCH', headers: { 'X-Api-Key': 'abc' } })
                   .then(res => res.json())
                   .then(data => show(data.message + ' (' + data.method + ')'))
                   .catch(err => show('Blocked by the browser: ' + err.message + '. See the Console.'));
           });
       </script>
   </body>

   </html>
   ```

   In a second terminal, serve the page on port 8001:

   ```sh
   cd modules/m5-php/u9-creating-rest-apis/demos/cors
   php -S localhost:8001
   ```

   Open <http://localhost:8001/page.html> with the browser's developer tools (F12) open on the Console tab.

   *Check: the page says `Blocked by the browser: Failed to fetch`, and the Console says the request was blocked by CORS policy: `No 'Access-Control-Allow-Origin' header is present`. The API did answer. In the terminal running port 8000 you can see the request. The browser refused to give the page the answer.*

   Now remove the `// ` in front of `cors();` in `api.php` and reload the page (wait a couple of seconds after saving, as PHP may keep the old file for a moment). *Check: the page says `Hello from the API on port 8000. (GET)`.*

   Press the **Send a PATCH with a header** button. *Check: it says `(PATCH)`. In the Network tab there are two requests to `api.php`: first an `OPTIONS` (the pre-flight, which `cors()` answers and stops with `exit`), then the `PATCH`. Click the `OPTIONS` one and read its response headers.* Stop the servers with Ctrl+C when you are done.

### Part 2: questions

7. Create a file called `answers.md` in this checkpoint's folder. Answer each question below in a sentence or two.

8. A client wants to do each of these. Give the verb, the endpoint, and the status code of a successful answer.
   - Show a user's todos.
   - Add a todo.
   - Tick a todo as complete.
   - Delete todo number 7.
   - Log in.

9. Which of GET, POST, PATCH and DELETE are safe? Which are idempotent? Explain why `DELETE /todo/7` is idempotent, even though the second call gets a different status code.

10. Choose the best status code for each situation.
    - Someone logs in with the wrong password.
    - A valid token is sent, but it belongs to a different user than the todo.
    - A client posts a todo with no title.
    - A client asks for `/todopal/api/banana`.
    - Someone registers with an email address that already has an account.
    - The database server is switched off.
    - A client sends `PUT /todo`, which the API does not offer.

11. The client is served from `http://localhost:8001`. Say whether each of these is the same origin, and why.
    - `http://localhost:8001/about`
    - `http://localhost:8000/todopal/api/todo`
    - `https://localhost:8001/`
    - `http://127.0.0.1:8001/`

12. In demo 6 the `PATCH` button caused an `OPTIONS` request first, and the plain `GET` did not. Explain why, and what the server had to answer.

13. Why do we send a token with each request, instead of the email and password? Where could the client keep the token, and what happens when it expires?

*Check: compare your answers with the reference in [`solutions/`](../../../../../solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/01-rest-concepts/answers.md). Different wording is fine. A different status code needs a reason. The reference also has the five demo files, in [`demos/`](../../../../../solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/01-rest-concepts/demos).*

## Done when

- [ ] The five demos work, and you saw the CORS error appear and then disappear.
- [ ] You can explain what makes a request RESTful: verb, endpoint, data, status code.
- [ ] You can say what safe and idempotent mean, and give an example of each.
- [ ] You can say what an origin is, and when a pre-flight request happens.
- [ ] `answers.md` is complete.
- [ ] The demo files stay in `demos/`. They are not part of the TodoPal project.

## Previous / Next

Previous: [Unit 8 Working with Databases](../../../u8-working-with-databases/README.md). Next: [02 Project setup](../02-project-setup/README.md).
