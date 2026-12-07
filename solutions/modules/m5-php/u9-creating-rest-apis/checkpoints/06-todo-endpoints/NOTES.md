# Notes: Unit 9 checkpoint 06

Differences from the slides:

- **Structure.** The slide nests every branch inside `if (checkToken(...))`. The answer returns the 403 first, then the method branches are flat.
- **Input.** `title` is required (1 to 255 characters), and a missing `notes` is stored as `''`. PATCH needs a valid `id` and a title. The slide reads each field directly, so missing fields were warnings, and a `PATCH` with an unknown id answered 200 with a todo that was never saved.
- **Ownership.** The slide's `Todo::save()` and `Todo::delete()` use only the todo's id, so user B could change or delete user A's todos by sending A's id with B's own valid token. The answer adds `AND userId = :userId` in the model, and the handler answers `404` when nothing matched, so it does not reveal whether the id exists.
- **Responses.** `DELETE` answers `200` with `"data": true` when it deleted something, and `404` otherwise, as the REST verbs slide says a second delete should. The slide always answers 200.
- **`birth`.** As in the slides, the todo returned by `POST` and `PATCH` has `birth` set to `0`. The database fills it in, and only `Todo::load()` reads it back. The client does not use it.
- **Specific todo.** `GET /todo/:id` is a 501 in this checkpoint, as in the slides. The 09 answer implements it.
