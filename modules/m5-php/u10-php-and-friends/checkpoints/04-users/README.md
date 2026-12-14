# Checkpoint 04: Users

## Goal

Write the `User` model and the user routes: register an account, read the account's details and list the account's applications.

## Concepts

- **Never store a password.** `password_hash()` turns a password into a long string that cannot be turned back. `password_verify()` checks a password against such a string. Every call to `password_hash()` gives a different result for the same password, because it adds random *salt*, and the salt is stored inside the result.
- **Never send a hash.** `jsonSerialize()` decides what `json_encode()` shows. `User` leaves the password out, and `authenticate()` returns a user that has no password at all, so there is no way for the hash to leak by accident.
- **Prepared statements.** Every query uses `:name` placeholders and `bindValue()`. The database receives the SQL and the values separately, so a value can never change the query. That is what stops SQL injection.
- **`PDO::FETCH_FUNC`** passes each row to a function. We use `fn(...$fields) => new Application(...$fields)`, which means the columns of the `SELECT` become the constructor arguments, in order. That is why the constructors of the models list their properties in the same order as the queries select them.
- **Static methods have no object.** `$db` is set in the constructor, so a static method called before any `new` finds it `null`. Each static method that needs the database therefore starts with `self::$db = DBConnect::getInstance()->getConnection();`. It is cheap, because `DBConnect` is a singleton.
- **Status codes.** Registering gives `201 Created`. Bad input gives `400`. An email that is already taken gives `409 Conflict`: the `UNIQUE` index on `email` makes the insert fail with SQLSTATE `23000`, and we catch the `PDOException` and check the code.

## Before you start

You need `index.php` from checkpoint 03. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/03-routing-with-altorouter/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Your `.env` and `vendor/` are not touched, because the answers do not contain them. Keep the API server running.

## Steps

1. Follow along: open `model/User.php`. Each method body is a `TODO`. Write `jsonSerialize()` to return the `id`, `email` and `accessLevel`, and nothing else.

2. Write `save()`. A user with id `0` is new, so insert it. Otherwise update it. Hash the password first.

   ```php
   $hashed = password_hash($user->password, PASSWORD_DEFAULT);
   if ($user->getId() === 0) {
       $sql = 'INSERT INTO User(email, password, accessLevel) VALUES (:email, :password, :accessLevel)';
       $sth = self::$db->prepare($sql);
   } else {
       $sql = 'UPDATE User SET email = :email, password = :password, accessLevel = :accessLevel WHERE id = :id';
       $sth = self::$db->prepare($sql);
       $sth->bindValue('id', $user->getId());
   }
   $sth->bindValue('email', $user->getEmail());
   $sth->bindValue('password', $hashed);
   $sth->bindValue('accessLevel', $user->accessLevel);
   $sth->execute();

   if ($sth->rowCount() > 0 && $user->getId() === 0) {
       $user->setId((int) self::$db->lastInsertId());
   }
   return $user;
   ```

3. Write `authenticate()`: select the row with that email, and use `password_verify()`. Return a *new* `User` built from the row without the password, or `null`. Then write `delete()`.

4. Write `getApplications()` and `getInfo()`. Remember the first line that fetches the connection. `getInfo()` uses a `LEFT JOIN` to count the user's applications even when there are none:

   ```sql
   SELECT User.email, User.accessLevel, COUNT(Application.id) AS applications
   FROM User LEFT JOIN Application ON Application.userId = User.id
   WHERE User.id = :userId
   GROUP BY User.email, User.accessLevel
   ```

   Cast `applications` to `int`, because PDO gives you text.

5. Open `controller/UserController.php` and write `register()`. Read the fields with `self::input()`, check them, save, and answer.

   ```php
   $email = trim(self::input($data, 'email'));
   $password = self::input($data, 'password');
   if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
       self::sendResponse(code: 400, error: 'A valid email address and a password of at least 8 characters are required.');
       return;
   }
   try {
       $user = User::save(new User(email: $email, password: $password));
   } catch (PDOException $e) {
       if ($e->getCode() === '23000') {
           self::sendResponse(code: 409, error: 'An account with that email address already exists.');
           return;
       }
       throw $e;
   }
   self::sendResponse(data: $user, code: 201);
   ```

   `getApplications()` and `getInfo()` begin with `if (self::checkToken($data))` and answer `403` otherwise. You can write them now, but you can only test them after checkpoint 05.

6. Add the three user routes to `index.php`, above the "Route Matching" part:

   ```php
   $router->map('POST', '/user', 'UserController#register', 'user_register');
   $router->map('GET', '/user', 'UserController#getInfo', 'user_info');
   $router->map('GET', '/user/applications', 'UserController#getApplications', 'user_get_applications');
   ```

   Note that the same path can be used by two routes if the methods differ.

7. In Postman, send `User Management > Register`. *Check: `201`, with the new user's `id`, `email` and `accessLevel` of `user`, and no password.* In phpMyAdmin, look at the `User` table: the `password` column holds a long string starting `$2y$`. Send `Register` again. *Check: `409`.* Change the password in the request to `short` and a new email. *Check: `400`.*

## Done when

- [ ] Registering returns `201`, a repeat returns `409`, bad input returns `400`.
- [ ] The password is hashed in the table and never appears in a response.
- [ ] You can say why `getApplications()` fetches the connection itself.
- [ ] You can say what stops `email = "x' OR '1'='1"` from changing the query.

## Previous / Next

Previous: [03 Routing with AltoRouter](../03-routing-with-altorouter/README.md). Next: [05 Authentication](../05-authentication/README.md).
