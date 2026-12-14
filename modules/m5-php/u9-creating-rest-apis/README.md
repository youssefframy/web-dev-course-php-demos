# Unit 9: Creating REST APIs

In this unit you build TodoPal, a to-do list app, as two separate programs. A PHP **REST API** keeps the data in MariaDB and answers requests with JSON. A **client** written in HTML, CSS and JavaScript uses the API from the browser. You design the endpoints, write the models and the handler, protect the routes with tokens, test everything in Postman, allow the browser to call the API (CORS), and then build the client.

## What you need

The dev container from the earlier units, with the database running, and [Postman](https://www.postman.com/downloads/) on your computer. Check the PHP side in a terminal:

```sh
php -m | grep pdo_mysql
```

It should print `pdo_mysql`. Then create the unit's database. Run this in the repository root:

```sh
./sql reset todopal
```

*Check: it prints `todopal now matches the reference state after m5u9.` In phpMyAdmin at <http://localhost:8080> there is a `todopal` database with the tables `User`, `AccessToken` and `Todo`.*

Loading it again later deletes every user and todo you made.

## A first demo

Before the checkpoints, try the [first API demo](demo/README.md): one PHP file, one web page and a three-row database. It takes five minutes and shows the whole idea working.

## How to run it

Checkpoint 01 uses a few single-file demos in a `demos/` folder, started with `php -S localhost:8000` inside it. From checkpoint 02 you work on TodoPal.

TodoPal is two programs, so it needs two servers, in two terminals. Both live in the unit's [`todopal/`](todopal) folder, which is the starter project.

```sh
# Terminal 1: the API
cd modules/m5-php/u9-creating-rest-apis/todopal/api
php -S localhost:8000 index.php

# Terminal 2: the client (from checkpoint 07)
cd modules/m5-php/u9-creating-rest-apis/todopal/client
php -S localhost:8001
```

The API is then at <http://localhost:8000/todopal/api/> and the client at <http://localhost:8001>. The last word of the first command is a router script: it makes the server run `index.php` for every URL, which is what a real web server's rewrite rules would do. Errors from your PHP appear in the terminal that runs the API.

The database host is `db` in the dev container and `127.0.0.1` on your own machine. You set it in `todopal/api/.env`, which you create in checkpoint 02 and which Git ignores. The slides use `mariadb`, and a Docker setup with nginx that serves both programs. This course uses PHP's built-in server instead, so you have nothing to install.

## Checkpoints

| No. | Title | Outcome |
|---|---|---|
| 01 | [REST concepts and small demos](checkpoints/01-rest-concepts/README.md) | Five tiny PHP demos (JSON, verbs, status codes, token headers, CORS) and a few questions |
| 02 | [Project setup](checkpoints/02-project-setup/README.md) | The database, `.env`, a running API server, and a Postman workspace |
| 03 | [Models](checkpoints/03-models/README.md) | `User`, `Todo` and `AccessToken`, tested from the command line |
| 04 | [The API handler](checkpoints/04-api-handler/README.md) | The front controller: responses, request data, endpoints, status codes |
| 05 | [Users and authentication](checkpoints/05-users-and-auth/README.md) | Register, log in, log out, and token checking |
| 06 | [Todo endpoints](checkpoints/06-todo-endpoints/README.md) | List, add, change and delete todos, for the right user only |
| 07 | [The client and CORS](checkpoints/07-client-and-cors/README.md) | The web client, the CORS error, the fix, and listing todos |
| 08 | [Client: todos and registration](checkpoints/08-client-todos-register/README.md) | Tick, delete and register from the client |
| 09 | [Self-study](checkpoints/09-self-study/README.md) | The missing endpoints, logout and edit, and the extra credit: an account page |

Checkpoints 02 to 09 build on each other. Each says how to copy the reference answer of the one before, if you skipped it.

Reference answers are in [`solutions/`](../../../solutions/modules/m5-php/u9-creating-rest-apis).
