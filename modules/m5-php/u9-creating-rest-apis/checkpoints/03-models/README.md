# Checkpoint 03: Models

## Goal

Write the three model classes, `User`, `Todo` and `AccessToken`, that read and write the database. You test them from the command line, before any API exists.

## Concepts

- An API is an interface to a **model**: the classes that know how the data is stored and what the rules are. We write the model first, so that the API in the next checkpoints only has to call it.
- As in Unit 8's cart, each model uses the `DBConnect` Singleton. Here the database work is done by `static` methods that **receive an object**, such as `User::save($user)` and `Todo::delete($todo)`. The instance only carries the values. This is a common alternative to putting the methods on the instance, and it fits an API well: a request arrives, you build an object from it, and you pass it to the model.
- **`save()` is an upsert.** One method either inserts or updates. The `id` decides: `0` means the object has never been saved. After an insert, `lastInsertId()` gives the new row its id.
- **Passwords are hashed**, never stored. `password_hash()` makes a one-way hash with a random salt, and `password_verify()` checks a typed password against it. `User::jsonSerialize()` leaves the password out, so it can never be sent to a client by accident. On an update, an empty password means "keep the stored one": the SQL `COALESCE(:password, password)` uses the first value that is not `NULL`.
- **`JsonSerializable`** lets an object say how it becomes JSON. `json_encode($user)` then calls `jsonSerialize()`. Sending the objects straight to `sendResponse()` in the next checkpoints relies on this.
- **Promoted properties.** `Todo`'s constructor has `public int $todoUserId` in its parameter list. Putting a visibility keyword in front of a parameter declares the property and assigns it, in one go. Callers can also use **named arguments**: `new Todo(todoUserId: 4, todoId: 9)` fills in only the two they have and leaves the rest at their defaults. That is useful here, since a Todo is created with different things known: only a user (to list todos), or a user, title and notes (to add one), or a user and id (to delete one).
- **`PDO::FETCH_FUNC`** passes each row's columns to a function. `fn(...$fields) => new Todo(...$fields)` turns every row into a `Todo`. The columns must be selected in the order the constructor expects them.
- **Ownership is checked in SQL.** `UPDATE Todo ... WHERE id = :id AND userId = :userId` can only change a todo that belongs to that user. If it matches no row, `save()` returns `null`, and the API will answer "not found". `DBConnect` asks MariaDB to count rows that *matched*, not only rows that *changed*, so saving a todo with the same values is not mistaken for "not found".
- **Tokens.** `AccessToken` makes a random token with `random_bytes()`, which is secure, unlike `rand()`. `verify()` asks the database whether the user has that token, and whether it is under an hour old (`birth > NOW() - INTERVAL 1 HOUR`). Letting the database work out the age avoids PHP and MariaDB disagreeing about the time zone.

## Before you start

You need the project from checkpoint 02: the database, `api/.env`, and the starter files. If you skipped it, run `./sql reset todopal`, create `api/.env` as in checkpoint 02, and you are ready. The models are the starter's skeletons, so there is nothing else to copy.

## Steps

1. Follow along: open `api/com/icemalta/todopal/model/User.php`. Above the getters, inside the class, add the properties, the constructor and `jsonSerialize()`.

   ```php
       private static $db;
       private int $id;
       private $email;
       private $password;
       private $accessLevel = 'user';

       public function __construct(string $email, string $password, ?string $accessLevel = 'user', ?int $id = 0)
       {
           $this->email = $email;
           $this->password = $password;
           $this->accessLevel = $accessLevel ?? 'user';
           $this->id = $id ?? 0;
           self::$db = DBConnect::getInstance()->getConnection();
       }

       // The password is deliberately left out: it must never be sent to a client.
       public function jsonSerialize(): array
       {
           return [
               'id' => $this->id,
               'email' => $this->email,
               'accessLevel' => $this->accessLevel
           ];
       }
   ```

2. Follow along: add `save()` below it.

   ```php
       public static function save(User $user): User
       {
           if ($user->getId() === 0) {
               // Insert
               $sql = 'INSERT INTO User(email, password, accessLevel) VALUES (:email, :password, :accessLevel)';
               $sth = self::$db->prepare($sql);
               $sth->bindValue('password', password_hash($user->password, PASSWORD_DEFAULT));
           } else {
               // Update. An empty password means "keep the one already stored" (COALESCE picks the first non-null value).
               $sql = 'UPDATE User SET email = :email, password = COALESCE(:password, password), accessLevel = :accessLevel WHERE id = :id';
               $sth = self::$db->prepare($sql);
               $sth->bindValue('id', $user->getId());
               $sth->bindValue('password', $user->password === '' ? null : password_hash($user->password, PASSWORD_DEFAULT));
           }
           $sth->bindValue('email', $user->getEmail());
           $sth->bindValue('accessLevel', $user->accessLevel);
           $sth->execute();

           if ($user->getId() === 0) {
               $user->setId(self::$db->lastInsertId());
           }
           return $user;
       }
   ```

3. Follow along: add `authenticate()`, which finds the user by email and checks the password. It returns a `User` without a password, or `null`.

   ```php
       public static function authenticate(User $user): ?User
       {
           $sql = 'SELECT * FROM User WHERE email = :email';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('email', $user->email);
           $sth->execute();
           $result = $sth->fetch(PDO::FETCH_OBJ);

           if ($result && password_verify($user->password, $result->password)) {
               // The returned user has no password: it has been checked, and is not needed again.
               return new User(
                   $result->email,
                   '',
                   $result->accessLevel,
                   $result->id
               );
           }
           return null;
       }
   ```

4. Follow along: add `delete()`.

   ```php
       public static function delete(User $user): bool
       {
           $sql = 'DELETE FROM User WHERE id = :id';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('id', $user->getId());
           $sth->execute();
           return $sth->rowCount() > 0;
       }
   ```

5. Follow along: in `Todo.php`, above the getters, add the properties, constructor and `jsonSerialize()`. We list the fields ourselves so that the promoted properties `todoUserId` and `todoId` are not sent as extra JSON fields.

   ```php
       private static $db;
       private int|string $id = 0;
       private int $userId;
       private ?string $title;
       private int|string $birth = 0;
       private bool $complete = false;
       private ?string $notes;

       public function __construct(public int $todoUserId, ?string $title = null, ?string $notes = null, int|string $birth = 0, ?bool $complete = false, public int|string $todoId = 0)
       {
           $this->userId = $todoUserId;
           $this->title = $title;
           $this->birth = $birth;
           $this->complete = $complete ?? false;
           $this->notes = $notes;
           $this->id = $todoId;
           self::$db = DBConnect::getInstance()->getConnection();
       }

       // Listing the fields ourselves keeps the promoted properties (todoUserId, todoId) out of the JSON.
       public function jsonSerialize(): array
       {
           return [
               'id' => (int) $this->id,
               'userId' => $this->userId,
               'title' => $this->title,
               'birth' => $this->birth,
               'complete' => $this->complete,
               'notes' => $this->notes
           ];
       }
   ```

6. Follow along: add `save()`, `load()` and `delete()`.

   ```php
       // Returns null when an update matched no todo belonging to this user.
       public static function save(Todo $todo): ?Todo
       {
           if ($todo->getId() === 0) {
               // Insert
               $sql = 'INSERT INTO Todo(userId, title, notes) VALUES (:userId, :title, :notes)';
               $sth = self::$db->prepare($sql);
               $sth->bindValue('userId', $todo->getUserId());
           } else {
               // Update. The userId in the WHERE clause stops one user changing another user's todo.
               $sql = 'UPDATE Todo SET title = :title, complete = :complete, notes = :notes WHERE id = :id AND userId = :userId';
               $sth = self::$db->prepare($sql);
               $sth->bindValue('id', $todo->getId());
               $sth->bindValue('userId', $todo->getUserId());
               $sth->bindValue('complete', $todo->isComplete(), PDO::PARAM_INT);
           }
           $sth->bindValue('title', $todo->getTitle());
           $sth->bindValue('notes', $todo->getNotes());
           $sth->execute();

           if ($sth->rowCount() === 0) {
               return null;
           }
           if ($todo->getId() === 0) {
               $todo->setId(self::$db->lastInsertId());
           }
           return $todo;
       }
   ```

   ```php
       public static function load(Todo $todo): array
       {
           $sql = 'SELECT userId, title, notes, birth, complete, id FROM Todo WHERE userId = :userId ORDER BY birth DESC, id DESC';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('userId', $todo->getUserId());
           $sth->execute();
           return $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Todo(...$fields));
       }
   ```

   ```php
       public static function delete(Todo $todo): bool
       {
           $sql = 'DELETE FROM Todo WHERE id = :id AND userId = :userId';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('id', $todo->getId());
           $sth->bindValue('userId', $todo->getUserId());
           $sth->execute();
           return $sth->rowCount() > 0;
       }
   ```

7. Follow along: in `AccessToken.php`, above the getters, add the properties, constructor and `jsonSerialize()`.

   ```php
       private static $db;
       private int $userId;
       private string $token;

       public function __construct(int $userId, ?string $token = null)
       {
           $this->userId = $userId;
           $this->token = $token ?? str_replace("=", "", base64_encode(random_bytes(160 / 8)));
           self::$db = DBConnect::getInstance()->getConnection();
       }

       public function jsonSerialize(): array
       {
           return [
               'token' => $this->token
           ];
       }
   ```

8. Follow along: add `save()`, `verify()` and `delete()`. `delete()` removes all of a user's tokens. We will call it to log out.

   ```php
       public static function save(AccessToken $accessToken): AccessToken
       {
           $sql = 'INSERT INTO AccessToken(userId, token) VALUES (:userId, :token)';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('userId', $accessToken->getUserId());
           $sth->bindValue('token', $accessToken->getToken());
           $sth->execute();
           return $accessToken;
       }
   ```

   ```php
       // A token is valid for one hour. The age is worked out by the database, which also stamped the token,
       // so PHP and MariaDB cannot disagree about the time zone.
       public static function verify(AccessToken $accessToken): bool
       {
           $sql = 'SELECT COUNT(*) FROM AccessToken
                   WHERE userId = :userId AND token = :token AND birth > NOW() - INTERVAL 1 HOUR';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('userId', $accessToken->getUserId());
           $sth->bindValue('token', $accessToken->getToken());
           $sth->execute();
           return $sth->fetchColumn() > 0;
       }
   ```

   ```php
       public static function delete(AccessToken $accessToken): bool
       {
           $sql = 'DELETE FROM AccessToken WHERE userId = :userId';
           $sth = self::$db->prepare($sql);
           $sth->bindValue('userId', $accessToken->getUserId());
           $sth->execute();
           return $sth->rowCount() > 0;
       }
   ```

9. Follow along: test everything without a web server. In `api/`, create `scratch.php`:

   ```php
   <?php
   require 'com/icemalta/todopal/model/User.php';
   require 'com/icemalta/todopal/model/AccessToken.php';
   require 'com/icemalta/todopal/model/Todo.php';

   use com\icemalta\todopal\model\{User, AccessToken, Todo};

   $email = 'scratch' . time() . '@example.com';

   $user = User::save(new User($email, 'password1'));
   echo "Saved user: " . json_encode($user) . "\n";
   echo 'Right password: ' . json_encode(User::authenticate(new User($email, 'password1'))) . "\n";
   echo 'Wrong password: ' . json_encode(User::authenticate(new User($email, 'nope'))) . "\n";

   $token = AccessToken::save(new AccessToken($user->getId()));
   echo 'Token valid? ' . var_export(AccessToken::verify($token), true) . "\n";
   echo 'Made-up token valid? ' . var_export(AccessToken::verify(new AccessToken($user->getId(), 'made-up')), true) . "\n";

   $todo = Todo::save(new Todo($user->getId(), 'Buy milk', 'Organic'));
   echo 'Saved todo: ' . json_encode($todo) . "\n";
   $todo = Todo::save(new Todo($user->getId(), 'Buy oat milk', 'Barista', 0, true, $todo->getId()));
   echo 'Updated todo: ' . json_encode($todo) . "\n";
   echo 'Loaded: ' . json_encode(Todo::load(new Todo($user->getId()))) . "\n";
   $other = new Todo($user->getId() + 1, 'Hacked', null, 0, false, $todo->getId());
   echo 'Another user can update it? ' . var_export(Todo::save($other) !== null, true) . "\n";
   echo 'Deleted todo: ' . var_export(Todo::delete($todo), true) . "\n";
   echo 'Deleted user: ' . var_export(User::delete($user), true) . "\n";
   ```

   Run it from the `api` folder:

   ```sh
   php scratch.php
   ```

   *Check: you see these lines, with different ids and times.*

   ```text
   Saved user: {"id":1,"email":"scratch1796661577@example.com","accessLevel":"user"}
   Right password: {"id":1,"email":"scratch1796661577@example.com","accessLevel":"user"}
   Wrong password: null
   Token valid? true
   Made-up token valid? false
   Saved todo: {"id":1,"userId":1,"title":"Buy milk","birth":0,"complete":false,"notes":"Organic"}
   Updated todo: {"id":1,"userId":1,"title":"Buy oat milk","birth":0,"complete":true,"notes":"Barista"}
   Loaded: [{"id":1,"userId":1,"title":"Buy oat milk","birth":"2026-12-07 16:39:38","complete":true,"notes":"Barista"}]
   Another user can update it? false
   Deleted todo: true
   Deleted user: true
   ```

   Notice that the password never appears. `birth` is `0` on a todo you have just saved, because the database fills it in, and `load()` is what reads it back.

10. Your turn: change `scratch.php` so that it saves a second todo, and check that `Todo::load()` lists the newest first. Then try to make the model fail. For example, save two users with the same email. *Check: PHP throws a `PDOException` that mentions `Duplicate entry`. In checkpoint 05 the API will catch this and answer 409.*

11. Delete `scratch.php`.

## Done when

- [ ] All three models are written, and `php scratch.php` printed the lines above.
- [ ] You can say why `User::jsonSerialize()` has no password.
- [ ] You can explain what `WHERE id = :id AND userId = :userId` protects against.
- [ ] You can say what a promoted property is.
- [ ] `scratch.php` is deleted.

## Previous / Next

Previous: [02 Project setup](../02-project-setup/README.md). Next: [04 The API handler](../04-api-handler/README.md).
