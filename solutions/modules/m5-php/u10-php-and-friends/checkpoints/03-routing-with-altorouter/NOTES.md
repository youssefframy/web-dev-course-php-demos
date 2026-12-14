# Notes: Unit 10 checkpoint 03

Differences from the slides:

- **Request data.** The slides read the user and token from the headers with one `if` that tests `HTTP_X_API_KEY` twice, so a request with a key and no user id sets `api_user` to an undefined value. `ApiHelper` tests each header on its own, casts the user to `int`, and first removes `api_user` and `api_token` from the body and query string, so they can only come from the headers.
- **Calling the target.** The slides build the call from a string. The answer does the same, with `__NAMESPACE__`, but wraps it in `try` and `catch (Throwable)`: the details go to `error_log()` and the client gets a plain `500`.
- **Status before output.** `sendResponse()` calls `http_response_code()` before it echoes. Echoing first sends the headers with the default `200`.
- **`404`.** A request that matches no route gets a JSON `404`, and not an empty page.
- **CORS.** `ApiHelper::handleCors()` answers the `OPTIONS` pre-flight request and stops. The slides' client is a PHP program, so it does not need this, but a JavaScript client such as TodoPal's does. It allows any origin, which is fine for practice and too open for a real API.
- **Slide typos** (curly quotes in code, a variable written with two different cases) are not carried over.
