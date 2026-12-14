# Notes: Unit 10 checkpoint 04

Differences from the slides:

- **No null connection.** `self::$db` is only set in a constructor, so a static method called before any object exists finds it `null` and dies with "Call to a member function prepare() on null". The slides' `User` methods already fetch the connection first, and so does the answer. The slides' `Application` static methods (`get()`, `getAll()`) and the `Listing` ones do not, so the answer adds the same first line to them.
- **`authenticate()` does not return the hash.** The slides return the `User` as read from the table, including its password hash. Here the returned `User` is built without it.
- **Registration is validated.** The slides save whatever they receive. The answer checks that the email is valid and the password is at least 8 characters (`400`), and turns a duplicate email into `409` by catching SQLSTATE `23000` from the `UNIQUE` index. It reads fields with `input()`, which gives `''` for a missing field or one sent as an array, so a request like `email[]=x` cannot cause a PHP warning.
- **`getInfo()`.** The slides join on `Application.userId = :userId` and wrap the count in `COALESCE`. The answer joins on `Application.userId = User.id`, which says what it means, drops the redundant `COALESCE` (`COUNT` is never null), and casts the count to `int`.
- **Password hashing** uses `PASSWORD_DEFAULT`, as in the slides, and `save()` hashes on every save. A user who is only updated (no new password) would get their hash hashed again, so the answer does not offer an update that takes a stored hash. That is a known limit, and out of scope.
