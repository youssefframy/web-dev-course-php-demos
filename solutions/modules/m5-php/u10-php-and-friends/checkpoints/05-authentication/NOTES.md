# Notes: Unit 10 checkpoint 05

Differences from the slides:

- **Token source.** See checkpoint 03: the user and token come from the headers only.
- **Login.** The slides answer a failed login with `401`. So does the answer, with the same message for an unknown email and a wrong password.
- **Logout and verify.** Logout answers `403` if the token is not valid, so an unauthenticated request cannot delete anyone's tokens. `GET /token` answers `200` with `valid` true or false, which is what the client's `checkToken()` reads. The slides' response also echoes the token back, which tells the caller nothing it did not send, so the answer leaves it out.
- **`AccessToken`** is given to students. Its `verify()` lets the database compare the age (`birth > NOW() - INTERVAL 1 HOUR`) so PHP and MariaDB cannot disagree about time zones, as in Unit 9. `random_bytes(20)` is used, and the `=` padding is removed.
- **One token per user is not enforced.** Several logins give several rows, and logout deletes all of them. Old rows are not cleaned up. A real system would remove expired tokens on a schedule.
