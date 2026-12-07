# Checkpoint 06: Todo endpoints

## Goal

Add the `/todo` endpoint: list, add, change and delete todos for the logged-in user. Test each one in Postman, and check that one user cannot touch another's todos.

## Concepts

- One endpoint, four methods. `/todo` handles `GET` (list), `POST` (add), `PATCH` (change) and `DELETE` (remove), and the request method decides which branch runs. That is the REST idea: the URL names the **thing**, and the verb says what to do with it.
- **Every branch is protected.** The handler checks the token once, at the top, and returns a `403` before anything else happens. An `if` that returns early reads better than a deep nest of `else` blocks.
- **The user comes from the token, never from the request body.** The handler uses `$requestData['user']`, which came from the validated header. A client cannot say "add this todo for user 7".
- **PATCH needs the id in the body**, with the new `title`, `notes` and `complete`. `complete` may arrive as `1`, `true`, `on`... `filter_var(..., FILTER_VALIDATE_BOOLEAN)` turns all of those into a real boolean.
- **DELETE takes the id from the URL**: `DELETE /todo/3`. It has no body. A todo that is not there, or that belongs to someone else, gives `404 Not Found`. The API does not say which, so it does not reveal that another user's todo exists.
- **Getting one todo** (`GET /todo/3`) is not implemented yet. The handler answers `501`. You build it in the self-study.

## Before you start

You need the authentication endpoints from checkpoint 05. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/05-users-and-auth/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
```

You also need a valid token in your Postman environment. Send `Login` from the `Authentication` collection if `Check Token` says `valid: false`.

## Steps

1. Follow along: in `TodoPal.php`, add the `todo` endpoint below the `token` handler, above the code that calls the endpoint.

   ```php
   $endpoints['todo'] = function (string $requestMethod, array $requestData): void {
       // Every todo route needs a valid token.
       if (!checkToken($requestData)) {
           sendResponse(null, 403, 'Missing, invalid or expired token.');
           return;
       }
       $userId = $requestData['user'];

       if ($requestMethod === 'GET') {
           if ($requestData['dataId'] !== null) {
               sendResponse(null, 501, 'Getting a specific Todo has not yet been implemented.');
           } else {
               $todos = Todo::load(new Todo($userId));
               sendResponse($todos);
           }
       } elseif ($requestMethod === 'POST') {
           $title = trim(input($requestData, 'title'));
           if ($title === '' || strlen($title) > 255) {
               sendResponse(null, 400, 'A title of 1 to 255 characters is required.');
               return;
           }
           $todo = Todo::save(new Todo($userId, $title, input($requestData, 'notes')));
           sendResponse($todo, 201);
       } elseif ($requestMethod === 'PATCH') {
           $id = parseId($requestData['id'] ?? null);
           $title = trim(input($requestData, 'title'));
           if ($id === null || $title === '' || strlen($title) > 255) {
               sendResponse(null, 400, 'A todo id and a title of 1 to 255 characters are required.');
               return;
           }
           $complete = filter_var($requestData['complete'] ?? false, FILTER_VALIDATE_BOOLEAN);
           $todo = Todo::save(new Todo($userId, $title, input($requestData, 'notes'), 0, $complete, $id));
           if ($todo === null) {
               sendResponse(null, 404, 'Todo not found.');
           } else {
               sendResponse($todo);
           }
       } elseif ($requestMethod === 'DELETE') {
           $todoId = parseId($requestData['dataId']);
           if ($todoId === null) {
               sendResponse(null, 400, 'A todo id is required, such as /todo/3.');
               return;
           }
           if (Todo::delete(new Todo(todoUserId: $userId, todoId: $todoId))) {
               sendResponse(true);
           } else {
               sendResponse(null, 404, 'Todo not found.');
           }
       } else {
           sendResponse(null, 405, 'Method not allowed.');
       }
   };
   ```

2. Follow along: test it. Create a collection `Todo`. Every request in it needs the headers `X-Api-Key` set to `{{token}}` and `X-Api-User` set to `{{user}}`. Set them once on the collection's **Headers** (or **Authorization**) if you like, or copy them to each request.

   First, `Add Todo`: `POST {{BASE_URI}}todo`, form-data with `title` and `notes`.

   *Check: `201 Created`, and the new todo with an `id`, `userId`, `title`, `notes` and `complete: false`.*

3. Follow along: add `Get All`: `GET {{BASE_URI}}todo`. *Check: `200`, and `data` is an array with your todo. With no todos it is `[]`.*

4. Follow along: add `Modify Todo`: `PATCH {{BASE_URI}}todo`, form-data with `id` (the id you got back), `title`, `notes` and `complete` set to `1`. *Check: `200`, and the todo with `complete: true`. Send `Get All` to see it saved.*

5. Follow along: add `Delete Todo`: `DELETE {{BASE_URI}}todo/1` (use your id). *Check: `200` and `"data": true`.* Send it again. *Check: `404`, because it is not there any more.*

6. Your turn: add three more todos, and check `Get All` lists them newest first.

7. Your turn: make these fail on purpose.
   - Send `Add Todo` with no `title`. *Check: `400`.*
   - Send `Modify Todo` with an `id` that does not exist. *Check: `404`.*
   - Send `Get All` with a made-up `X-Api-Key`. *Check: `403`.*
   - Send `Get All` after `Logout`. *Check: `403`. Log in again afterwards.*

8. Your turn: check ownership. Register and log in a **second** user: use a different email in `Create User`, then `Login`. (Login overwrites your `user` and `token` variables, so you are now the second user.) Send `Get All`. *Check: an empty list, not the first user's todos.* Send `Modify Todo` and `Delete Todo` using an `id` that belongs to the first user. *Check: `404` for both, and nothing changed.* Log in as the first user again, and check their todos are all still there.

   If you want to see why that works, read `Todo::save()` and `Todo::delete()` in the model. Both have `AND userId = :userId` in the `WHERE` clause.

## Done when

- [ ] You can add, list, change and delete todos from Postman.
- [ ] Without a valid token, every `/todo` request returns `403`.
- [ ] A second user cannot see, change or delete the first user's todos.
- [ ] You can say why the user id is never read from the request body.

## Previous / Next

Previous: [05 Users and authentication](../05-users-and-auth/README.md). Next: [07 The client and CORS](../07-client-and-cors/README.md).
