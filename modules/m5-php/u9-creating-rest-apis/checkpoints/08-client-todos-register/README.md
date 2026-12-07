# Checkpoint 08: Client: todos and registration

## Goal

Finish the client: tick todos as complete, delete them, and let a new user register.

## Concepts

- **Ticking a todo is a `PATCH`.** The checkbox has its own event, `onclick`, and the handler sends the todo's id, title, notes and new `complete` value to `PATCH /todo`. A `PATCH` is not a "simple" request, so the browser sends a pre-flight `OPTIONS` first, and the `Access-Control-Allow-Methods` header you wrote in the last checkpoint is what lets it through.
- **Deleting is a `DELETE`** to `/todo/<id>`, and it has no body.
- The list on the page is built from the array `todos`. The buttons only know their position in the array (`arrId`), so the handlers look the todo up from it.
- **Why we send named fields.** `getFormData(todo)` would send everything in the object. A todo whose notes are `null` would then send the text `"null"`, which the API would store as the notes. We send only the four fields the API reads, and turn a missing note into `''`.
- **Registration** is a `POST` to `/user`. If it works, the client shows the login page, and when the user logs in, `loadTodos` shows their (empty) list. If the API refuses (for example `409`, email taken), the client shows the error in the red box.
- Every action goes through `checkAndRedirect()` first. If the token expired while the page was open, the user gets the login form, and after logging in the action they wanted is carried out.

## Before you start

You need the client from checkpoint 07. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/07-client-and-cors/todopal/. modules/m5-php/u9-creating-rest-apis/todopal/
```

Keep both servers running: the API on port 8000 and the client on 8001.

## Steps

1. Follow along: add `deleteTodo()` and `checkTodo()` to the end of `client/js/todopal.js`.

   ```js
   function deleteTodo(localTodoId) {
       const todo = todos[localTodoId];
       checkAndRedirect('home', () => {
           fetch(`${BASE_URI}todo/${todo.id}`, {
               mode: 'cors',
               method: 'DELETE',
               headers: authHeaders()
           })
               .then(loadTodos)
               .catch(err => console.error(err));
       });
   }

   function checkTodo(evt, localTodoId) {
       const todo = todos[localTodoId];
       todo.complete = evt.target.checked;
       checkAndRedirect('home', () => {
           fetch(`${BASE_URI}todo`, {
               mode: 'cors',
               method: 'PATCH',
               headers: authHeaders(),
               // Send only the fields the API needs. A null note would otherwise be sent as the text "null".
               body: getFormData({
                   id: todo.id,
                   title: todo.title,
                   notes: todo.notes ?? '',
                   complete: todo.complete
               })
           })
               .then(loadTodos)
               .catch(err => console.error(err));
       });
   }
   ```

   *Check: reload. Delete a todo with the red button: it disappears. Tick another: the title is crossed through. Reload the page: it is still ticked, because it was saved. Untick it.*

2. Follow along: open the Network tab and tick a todo. *Check: you see an `OPTIONS` request to `todo` (`204`), then a `PATCH` (`200`). Click the `PATCH` and look at the Payload: it has `id`, `title`, `notes` and `complete`.*

3. Follow along: add `registerUser()`, also at the end of the file. The login page's "No Account? Create One!" link already calls it.

   ```js
   function registerUser() {
       showView('register').then(() => {
           document.getElementById('registerForm').addEventListener('submit', (evt) => {
               evt.preventDefault();
               fetch(`${BASE_URI}user`, {
                   mode: 'cors',
                   method: 'POST',
                   body: new FormData(document.getElementById('registerForm'))
               })
                   .then(res => res.json())
                   .then(res => {
                       if (res.error) {
                           showAlert(res.error);
                           return;
                       }
                       hideAlert();
                       showView('login').then(() => bindLogin('home', loadTodos));
                   })
                   .catch(err => console.error(err));
           });
       });
   }
   ```

   *Check: click the link, and register a new email address with a password of at least 8 characters. You are taken to the login page. Log in with the new account: you see "You have no todos yet!". Add one.*

4. Your turn: check the error cases in the browser.
   - Register with an email that is already taken. *Check: the red box says the email already exists.*
   - Register with a 3-character password. *Check: the red box shows the `400` message.*
   - Sign in with a wrong password. *Check: the red box says `Login failed.`, and it disappears after a good login.*

5. Your turn: expire the token while the page is open. In Postman, send `Logout` for the user you are signed in as (use `Login` first if needed, so `{{token}}` is that user's token). Back in the browser, tick a todo without reloading. *Check: the login page appears. Log in, and the tick you asked for is saved: you land on the home page with the todo ticked.*

6. Your turn: find the three places where the client already refuses to trust what the API returns: `res.data ?? []` in `loadTodos()`, the `if (res.error)` checks, and `escapeHtml()`. Say what would go wrong in each if it were missing.

7. Remember to commit your work (see [How to submit](../../../../../README.md#how-to-submit)). Your `.env` file stays out of the commit.

## Done when

- [ ] You can tick, untick and delete todos, and they stay that way after a reload.
- [ ] You can register a new account in the client and log in with it.
- [ ] You saw the `OPTIONS` pre-flight followed by the `PATCH` in the Network tab.
- [ ] You can explain why the client sends only four named fields on `PATCH`.

## Previous / Next

Previous: [07 The client and CORS](../07-client-and-cors/README.md). Next: [09 Self-study](../09-self-study/README.md).
