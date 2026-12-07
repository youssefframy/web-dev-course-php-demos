# Checkpoint 01: reference answers

The numbers follow the questions in steps 8 to 13 of the README, starting at 8.

8. **Verb, endpoint, success status**

   | Action | Verb | Endpoint | Status |
   |---|---|---|---|
   | Show a user's todos | GET | `/todo` | 200 |
   | Add a todo | POST | `/todo` | 201 Created |
   | Tick a todo as complete | PATCH | `/todo` (the id and `complete` go in the body) | 200 |
   | Delete todo 7 | DELETE | `/todo/7` | 200 (204 No Content is also correct if there is no body) |
   | Log in | POST | `/login` | 200, with a token in the body |

   Login is a POST, not a GET, because it sends a password, which should not be in a URL, and because it creates something (a token).

9. **Safe and idempotent.** GET is safe and idempotent. POST is neither: two posts create two todos. PATCH changes data, so it is not safe, and it is not guaranteed to be idempotent (a PATCH that says "add 1 to the counter" is not), although ours, which sets values, is in practice. DELETE is not safe but is idempotent. After `DELETE /todo/7` the todo is gone, and doing it again leaves the server in the same state: still no todo 7. The status differs (the second call is a 404) but the effect on the server does not.

10. **Status codes**
    - Wrong password: 401 Unauthorized (the client has not proved who it is).
    - Valid token, but someone else's todo: 403 Forbidden, because we know who they are and they are not allowed. Our API answers 404 for this, so it does not reveal that the todo exists. Either is defensible, if you give the reason.
    - Todo with no title: 400 Bad Request.
    - `/todopal/api/banana`: 404 Not Found.
    - Email already registered: 409 Conflict.
    - Database switched off: 500 Internal Server Error.
    - `PUT /todo`: 405 Method Not Allowed.

11. **Same origin?**
    - `http://localhost:8001/about`: yes. Only the path differs.
    - `http://localhost:8000/todopal/api/todo`: no. The port differs.
    - `https://localhost:8001/`: no. The protocol differs.
    - `http://127.0.0.1:8001/`: no. The host differs, even though it is the same computer. The browser compares the text.

12. **Pre-flight.** In demo 6 the plain `GET` needed no pre-flight, but the `PATCH` with an `X-Api-Key` header did: a method other than GET, POST or HEAD, or a custom header, makes the request one the browser considers dangerous across origins. So before the real request it sends an `OPTIONS` request to the same URL, with `Access-Control-Request-Method` and `Access-Control-Request-Headers` saying what it wants to do. The server must answer with `Access-Control-Allow-Origin` (the client's origin), `Access-Control-Allow-Methods` (including PATCH) and `Access-Control-Allow-Headers` (including `X-Api-Key`). If it does, the browser sends the real request. If not, it stops, and the page sees a CORS error.

13. **Tokens.** The server is stateless, so every request has to prove who sent it. Sending the password every time spreads it across many requests, and the client would have to keep it. A token is random, can be thrown away on logout, and expires, so a stolen one is only useful for a short time. The client can keep it in `localStorage` (the course client does) or in memory. When it expires the server answers that it is not valid, and the client shows the login page again so the user can get a new one.
