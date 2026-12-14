# Notes: Unit 10 checkpoint 07

Differences from the slides:

- **Open redirect and method names from input.** The slides' `actionLogin` takes the `redirect` form value, builds a method name from it (`"view$redirect"`) and calls it. A crafted value could call any static method of the class whose name starts with `view`, with the user's data. The answer redirects to a path, and only a path on this site: `safePath()` accepts values that start with a single `/` and contain no backslash, and falls back to `/`. `authorise()` stores the requested address for GET requests only.
- **Session fixation.** The answer calls `session_regenerate_id(true)` after a successful login.
- **Decoding.** `decode()` returns an object with an `error` when the API cannot be reached or does not send JSON, so a stopped API gives a login error and not a PHP warning.
- **Request timeout.** `req()` sets a 10 second timeout, so a stuck API cannot hang the page forever.
- **Static files.** The slides do not say how CSS and the Bootstrap files reach the browser. The built-in server runs the router script for every URL, so `index.php` returns `false` for real files (other than `.php` files), and the server sends them.
- **`lib/`.** The `post-update-cmd` in `composer.json` uses the macOS and Linux commands. The slides show the Windows equivalents. The README tells Windows students outside the dev container to swap them.
- **Alert area.** The error and success messages are Twig variables, and are escaped.
