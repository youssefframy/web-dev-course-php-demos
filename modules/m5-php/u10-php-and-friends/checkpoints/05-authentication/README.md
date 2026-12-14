# Checkpoint 05: Authentication

## Goal

Add login, logout and token checking, and test the whole user and authentication flow in Postman.

## Concepts

- **Tokens.** A password is checked once, at login. After that the client proves who it is with a *token*: a long random string the API made and stored. The client sends it, with the user id, in the headers `X-Api-User` and `X-Api-Key` on every request. `AccessToken` (already written for you) creates the token with `random_bytes()`, saves it with a timestamp, and `verify()` accepts it for one hour.
- **`checkToken()`** in the base `Controller` is the one place that reads those two values from the request data and asks `AccessToken::verify()`. Every protected endpoint begins with it and answers `403 Forbidden` when it fails.
- **`401` or `403`?** `401 Unauthorized` means "I do not know who you are", and we use it for a failed login. `403 Forbidden` means "you have not shown me valid credentials for this", and we use it for a missing or expired token.
- **A login that says as little as possible.** A wrong email and a wrong password both give `Login failed.`. If the answers differed, anyone could use the login form to find out which emails have accounts.
- **Logout** deletes the user's token rows. The token stops working at once, even though it had time left.
- **The headers only.** `ApiHelper` removes `api_user` and `api_token` from the request data and sets them again only from the headers. If it did not, a client could send `?api_user=1` in the URL and pretend to be someone else.

## Before you start

You need the user routes from checkpoint 04. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/04-users/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Keep the API server running and the Postman `Test` environment selected.

## Steps

1. Follow along: open `controller/AuthController.php`. `connectionTest()` is done. Write `login()`:

   ```php
   $email = trim(self::input($data, 'email'));
   $password = self::input($data, 'password');
   $user = User::authenticate(new User(email: $email, password: $password));
   if ($user) {
       $token = AccessToken::save(new AccessToken($user->getId()));
       self::sendResponse(data: ['user' => $user->getId(), 'token' => $token->getToken()]);
   } else {
       self::sendResponse(code: 401, error: 'Login failed.');
   }
   ```

2. Write `logout()`: if `checkToken()` passes, delete the user's tokens with `AccessToken::delete(new AccessToken((int) $data['api_user']))` and answer with a message. Otherwise answer `403`.

3. Write `verifyToken()`: it always answers `200`, with `['valid' => self::checkToken($data)]`. The client uses it to ask "am I still logged in?".

4. Add the routes to `index.php`:

   ```php
   $router->map('POST', '/login', 'AuthController#login', 'auth_login');
   $router->map('POST', '/logout', 'AuthController#logout', 'auth_logout');
   $router->map('GET', '/token', 'AuthController#verifyToken', 'auth_verify_token');
   ```

5. Test in Postman, in this order, and check each result:
   1. `Authentication > Login` with the email and password you registered. *Check: `200`, `user` and `token`. The collection's test script stores both in the environment.*
   2. `Check token`. *Check: `valid` is `true`.*
   3. `User Management > Account information`. *Check: your email, `accessLevel` of `user`, and `applications` of `0`.*
   4. `Account information` with the `x-api-key` header unticked. *Check: `403`.*
   5. `Login` with a wrong password. *Check: `401` and `Login failed.`.* Send it again with a wrong email: the same message.
   6. `Logout`, then `Check token`. *Check: `valid` is `false`. Look at the `AccessToken` table: logout deleted every token of that user.* Log in again for the next checkpoint.

6. To see the one-hour rule, find your token row in phpMyAdmin, set its `birth` to two hours ago, and send `Check token`. *Check: `valid` is `false`.*

## Done when

- [ ] You can register, log in, check the token and log out.
- [ ] A bad login gives `401`, a missing or old token gives `403`.
- [ ] You can say why a failed login does not say which part was wrong.
- [ ] You can say how `ApiHelper` stops a client from putting someone else's id in the URL.

## Previous / Next

Previous: [04 Users](../04-users/README.md). Next: [06 Listings and applications](../06-listings-and-applications/README.md).
