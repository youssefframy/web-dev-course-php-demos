# Notes: Unit 9 checkpoint 08

Differences from the slides:

- **`checkTodo()`.** The slide sends the whole todo object with `getFormData(todo)`. For a todo with `null` notes (one made in Postman without notes) that sends the text `null`, and the API saves it. The answer sends `id`, `title`, `notes` (or `''`) and `complete`.
- **`registerUser()`.** The slide has `.then(showView('login').then(...))`. That calls `showView` straight away, whatever the API answers, and passes its promise to `then()`, which ignores it. The login page was shown even when registration failed. The answer waits for the response, shows the API's error in the red box (for example 409 when the email is taken), and only then shows the login page. After login it calls `loadTodos`, not `bindHome`: `bindHome` only attaches the form's handler, and the new user would see a home page whose list was never filled in.
- **Adding a todo** reads the response and shows an error (a title of only spaces gets a 400) before reloading the list.
