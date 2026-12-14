# Checkpoint 09: Self-study

## Goal

Finish TodoPal without step-by-step instructions: three more API endpoints, three more client features, and an extra credit account page.

## Concepts

Nothing new, except for the points below. You need:

- the models and `TodoPal.php` from checkpoints 03 to 06, and the client from 07 and 08
- the idea of **ownership**: a user may only see, change and delete their own things. The user always comes from the validated token, never from the request body or URL.
- **A trap in the static-method pattern.** Our model's methods use `self::$db`, and only a **constructor** sets it. A static method such as `getById()` is called when no object exists yet, so `self::$db` is `null`, and you get `Call to a member function prepare() on null`. Ask for the connection at the start of such a method: `self::$db = DBConnect::getInstance()->getConnection();`.
- **Changing credentials is more sensitive than changing a todo.** Someone who finds a logged-in browser must not be able to take over the account. So changing the email or password should need the **current password** as well, even though the user has a valid token.
- Bootstrap's modal dialogs (for the edit form) are opened with `bootstrap.Modal.getOrCreateInstance(element).show()`. If you replace the page's HTML while a dialog is closing, its grey backdrop can be left behind. Wait for the `hidden.bs.modal` event before reloading the list.

## Before you start

You need the finished client and API from checkpoint 08. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/08-client-todos-register/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
```

Keep both servers running. Work in Postman first for each API endpoint, then in the browser.

## Steps

### The API

1. Retrieve one todo: `GET /todo/:id`.
   - Add `Todo::getById(int $id, int $userId): ?Todo`, with a prepared statement.
   - In the `todo` handler, replace the `501` for a request with an id. Answer `200` with the todo, `404` if it is not there or is not the user's, and `400` if the id is not a positive whole number.
   - *Check in Postman: your own todo returns `200`. A second user asking for it gets `404`. `/todo/abc` gives `400`.*

2. Update an account: `PATCH /user`.
   - It needs a valid token and changes only the user the token belongs to.
   - It takes `currentPassword` (required), and `email`, `password` or both. Leave out what should not change.
   - Add `User::getById(int $id): ?User`. `User::save()` already updates when the user has an id, and keeps the stored password when the password is empty.
   - Answer `403` if the token is bad or the current password is wrong, `400` for an invalid email, a password under 8 characters, or nothing to change, `409` if the new email belongs to someone else, and `200` with the user otherwise.
   - *Check in Postman: change the email, then log in with the new one. Change the password, and check the old one now gets `401`. Try it with a wrong `currentPassword`.*

3. Delete an account: `DELETE /user/:id`.
   - It needs a valid token. The id must be the token's own user. Anyone else gets `403`.
   - The foreign keys remove the user's tokens and todos with them (look at the `ON DELETE CASCADE` you saw in checkpoint 02).
   - *Check in Postman: delete a test account. Its token no longer works, and its todos are gone from the database.*

### The client

4. Log out. Add a "Log out" link to the navbar in `index.html`. It calls `POST /logout`, removes `todopal_token` and `todopal_user` from `localStorage` whether or not the call worked, and shows the login page. Hide the link while the login and register pages are showing. (`showView()` is a good place to do that.)

5. Edit a todo. Add an edit button next to the delete button. It opens a dialog (a Bootstrap modal in `home.html`) with the title and notes filled in. Saving sends a `PATCH` and reloads the list. A todo that was ticked must stay ticked.

6. Show the single-todo endpoint in use, however you like. For example, when the edit dialog opens, fetch the todo with `GET /todo/:id` instead of reading it from the `todos` array.

7. Commit your work when you are done (see [How to submit](../../../../../README.md#how-to-submit)).

### Extra credit: an account page

Add an "Account" link and page (`includes/account.html`) where a signed-in user can change their email address and password, and delete their account.

- Ask for the current password, and show the API's error in the red box if it is wrong.
- Deleting asks "are you sure?", then calls `DELETE /user/:id`, clears the token and shows the login page.

## Done when

- [ ] `GET /todo/:id`, `PATCH /user` and `DELETE /user/:id` work in Postman, and refuse a user who is not allowed.
- [ ] Log out and editing a todo work in the client, and a logged-out client shows only the login page.
- [ ] Nobody can see, change or delete another user's data through any endpoint.
- [ ] Your work is committed and pushed.
- [ ] Extra credit: you can change your email and password, and delete your account, from the client.

## Previous / Next

Previous: [08 Client: todos and registration](../08-client-todos-register/README.md). Next: [Unit 10, PHP and Friends](../../../u10-php-and-friends/README.md).
