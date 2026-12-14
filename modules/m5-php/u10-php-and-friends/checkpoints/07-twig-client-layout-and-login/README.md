# Checkpoint 07: The Twig client, layout and login

## Goal

Build the client's foundation: install its libraries, render pages with Twig, talk to the API with cURL, and log in.

## Concepts

- **Twig** is a template engine. A template is an HTML file with a few extras, and PHP never mixes with the markup. `{{ name }}` prints a value, and *escapes* it, so `<script>` in the data shows as text and does not run. `{% if %}` and `{% for %}` are the logic. `{{ colour|default('light') }}` applies a filter. `{{ x ? 'a' : 'b' }}` is the ternary operator.
- **Layouts.** `container.twig` is the page frame: head, menu, alerts, and a `{% block content %}{% endblock %}` hole. Every view starts with `{% extends "container.twig" %}` and fills the block. `{{ include('menu.twig') }}` pastes in a shared piece. The menu and the frame are written once.
- **Libraries from Composer.** `client/composer.json` requires Twig, AltoRouter, Bootstrap and Bootstrap Icons. Bootstrap's files arrive in `vendor/`, which the web must not serve, so a `post-update-cmd` script copies the parts the browser needs into `lib/`. Composer runs it after `composer update`. Git ignores both folders.
- **The router script and static files.** The built-in server runs `index.php` for every URL, including `/css/main.css`. The first lines of `index.php` check whether the URL is a real file, and `return false` makes the server send it as it is.
- **cURL.** `Controller::req()` is the client's phone to the API. `curl_init()` creates the request, `CURLOPT_RETURNTRANSFER` makes `curl_exec()` return the text and not print it, and `CURLOPT_HTTPHEADER` adds `X-Api-User` and `X-Api-Key`.
- **Sessions.** After login, the client keeps the user id and token in `$_SESSION`, and `req()` adds them to every call. The token never reaches the browser. The browser has only a session cookie, and we call `session_regenerate_id(true)` at login so a session id that was known before login is no use afterwards.
- **Guarding pages.** `authorise()` asks the API if the token is still valid. If it is, it runs the page. If not, it shows the login page and remembers the address the user wanted, so a successful login sends them there. `safePath()` accepts only paths on our own site, so a link cannot send a freshly logged-in user to someone else's site.

## Before you start

You need the API from checkpoint 06, running on port 8000. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/06-listings-and-applications/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Make sure a user exists (register one in Postman if not).

## Steps

1. Follow along: install the client's libraries.

   ```sh
   cd modules/m5-php/u10-php-and-friends/jobapp/client
   composer update
   ```

   `update` fetches the packages and then runs the script in `composer.json` that copies Bootstrap into `lib/`. *Check: `lib/bootstrap/css/bootstrap.min.css` and `lib/bootstrap-icons/bootstrap-icons.min.css` exist.* On Windows (not the dev container) the `rm` and `cp` commands in `composer.json` do not exist; use `rd /s /q` and `xcopy /E /I` instead.

2. Read the templates in `templates/`. They are plain HTML with Bootstrap classes and fake data. Open `container.twig` and replace its two comments with the real thing: the menu and the content block, plus the alert area:

   ```twig
   {{ include('menu.twig') }}

   {% if error %}
   <div class="alert alert-danger" role="alert">{{ error }}</div>
   {% endif %}
   {% if success %}
   <div class="alert alert-success" role="alert">{{ success }}</div>
   {% endif %}

   <div id="mainContent">
       {% block content %}{% endblock %}
   </div>
   ```

   Make `<html>` use the colour: `<html lang="en" data-bs-theme="{{ colour|default('light') }}">`. In `menu.twig`, show the Listings and My Applications items only when `loggedIn` is true, and make the current item `active` with `{{ currentView == 'Listings' ? 'active' : '' }}`.

3. Turn `login.twig` into a view: add `{% extends "container.twig" %}` and wrap the form in `{% block content %}`, and make the hidden `redirect` field `value="{{ redirect|default('/') }}"`.

4. Turn `listings.twig` into a loop. Keep one card, and wrap it in `{% for listing in listings %}`, replacing the fake text with `{{ listing.jobTitle }}`, `{{ listing.company }}` and so on. Add an `{% else %}` branch with a "no listings" message.

5. Write the client's PHP. In `controller/Controller.php` write `decode()` (JSON text to an object, or an object with an `error` if the text is not JSON), `req()` and `checkToken()`. `req()` is the main one:

   ```php
   $curl = curl_init(self::BASE_URL . $endpoint);
   curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
   if ($method === 'POST') {
       curl_setopt($curl, CURLOPT_POST, true);
       curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
   }
   if (isset($_SESSION['api_user']) && isset($_SESSION['api_token'])) {
       curl_setopt($curl, CURLOPT_HTTPHEADER, [
           "X-Api-Key: {$_SESSION['api_token']}",
           "X-Api-User: {$_SESSION['api_user']}"
       ]);
   }
   return curl_exec($curl);
   ```

   `checkToken()` returns `false` without a session, and otherwise sends `GET /token` and reads `data->valid`.

6. In `controller/AuthController.php` write `login()`, which posts the email and password to `/login` and returns the decoded answer. In `controller/ListingController.php` write `getListings()`.

7. In `controller/RouteController.php` write `setEnvironment()`, `showView()` (merge any one-off message that `flash()` left in `$_SESSION['flash']`, then delete it; add `currentView` and `colour` to the parameters; then `echo self::$twig->render("$view.twig", $params)`), `authorise()`, `safePath()`, `redirect()`, `flash()`, `notFound()`, `viewLogin()`, `viewListings()` and `actionLogin()`. Read the comments in the stubs: they say what each does. `actionLogin()` is the heart of it: on success store `api_user` and `api_token` in the session, regenerate the session id, and redirect; on failure show the login view again with an error.

8. Write `index.php`: start the session, load the autoloader, add the static-file check, create the Twig environment, declare the routes `POST /action/login`, `GET /`, `GET /login`, then match and call the target the way the API does. Use `array_merge($_GET, $_POST)` as the data.

9. Start the client in a second terminal, and open it:

   ```sh
   cd modules/m5-php/u10-php-and-friends/jobapp/client
   php -S localhost:8001 index.php
   ```

   Open <http://localhost:8001>. *Check: you land on the login page (you are not logged in).* Log in with a wrong password. *Check: an error.* Log in correctly. *Check: the three listings, newest first.* Close the browser, or delete the cookie, and visit `/` again: you are asked to log in.

## Done when

- [ ] The client shows styled pages, with Bootstrap loading from `lib/`.
- [ ] You can log in and see the listings, and you are sent to the login page when you are not logged in.
- [ ] You can say what `extends`, `block` and `include` do, and why `{{ }}` escapes.
- [ ] You can say why the token stays in the session and never goes to the browser.

## Previous / Next

Previous: [06 Listings and applications](../06-listings-and-applications/README.md). Next: [08 The Twig client: the rest of the views](../08-twig-client-views/README.md).
