# Notes: Unit 9 checkpoint 05

Differences from the slides:

- **Validation.** The slide reads `$requestData['email']` and `['password']` directly. A missing field raised a warning (printed in front of the JSON), and a field sent as an array (`email[]=x`) was a `TypeError` and a 500. `input()` returns a string or `''`, and the handlers answer 400. The answer requires a valid email address and a password of at least 8 characters; the slide has no rule, which lets an empty password be registered.
- **Duplicate emails.** The slide's `user` table has no `UNIQUE` on `email`, so the same address could register twice, and `authenticate()` would use whichever row came first. `seeds/todopal.sql` adds the `UNIQUE`, and the handler turns SQLSTATE `23000` into `409 Conflict`.
- **`/token`.** The slide echoes `$requestData['token']`, which does not exist if the header was left out. The answer uses `?? null`, and `valid` is `checkToken()`'s result.
- **`checkToken()`.** The user id arrives as an `int` (see checkpoint 04), so it can go straight to `AccessToken`, whose constructor wants an `int`. A header such as `X-Api-User: abc` becomes `0` and fails the check, and is not a `TypeError`.
- **Logout.** The answer does not store the return value of `AccessToken::delete()` in a variable named `$token`, as the slide does.
- **Limits.** Each login makes a new token, and nothing removes expired ones except logout. A real system would purge them, and would limit login attempts.
