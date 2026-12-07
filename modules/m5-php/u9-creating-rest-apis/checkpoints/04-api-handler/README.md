# Checkpoint 04: The API handler

## Goal

Build the front controller, `TodoPal.php`: it reads the request, works out which endpoint was asked for, calls the code for that endpoint, and sends back JSON with the right status code. You finish with a root endpoint and a 404 endpoint, and test them in Postman.

## Concepts

- **A front controller.** Every request goes to `index.php`, which includes `TodoPal.php`. That file is the only entrance to the API. It reads the request, then calls one small function (a **handler**) for the endpoint asked for.
- We keep the handlers in an array of **closures** (anonymous functions) indexed by endpoint name: `$endpoints['todo'] = function (...) { ... }`. To dispatch, we look the endpoint up in the array and call it.
- **The response** is always JSON, in one shape: `{"data": ...}` when it worked, or `{"error": "..."}` when it did not. The HTTP status code says which. One function, `sendResponse()`, does this, so no handler writes JSON by hand.
- **The status code must be set before anything is echoed.** PHP sends the headers the first time anything is printed. After that, changing the status code is ignored, and every response would say `200 OK`.
- **Reading the request.** PHP fills `$_GET` for query strings and `$_POST` for form posts. It does not do this for PATCH and DELETE. For PATCH we read the raw body from `php://input`. A form sent as `multipart/form-data` (what Postman's form-data and JavaScript's `FormData` send) has to be split by hand, and the starter's `ApiUtil::parse_raw_http_request()` does that. A body of the other kind, `application/x-www-form-urlencoded`, `parse_str()` reads.
- **Reading the URL.** For `/todopal/api/todo/3`, we remove the base URI `/todopal/api` and split what is left on `/`: the first part (`todo`) is the endpoint, and the second (`3`) is a data id. We keep the id in `$requestData['dataId']`.
- **Reading the headers.** To prove who they are, clients send two headers: `X-Api-User` (the user id) and `X-Api-Key` (the token). PHP puts request headers in `$_SERVER` with the prefix `HTTP_`, upper case, and `-` replaced by `_`. So `X-Api-Key` becomes `$_SERVER['HTTP_X_API_KEY']`. We read the user and token from the headers only, never from the body or URL, so a token cannot end up in a log or a bookmark.
- **Never show a client your internals.** If something throws, we write the details to the server's log (the terminal running `php -S`) with `error_log()`, and send the client only `Internal server error.`. An error message can reveal table names or passwords.

## Before you start

You need the models from checkpoint 03. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/03-models/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
rm modules/m5-php/u9-creating-rest-apis/todopal/api/scratch.php
```

Have the API server from checkpoint 02 running in a terminal (`php -S localhost:8000 index.php`, in `todopal/api`). Because the server reads your files on each request, you do not need to restart it when you change them.

## Steps

All the code in this checkpoint goes in `api/com/icemalta/todopal/api/TodoPal.php`, below the lines that are already there (the `require` and `use` lines). Add each piece below the previous one.

1. Follow along: a comment listing the endpoints will keep you on track. Then set up the variables. `$BASE_URI` is the part of the URL that comes before the endpoint, and the `Content-Type` header tells clients the answer is JSON.

   ```php
   /**
    * Endpoints
    *
    * GET
    *  /todopal/api/todo - Get all todos for the user
    *  /todopal/api/todo/:id - Get a specific todo
    *  /todopal/api/token - Check if a token is valid
    *
    * POST
    *  /todopal/api/login - Login (returns a token)
    *  /todopal/api/logout - Logout
    *  /todopal/api/user - Register a user
    *  /todopal/api/todo - Add a todo
    *
    * PATCH
    *  /todopal/api/user - Modify the user's account
    *  /todopal/api/todo - Modify a todo
    *
    * DELETE
    *  /todopal/api/user/:id - Delete the user's account
    *  /todopal/api/todo/:id - Delete a todo
    */
   ```

   ```php
   $endpoints = [];
   $requestData = [];
   header('Content-Type: application/json; charset=UTF-8');

   /* BASE URI */
   $BASE_URI = '/todopal/api/';
   ```

2. Follow along: add the function that every handler will use to answer.

   ```php
   /* Response Function */
   function sendResponse(mixed $data = null, int $code = 200, mixed $error = null): void
   {
       $response = [];
       if (!is_null($data)) {
           $response['data'] = $data;
       }
       if (!is_null($error)) {
           $response['error'] = $error;
       }
       // The status must be set before anything is echoed, because echoing sends the headers.
       http_response_code($code);
       echo json_encode((object) $response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
   }
   ```

   `(object) $response` makes sure an empty response is sent as `{}` and not `[]`.

3. Follow along: read the request. The `switch` copies the data into `$requestData` for each method. Any other method (PUT, TRACE and so on) gets `405 Method Not Allowed`, and `exit` stops the script. Then we work out the endpoint from the URL.

   ```php
   /* Get Request Data */
   $requestMethod = $_SERVER['REQUEST_METHOD'];
   switch ($requestMethod) {
       case 'GET':
           $requestData = $_GET;
           break;
       case 'POST':
           $requestData = $_POST;
           break;
       case 'PATCH':
           // PHP only fills $_POST for POST requests, so a PATCH body is read and split by hand.
           if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
               ApiUtil::parse_raw_http_request($requestData);
           } else {
               parse_str(file_get_contents('php://input'), $requestData);
           }
           break;
       case 'DELETE':
           break;
       default:
           sendResponse(null, 405, 'Method not allowed.');
           exit;
   }

   /* Extract EndPoint */
   $uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
   $relativePath = trim(substr($uriPath, strlen(rtrim($BASE_URI, '/'))), '/');
   $path = explode('/', $relativePath);
   $endPoint = $relativePath === '' ? '/' : $path[0];
   $requestData['dataId'] = $path[1] ?? null;
   ```

4. Follow along: read the token headers.

   ```php
   /* Extract Token */
   // The user and token only ever come from the headers, never from the body or query string.
   unset($requestData['user'], $requestData['token']);
   if (isset($_SERVER['HTTP_X_API_USER'])) {
       $requestData['user'] = (int) $_SERVER['HTTP_X_API_USER'];
   }
   if (isset($_SERVER['HTTP_X_API_KEY'])) {
       $requestData['token'] = $_SERVER['HTTP_X_API_KEY'];
   }
   ```

   `unset()` first throws away any `user` or `token` that came in the body or query string. `(int)` turns the user id into a number, and anything that is not a number into `0`, which no user has.

5. Follow along: write the first two endpoints. `/` is a way to check that the API is alive. `404` is what we call when the endpoint is not in the array.

   ```php
   /* EndPoint Handlers */
   $endpoints['/'] = function (string $requestMethod, array $requestData): void {
       sendResponse('Welcome to TodoPal API!');
   };
   ```

   ```php
   $endpoints['404'] = function (string $requestMethod, array $requestData): void {
       sendResponse(null, 404, 'Endpoint ' . ($requestData['endPoint'] ?? '') . ' not found.');
   };
   ```

6. Follow along: finish with the code that picks the endpoint. It goes at the bottom of the file, below all the handlers. Every handler you add later goes above it.

   ```php
   /* Call The EndPoint */
   try {
       if (isset($endpoints[$endPoint])) {
           $endpoints[$endPoint]($requestMethod, $requestData);
       } else {
           $endpoints['404']($requestMethod, ['endPoint' => $endPoint]);
       }
   } catch (Throwable $e) {
       // The details go to the server's log (the terminal running php -S), not to the client.
       error_log((string) $e);
       sendResponse(null, 500, 'Internal server error.');
   }
   ```

   `Throwable` catches both `Exception` and `Error` (such as a `TypeError`).

7. Follow along: test in Postman. In the `Basic Tests` collection, add a request `Connectivity Test`: method `GET`, URL `{{BASE_URI}}`. Send it.

   *Check: status `200 OK`, and the body is*

   ```json
   {
       "data": "Welcome to TodoPal API!"
   }
   ```

8. Follow along: add a request `404 Test`: `GET {{BASE_URI}}bogus`.

   *Check: status `404 Not Found`, and `{"error": "Endpoint bogus not found."}`. Look at the status in Postman's response bar, not only the body: this is the check that `http_response_code()` came before `echo`.*

9. Your turn: add a request `Method Test` that sends `PUT` to `{{BASE_URI}}`. *Check: `405 Method Not Allowed`.* Then `GET {{BASE_URI}}404` still gives a normal 404 and no PHP warning.

10. Your turn: see the logging. Temporarily add `throw new Exception('Boom');` at the start of the `/` handler and send the `Connectivity Test` again. *Check: Postman gets `500` and `Internal server error.`, and the terminal running `php -S` shows the real message.* Remove the line.

## Done when

- [ ] `GET {{BASE_URI}}` returns `200` and the welcome message.
- [ ] An unknown endpoint returns a real `404` status, and `PUT` returns `405`.
- [ ] You can say why `http_response_code()` is called before `echo`.
- [ ] You can say how `X-Api-Key` becomes `$_SERVER['HTTP_X_API_KEY']`.

## Previous / Next

Previous: [03 Models](../03-models/README.md). Next: [05 Users and authentication](../05-users-and-auth/README.md).
