# Checkpoint 01: REST concepts

## Goal

Understand what an API and a REST API are, how HTTP verbs and status codes describe what a request does, how tokens prove who you are, and why browsers block some requests until the server allows them (CORS). You then decide the endpoints for TodoPal. You write no code in this checkpoint.

## Concepts

- An **API** (Application Programming Interface) is a way for one program to use another. A user interface is made for people. An API is made for programs.
- Modern web apps are split in two. A **server** keeps the data and rules (for us: PHP and MariaDB). A **client** shows pages and talks to the server (for us: HTML, CSS and JavaScript). The server exposes an API. Because they only talk through that API, you can replace the client, or add a second one such as a phone app, without touching the server.
- **REST** is a style for these APIs, and it is how the web already works. Every request is **stateless**: the server remembers nothing between requests, so each request has to carry everything the server needs, including who you are.
- A REST request has three parts you choose:
  1. A **verb**, which says what to do.
  2. An **endpoint**, a URL that names the thing, such as `/todo` or `/todo/3`.
  3. Some **data**, in the URL, headers or body.
  
  The server answers with a **status code** and, usually, **JSON**.
- The verbs we use:

  | Verb | Meaning | Safe | Idempotent |
  |---|---|---|---|
  | GET | read | yes | yes |
  | POST | create | no | no |
  | PATCH | change part of something | no | no, in general |
  | PUT | replace something | no | yes |
  | DELETE | remove | no | yes |
  | OPTIONS | ask what is allowed | yes | yes |

  *Safe* means it does not change anything on the server. *Idempotent* means that doing it twice leaves the server in the same state as doing it once. Posting twice creates two todos, so POST is not idempotent. Deleting twice still leaves no todo. (The second delete should get a 404, because there is nothing left to find, but the state is the same.)
- Status codes are grouped by their first digit: 2xx worked, 3xx redirect, 4xx the client got it wrong, 5xx the server got it wrong. The ones you will use: 200 OK, 201 Created, 204 No Content, 400 Bad Request, 401 Unauthorized, 403 Forbidden, 404 Not Found, 405 Method Not Allowed, 409 Conflict, 500 Internal Server Error, 501 Not Implemented.
- **Tokens.** Sending your password with every request would be risky. Instead the client logs in once and receives a random **token**. It sends the token (and its user id) with each later request. The server looks the token up. Tokens expire, so a stolen one stops working. Ours last one hour.
- **Same-origin policy and CORS.** An origin is the protocol, host and port together. A page on `http://localhost:8001` may freely call `http://localhost:8001/anything`, but a call to `http://localhost:8000` is a different origin, and the browser blocks it unless the server says it is allowed. The server says so with `Access-Control-Allow-*` headers. This is called Cross-Origin Resource Sharing (CORS).
- For some requests (any method other than GET, POST or HEAD, or any custom header) the browser first sends a **pre-flight** request: an `OPTIONS` request that asks "may I send this?". Only if the answer allows it does it send the real request. Our API will be on port 8000 and our client on 8001, so we will meet this.

## The TodoPal API

TodoPal lets people register, log in, and keep a list of todos with notes that they can tick off or delete. We will build this API, and then a client for it. Our API will be at `http://localhost:8000/todopal/api/`.

| Verb | Endpoint | Does |
|---|---|---|
| GET | `/todo` | Get all of the user's todos |
| GET | `/todo/:id` | Get one todo |
| GET | `/token` | Check that a token is still valid |
| POST | `/login` | Log in. Returns a token |
| POST | `/logout` | Log out. Deletes the user's tokens |
| POST | `/user` | Register a new account |
| POST | `/todo` | Add a todo |
| PATCH | `/user` | Change an account |
| PATCH | `/todo` | Change a todo (including ticking it complete) |
| DELETE | `/user/:id` | Delete an account |
| DELETE | `/todo/:id` | Delete a todo |
| OPTIONS | any | Pre-flight requests for CORS |

## Steps

1. Create a file called `answers.md` in this checkpoint's folder. Answer each question below in a sentence or two.

2. A client wants to do each of these. Give the verb, the endpoint, and the status code of a successful answer.
   - Show a user's todos.
   - Add a todo.
   - Tick a todo as complete.
   - Delete todo number 7.
   - Log in.

3. Which of GET, POST, PATCH and DELETE are safe? Which are idempotent? Explain why `DELETE /todo/7` is idempotent, even though the second call gets a different status code.

4. Choose the best status code for each situation.
   - Someone logs in with the wrong password.
   - A valid token is sent, but it belongs to a different user than the todo.
   - A client posts a todo with no title.
   - A client asks for `/todopal/api/banana`.
   - Someone registers with an email address that already has an account.
   - The database server is switched off.
   - A client sends `PUT /todo`, which the API does not offer.

5. The client is served from `http://localhost:8001`. Say whether each of these is the same origin, and why.
   - `http://localhost:8001/about`
   - `http://localhost:8000/todopal/api/todo`
   - `https://localhost:8001/`
   - `http://127.0.0.1:8001/`

6. The client will send the header `X-Api-Key` with a `GET` request to a different origin. Explain what the browser does before the real request, and what the server must answer.

7. Why do we send a token with each request, instead of the email and password? Where could the client keep the token, and what happens when it expires?

*Check: compare your answers with the reference in [`solutions/`](../../../../../solutions/modules/m5-php/u9-creating-rest-apis/checkpoints/01-rest-concepts/answers.md). Different wording is fine. A different status code needs a reason.*

## Done when

- [ ] You can explain what makes a request RESTful: verb, endpoint, data, status code.
- [ ] You can say what safe and idempotent mean, and give an example of each.
- [ ] You can say what an origin is, and when a pre-flight request happens.
- [ ] `answers.md` is complete.

## Previous / Next

Previous: [Unit 8 Working with Databases](../../../u8-working-with-databases/README.md). Next: [02 Project setup](../02-project-setup/README.md).
