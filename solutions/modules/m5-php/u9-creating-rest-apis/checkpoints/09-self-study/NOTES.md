# Notes: Unit 9 checkpoint 09

Choices the answer makes where the slides leave it open:

- **`GET /todo/:id`.** `Todo::getById($id, $userId)` has the ownership check in the `WHERE`. A missing id, or one that belongs to someone else, is a 404.
- **`getById()` and `$db`.** `self::$db` is set by the constructors. A static method called before any object exists finds it `null` and fails with "Call to a member function prepare() on null". Both `getById()` methods ask `DBConnect` for the connection first. Students meet this error, which is a good chance to explain why.
- **`PATCH /user`.** It changes only the account the token belongs to. It needs `currentPassword`, even though the token is valid, because a token is enough to read todos but should not be enough to take over an account. A wrong current password is a 403. A user cannot change their own `accessLevel` through it: the handler only reads `email` and `password`. An empty `password` means "keep it", which `User::save()` does with `COALESCE`.
- **`DELETE /user/:id`.** Only the token's own id is allowed (403 otherwise). The foreign keys delete the tokens and todos.
- **Client.** The navbar's Account and Log out links have the class `auth-only` and start hidden. `showView()` shows them unless the view is `login` or `register`. Logging out clears the token even if the API call fails. The edit dialog is a Bootstrap modal in `home.html`. It reloads the list on `hidden.bs.modal`, because replacing the page's HTML while the dialog is closing leaves a grey backdrop on the screen. The dialog holds the todo's `complete` value in a hidden field, so editing a ticked todo keeps it ticked.
- **Extra credit.** The account page asks for the current password, and has a "delete my account" button that asks for confirmation. It does not show the current email address, because the API has no `GET /user`. Adding one is a reasonable extension.
