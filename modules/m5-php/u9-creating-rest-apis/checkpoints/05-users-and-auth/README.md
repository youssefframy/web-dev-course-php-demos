# Checkpoint 05: Users and authentication

## Goal

Add the endpoints to register, log in, log out and check a token, and test them in Postman.

## Concepts

- **Registering** is a `POST` to `/user`. The handler checks the input, makes a `User`, and saves it. The response is `201 Created` with the new user (without the password).
- **Logging in** is a `POST` to `/login` with an email and password. If `User::authenticate()` accepts them, we make a new `AccessToken`, save it, and return the token and the user id. If not, we answer `401 Unauthorized`. Login says only "failed", and never whether it was the email or the password that was wrong, so nobody can use it to find out which emails have accounts.
- **Protected endpoints.** A function, `checkToken()`, looks at the `user` and `token` we read from the headers and asks `AccessToken::verify()`. Every endpoint that needs a logged-in user calls it first, and answers `403 Forbidden` if it fails.
- **Validating input.** The client controls everything in the request, so the API never trusts it. A missing field or a field sent as an array (`email[]=x`) must give a `400`, not a PHP warning. A warning would be printed in front of the JSON and break the client. Two small helpers do the work: `input()` returns a field as a string, or `''`; `parseId()` returns a positive whole number, or `null`.
- **Handling the database's "no".** The `UNIQUE` index on `email` makes a second registration fail with SQLSTATE `23000` (an integrity constraint violation). We catch the `PDOException`, check the code, and answer `409 Conflict`. Any other exception is re-thrown, and the dispatcher turns it into a 500.
- **Not implemented yet.** `PATCH /user` and `DELETE /user` exist as endpoints but answer `501 Not Implemented`. You build them in the self-study.

## Before you start

You need `TodoPal.php` from checkpoint 04. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/04-api-handler/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
```

Keep the API server running, and the Postman `Test` environment selected.

## Steps

In `TodoPal.php`, add the helper functions below the code that reads the token headers. Add the endpoint handlers below the `404` handler, and above the code that calls the endpoint.

1. Follow along: add the two helpers, and `checkToken()`.

   ```php
   /* Helper Functions */
   // Reads a request field as a string. A missing field, or one sent as an array, gives ''.
   function input(array $requestData, string $key): string
   {
       $value = $requestData[$key] ?? '';
       return is_string($value) ? $value : '';
   }

   // Turns an id from the URL or the body into a positive integer, or null if it is not one.
   function parseId(mixed $value): ?int
   {
       $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
       return $id === false ? null : $id;
   }
   ```

   ```php
   /* Token Function */
   function checkToken(array $requestData): bool
   {
       if (!isset($requestData['token']) || !isset($requestData['user'])) {
           return false;
       }
       $token = new AccessToken($requestData['user'], $requestData['token']);
       return AccessToken::verify($token);
   }
   ```

2. Follow along: add the `user` endpoint. For now only registering works.

   ```php
   $endpoints['user'] = function (string $requestMethod, array $requestData): void {
       if ($requestMethod === 'POST') {
           $email = trim(input($requestData, 'email'));
           $password = input($requestData, 'password');
           if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
               sendResponse(null, 400, 'A valid email address and a password of at least 8 characters are required.');
               return;
           }
           try {
               $user = User::save(new User($email, $password));
           } catch (PDOException $e) {
               // 23000 is an integrity constraint violation: here, the UNIQUE index on email.
               if ($e->getCode() === '23000') {
                   sendResponse(null, 409, 'An account with that email address already exists.');
                   return;
               }
               throw $e;
           }
           sendResponse($user, 201);
       } elseif ($requestMethod === 'PATCH') {
           sendResponse(null, 501, 'Updating a user has not yet been implemented.');
       } elseif ($requestMethod === 'DELETE') {
           sendResponse(null, 501, 'Deleting a user has not yet been implemented.');
       } else {
           sendResponse(null, 405, 'Method not allowed.');
       }
   };
   ```

3. Follow along: add `login`, `logout` and `token`.

   ```php
   $endpoints['login'] = function (string $requestMethod, array $requestData): void {
       if ($requestMethod === 'POST') {
           $email = trim(input($requestData, 'email'));
           $password = input($requestData, 'password');
           $user = User::authenticate(new User($email, $password));
           if ($user) {
               $token = new AccessToken($user->getId());
               $token = AccessToken::save($token);
               sendResponse(['user' => $user->getId(), 'token' => $token->getToken()]);
           } else {
               sendResponse(null, 401, 'Login failed.');
           }
       } else {
           sendResponse(null, 405, 'Method not allowed.');
       }
   };
   ```

   ```php
   $endpoints['logout'] = function (string $requestMethod, array $requestData): void {
       if ($requestMethod === 'POST') {
           if (checkToken($requestData)) {
               // Logging out deletes all of the user's tokens.
               AccessToken::delete(new AccessToken($requestData['user']));
               sendResponse('You have been logged out.');
           } else {
               sendResponse(null, 403, 'Missing, invalid or expired token.');
           }
       } else {
           sendResponse(null, 405, 'Method not allowed.');
       }
   };
   ```

   ```php
   $endpoints['token'] = function (string $requestMethod, array $requestData): void {
       if ($requestMethod === 'GET') {
           sendResponse(['valid' => checkToken($requestData), 'token' => $requestData['token'] ?? null]);
       } else {
           sendResponse(null, 405, 'Method not allowed.');
       }
   };
   ```

   `logout` is an authenticated endpoint, so it calls `checkToken()` first. Logging out deletes all of the user's tokens, so they are logged out of every browser at once.

4. Follow along: test registration. In Postman, create a collection called `User Management`, and a request `Create User`: method `POST`, URL `{{BASE_URI}}user`, Body type `form-data` with the keys `email` (your email address) and `password` (at least 8 characters).

   *Check: `201 Created`, and `{"data": {"id": 1, "email": "...", "accessLevel": "user"}}`. There is no password in it.*

5. Follow along: test login. Create a collection `Authentication` with a request `Login`: `POST {{BASE_URI}}login`, form-data with the same `email` and `password`. In its **Tests** tab, paste this. It runs after the response arrives and stores the user id and token in your environment, so later requests can use `{{user}}` and `{{token}}`:

   ```js
   var responseBody = pm.response.json();
   if (responseBody.data) {
       pm.environment.set("user", responseBody.data.user);
       pm.environment.set("token", responseBody.data.token);
   }
   ```

   *Check: `200 OK`, a token in the body, and the `user` and `token` variables in your `Test` environment are filled in. (Click the eye icon in the top right to see them.)*

6. Follow along: in `Authentication`, add `Check Token`: `GET {{BASE_URI}}token`, with these Headers:

   | Key | Value |
   |---|---|
   | `X-Api-Key` | `{{token}}` |
   | `X-Api-User` | `{{user}}` |

   *Check: `{"data": {"valid": true, "token": "..."}}`.*

7. Follow along: add `Logout`: `POST {{BASE_URI}}logout`, with the same two headers. *Check: `You have been logged out.` Now send `Check Token` again: `valid` is `false`, because the token was deleted.* Send `Login` again so you have a valid token for the next steps.

8. Your turn: make these fail on purpose, and check the status code each time.
   - Send `Create User` again. *Check: `409`, with a message that the email already exists.*
   - Send `Create User` with the email `nope` or a password of `abc`. *Check: `400`.*
   - Send `Login` with a wrong password. *Check: `401`, and `Login failed.`*
   - Send `Logout` with the `X-Api-Key` header turned off (untick it). *Check: `403`.*

9. Your turn: expire a token. Open the database shell and make your token look two hours old:

   ```sh
   ./sql shell todopal
   ```

   ```sql
   UPDATE AccessToken SET birth = NOW() - INTERVAL 2 HOUR;
   ```

   Send `Check Token`. *Check: `valid` is `false`, although the token is still in the table.* Send `Login` again for a fresh one.

## Done when

- [ ] You can register, log in, check the token and log out from Postman.
- [ ] A duplicate email gives `409`, bad input gives `400`, a wrong password gives `401`, and a missing token gives `403`.
- [ ] You can say why the login response does not tell you which of the email or password was wrong.
- [ ] You can say why the user and token are read only from the headers.

## Previous / Next

Previous: [04 The API handler](../04-api-handler/README.md). Next: [06 Todo endpoints](../06-todo-endpoints/README.md).
