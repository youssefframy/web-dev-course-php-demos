# Checkpoint 07: The client and CORS

## Goal

Start the web client for the API. Write the code that logs in and lists todos. See the browser block the API, and fix it by adding CORS support to the server.

## Concepts

- The client is a **single page**. `index.html` holds the navbar and an empty `<div id="mainContent">`. JavaScript loads small HTML **partials** from `includes/` (`login.html`, `register.html`, `home.html`) into that div with `fetch()`, so the page never reloads. `showView('home')` is "go to the home page".
- The client talks to the API with `fetch()`. Forms are sent as `FormData`, which becomes a `multipart/form-data` body, the same kind Postman's form-data sends. The token and user id go in the `X-Api-Key` and `X-Api-User` headers.
- The token is kept in `localStorage`, so it survives a reload of the page.
- **One gatekeeper.** `checkAndRedirect(view, callback)` is called before every view. If there is no token, or the API says it is invalid, it shows the login page, and after a good login it carries on to the view and the callback it was asked for. Authentication is therefore handled in one place.
- **Escaping.** A todo's title and notes are typed by users. If you put them into `innerHTML` as they are, `<script>` or an `onerror` attribute in a title would run in other people's browsers (cross-site scripting). `escapeHtml()` turns the text into harmless HTML first. When you show user text, you escape it.
- **CORS, from the server's side.** The client on `http://localhost:8001` calls the API on `http://localhost:8000`, which is a different origin, so the browser blocks the answer until the API sends `Access-Control-Allow-Origin`. For requests with a custom header such as `X-Api-Key`, the browser first sends a pre-flight `OPTIONS` request. The slides allow every origin. We list the origins we trust instead, and send the header only when the request's `Origin` is in the list. Reflecting every origin means any website could use your API from a visitor's browser.
- A server cannot stop a request from arriving. CORS only decides whether the browser lets the page read the answer. Postman, and `curl`, ignore it, so it is no replacement for tokens.

## Before you start

You need the finished API from checkpoint 06. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/06-todo-endpoints/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
```

Keep the API server running on port 8000. You need an account: register one in Postman (`Create User`), or use the one from earlier. The client's registration page is built in checkpoint 08.

## Steps

1. Follow along: serve the client. In a second terminal:

   ```sh
   cd modules/m5-php/u9-creating-rest-apis/todopal/client
   php -S localhost:8001
   ```

   Open <http://localhost:8001>. *Check: the navbar, and nothing below it. The client has to be served over HTTP. If you open `index.html` as a file, the browser will not let it load the partials.* We use port 8001 because 8000 is taken by the API. Open the browser's developer tools (F12) and keep the Console tab visible.

2. Follow along: replace the contents of `client/js/todopal.js` with the start-up code. `init()` runs when the page has loaded. The colour mode code reads the saved light or dark choice, and otherwise follows the computer's setting.

   ```js
   document.addEventListener('DOMContentLoaded', init);

   const BASE_URI = 'http://localhost:8000/todopal/api/';
   let todos = [];

   function init() {
       setInitialColourMode();
       checkAndRedirect('home', loadTodos);
   }

   function setInitialColourMode() {
       const colorMode = localStorage.getItem('todopal_color');
       if (colorMode) {
           toggleColourMode(colorMode);
       } else {
           // matchMedia() always returns an object, so the answer is in its .matches property.
           toggleColourMode(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
       }
   }

   function toggleColourMode(mode) {
       document.documentElement.setAttribute('data-bs-theme', mode);
       const switcher = document.getElementById('color-switch-area');
       if (mode === 'dark') {
           switcher.innerHTML = '<i class="bi-moon-stars-fill"></i>';
       } else {
           switcher.innerHTML = '<i class="bi-sun-fill"></i>';
       }
       localStorage.setItem('todopal_color', mode);
   }
   ```

   *Check: reload. The moon or sun icon appears in the navbar, and the dropdown switches between dark and light. The console shows `checkAndRedirect is not defined`. That is correct for now: we have not written it.*

3. Follow along: add the utility functions below it. `showView()` loads a partial. `isValidToken()` asks the API whether a token is still good. `getFormData()` turns an object into `FormData`. `authHeaders()` builds the two headers. `showAlert()` and `hideAlert()` use the red box in `index.html`. `escapeHtml()` is explained in Concepts.

   ```js
   async function showView(view) {
       if (view) {
           return fetch(`includes/${view}.html`)
               .then(res => res.text())
               .then(html => document.getElementById('mainContent').innerHTML = html);
       }
       return null;
   }

   async function isValidToken(token, user, cb) {
       return fetch(`${BASE_URI}token`, {
           headers: {
               'X-Api-Key': token,
               'X-Api-User': user
           }
       })
           .then(res => res.json())
           .then(res => cb(res.data.valid))
           .catch(() => {
               showAlert('Could not reach the API. Is it running on port 8000?');
               cb(false);
           });
   }

   function getFormData(object) {
       const formData = new FormData();
       Object.keys(object).forEach(key => formData.append(key, object[key]));
       return formData;
   }

   function authHeaders() {
       return {
           'X-Api-Key': localStorage.getItem('todopal_token'),
           'X-Api-User': localStorage.getItem('todopal_user')
       };
   }

   function showAlert(message) {
       const area = document.getElementById('alertArea');
       area.textContent = message;
       area.style.display = 'block';
   }

   function hideAlert() {
       document.getElementById('alertArea').style.display = 'none';
   }

   // Todo titles and notes are typed by users, so they must be escaped before they go into HTML.
   function escapeHtml(text) {
       const div = document.createElement('div');
       div.textContent = text ?? '';
       return div.innerHTML;
   }
   ```

4. Follow along: add the authentication code. `bindLogin()` attaches the login form's submit handler. On a good login it keeps the token, and carries on to the view it was asked for.

   ```js
   function checkAndRedirect(redirect = null, cb = null) {
       const token = localStorage.getItem('todopal_token');

       if (!token) {
           showView('login').then(() => bindLogin(redirect, cb));
       } else {
           const user = localStorage.getItem('todopal_user');
           isValidToken(token, user, (valid) => {
               if (valid) {
                   showView(redirect).then(cb);
               } else {
                   showView('login').then(() => bindLogin(redirect, cb));
               }
           });
       }
   }

   function bindLogin(redirect, cb) {
       document.getElementById('loginForm').addEventListener('submit', (evt) => {
           evt.preventDefault();
           fetch(`${BASE_URI}login`, {
               mode: 'cors',
               method: 'POST',
               body: new FormData(document.getElementById('loginForm'))
           })
               .then(res => res.json())
               .then(res => {
                   if (!res.data) {
                       showAlert(res.error ?? 'Login failed.');
                       return;
                   }
                   hideAlert();
                   localStorage.setItem('todopal_token', res.data.token);
                   localStorage.setItem('todopal_user', res.data.user);
                   showView(redirect).then(cb);
               })
               .catch(() => showAlert('Could not reach the API. Is it running on port 8000?'));
       });
   }
   ```

5. Follow along: add `bindHome()`, which handles the form that adds a todo. We write a placeholder `loadTodos()` that does nothing, so the pieces can be tested.

   ```js
   function bindHome() {
       document.getElementById('todoForm').addEventListener('submit', (evt) => {
           evt.preventDefault();
           const todoData = new FormData(document.getElementById('todoForm'));
           checkAndRedirect('home', () => {
               fetch(`${BASE_URI}todo`, {
                   mode: 'cors',
                   method: 'POST',
                   headers: authHeaders(),
                   body: todoData
               })
                   .then(res => res.json())
                   .then(res => {
                       if (res.error) {
                           showAlert(res.error);
                       } else {
                           hideAlert();
                       }
                       loadTodos();
                   })
                   .catch(err => console.error(err));
           });
       });
   }
   ```

   ```js
   function loadTodos() {
       // Filled in later in this checkpoint.
   }
   ```

6. Follow along: the first test, which will fail. Reload <http://localhost:8001>. *Check: a login form.* Type the email and password of your account and press Sign in.

   *Check: the red box says `Could not reach the API...`, and the Console shows an error saying the request was blocked by CORS policy: `No 'Access-Control-Allow-Origin' header is present`. In the terminal running the API you will see `POST /todopal/api/login` with `[200]`. The server did its job, and the browser refused to give the page the answer.*

7. Follow along: allow the client. In `TodoPal.php`, call `cors()` straight after the endpoint comment, before `$endpoints = [];`:

   ```php
   cors();
   ```

   Then add the function itself, below `sendResponse()`:

   ```php
   /* CORS */
   function cors(): void
   {
       // Only pages served from these origins may call the API from a browser.
       $allowedOrigins = ['http://localhost:8001', 'http://127.0.0.1:8001'];
       $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
       if ($origin !== null && in_array($origin, $allowedOrigins, true)) {
           header("Access-Control-Allow-Origin: $origin");
           header('Vary: Origin');
           header('Access-Control-Max-Age: 86400'); // cache for 1 day
       }

       // A pre-flight request: the browser asks what is allowed before it sends the real request.
       if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
           if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
               header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE');
           }
           if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
               header('Access-Control-Allow-Headers: X-Api-Key, X-Api-User');
           }
           http_response_code(204);
           exit(0);
       }
   }
   ```

   Read it. The `Origin` header is sent by the browser. We answer `Access-Control-Allow-Origin` only if it is in our list. For a pre-flight (`OPTIONS`) we say which methods and headers are allowed, answer `204 No Content`, and `exit`, so no endpoint runs. `Max-Age` lets the browser remember the answer for a day, so it asks less often.

8. Follow along: try again. Reload the client, and sign in. *Check: the home page appears, with an "Add a Todo" card and an empty "Todos" card. (Empty, because `loadTodos()` is still a placeholder.)* In the browser's Network tab, click the `login` request to `localhost:8000` and read its response headers: `Access-Control-Allow-Origin: http://localhost:8001` is there. This request had no pre-flight, because a `POST` of form data with no custom headers counts as a "simple" request.

9. Follow along: write the real `loadTodos()`, replacing the placeholder, and add `displayTodos()` below it.

   ```js
   function loadTodos() {
       checkAndRedirect('home', () => {
           fetch(`${BASE_URI}todo`, {
               mode: 'cors',
               method: 'GET',
               headers: authHeaders()
           })
               .then(res => res.json())
               .then(res => {
                   todos = res.data ?? [];
                   displayTodos();
                   bindHome();
               })
               .catch(err => console.error(err));
       });
   }
   ```

   ```js
   function displayTodos() {
       let html = '';
       if (todos.length === 0) {
           html = '<p>You have no todos yet!</p>';
       } else {
           html = '<ul class="list-group">';
           let arrId = 0;
           for (const todo of todos) {
               html += `<li class="list-group-item">
                   <div class="row">
                       <div class="col-1 d-flex justify-content-center align-items-center">
                           <input onclick="checkTodo(event, ${arrId})" class="form-check-input me-1 check-large" type="checkbox" id="checkbox-${arrId}" ${todo.complete ? 'checked' : ''}>
                       </div>
                       <div class="col-10">
                           <label class="form-check-label ${todo.complete ? 'completed' : ''}" for="checkbox-${arrId}">${escapeHtml(todo.title)}</label>
                           <br>
                           <small class="${todo.complete ? 'completed' : ''}">${escapeHtml(todo.notes)}</small>
                       </div>
                       <div class="col-1 d-flex justify-content-center align-items-center">
                           <button onclick="deleteTodo(${arrId})" class="btn btn-danger" aria-label="Delete"><i class="bi bi-trash-fill"></i></button>
                       </div>
                   </div>
               </li>`;
               arrId++;
           }
           html += '</ul>';
       }
       document.getElementById('todo-items').innerHTML = html;
   }
   ```

   *Check: reload. The todos you made in Postman are listed, newest first. Type a title and some notes into the form and press Add: the todo appears in the list. Ticking and deleting do nothing yet, which we fix in the next checkpoint.*

   Now look at the Network tab again. `loadTodos()` sends the `X-Api-Key` and `X-Api-User` headers, which makes the browser send a pre-flight first. *Check: you see an `OPTIONS` request to `token` with status `204`, then the `GET` that follows it. Click the `OPTIONS` one and read its response headers: `Access-Control-Allow-Headers` lists `X-Api-Key` and `X-Api-User`.*

10. Your turn: add a todo with the title `<b>bold</b>` and see it shown as plain text, tags and all. Then open `displayTodos()`, remove the `escapeHtml()` around `todo.title`, and add another. What changed? Put it back.

11. Your turn: in the Console, run `localStorage.removeItem('todopal_token')` and reload. *Check: the login page, because there is no token.* Log in again. Then log out in Postman (`Logout`) and reload. *Check: the login page again, because the API says the stored token is not valid.*

## Done when

- [ ] The client on port 8001 shows a login page, and after login lists your todos.
- [ ] You saw the CORS error before you added `cors()`, and it was gone after.
- [ ] You found a pre-flight `OPTIONS` request in the Network tab, and read its response headers.
- [ ] You can say why the server lists allowed origins, and why CORS is not a way to protect an API.
- [ ] You can say what `escapeHtml()` protects against.

## Previous / Next

Previous: [06 Todo endpoints](../06-todo-endpoints/README.md). Next: [08 Client: todos and registration](../08-client-todos-register/README.md).
