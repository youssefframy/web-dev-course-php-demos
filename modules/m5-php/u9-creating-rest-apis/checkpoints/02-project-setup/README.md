# Checkpoint 02: Project setup

## Goal

Get everything ready: the database, your credentials file, a running API server, and a Postman workspace to test it with.

## Concepts

- The unit's [`todopal/`](../../todopal) folder is a **starter project**. The HTML, CSS and some class skeletons are done, so you can concentrate on the PHP. It has two halves: `api/` (the server, which you write in checkpoints 03 to 06) and `client/` (a web page that uses it, in checkpoints 07 and 08).
- The API runs on its own web server on port 8000. PHP has a small one built in: `php -S localhost:8000 index.php`. The last word is a **router script**. It tells the server to run `index.php` for every URL, even ones like `/todopal/api/todo/3` where no such file exists. On a real server (nginx or Apache) you would write a rewrite rule that does the same job.
- A request to the API then goes: browser or Postman, built-in server, `index.php`, `TodoPal.php` (the **front controller**, which looks at the URL and picks the code to run).
- Credentials stay out of the code. As in Unit 8, they live in a `.env` file that Git ignores, with an `.env.example` that shows the names.
- **Postman** is a program for sending HTTP requests by hand. A browser can only easily send GET requests. Postman can send every verb, with bodies and headers, and it shows exactly what came back. It can keep variables in an **environment**, so you can store your token once and reuse it.

## Before you start

You need the dev container from the earlier units, with the database running (see the [course README](../../../../../README.md#how-to-work)). Install [Postman](https://www.postman.com/downloads/) on your computer, and create a free account if it asks.

Run these in the repository root and check the commands print what is shown:

```sh
php -v
php -m | grep pdo_mysql
```

*Check: a PHP version, and `pdo_mysql`.*

## Steps

1. Follow along: create the database. In the repository root:

   ```sh
   ./sql reset todopal
   ```

   *Check: it prints `todopal now matches the reference state after m5u9.` In phpMyAdmin at <http://localhost:8080> there is a `todopal` database with three tables: `User`, `AccessToken` and `Todo`.*

2. Look at the tables. `AccessToken` and `Todo` both have a `userId` that points at `User`, with `ON DELETE CASCADE`. Say in your own words what happens to a user's todos when that user is deleted. Also find the `UNIQUE` on `User.email`, which we will use to stop two accounts sharing one address.

3. Look at the starter files in `modules/m5-php/u9-creating-rest-apis/todopal`:

   ```text
   api/
     index.php                               only includes TodoPal.php
     com/icemalta/todopal/api/TodoPal.php    the front controller (almost empty)
     com/icemalta/todopal/model/             DBConnect, User, Todo, AccessToken
     com/icemalta/todopal/util/ApiUtil.php   reads PATCH bodies (see checkpoint 04)
   client/                                   the web page (checkpoints 07 and 08)
   support/Postman/                          Postman files for the finished API
   ```

   `User`, `Todo` and `AccessToken` only have getters and setters. `DBConnect` is the Singleton from Unit 8 and is finished. Read it. It reads its credentials from `api/.env`, and it asks MariaDB to report the rows a query *matched* when `rowCount()` is called, which we will need in checkpoint 03.

4. Follow along: create your credentials file.

   ```sh
   cd modules/m5-php/u9-creating-rest-apis/todopal/api
   cp .env.example .env
   ```

   Inside the dev container, open `.env` and set `DB_HOST="db"`. Outside the container, keep `127.0.0.1`. *Check: in the Source Control panel, `.env` does not appear. The unit's `.gitignore` hides it.*

5. Follow along: check the connection. In `api/`, create `dbcheck.php`:

   ```php
   <?php
   require 'com/icemalta/todopal/model/DBConnect.php';

   use com\icemalta\todopal\model\DBConnect;

   $conn = DBConnect::getInstance()->getConnection();
   $count = $conn->query('SELECT COUNT(*) FROM User')->fetchColumn();
   echo "Connected. The User table has $count rows.\n";
   ```

   Run it from the `api` folder:

   ```sh
   php dbcheck.php
   ```

   *Check: `Connected. The User table has 0 rows.` If you get `Missing api/.env file`, step 4 went wrong. If you get a connection error, check `DB_HOST`.* Now delete `dbcheck.php`.

6. Follow along: start the API server. Still in `api/`:

   ```sh
   php -S localhost:8000 index.php
   ```

   Open <http://localhost:8000/todopal/api/> in a browser. *Check: a blank page, and in the terminal a line ending in `[200]: GET /todopal/api/`. Blank is correct: `TodoPal.php` does not send anything yet.* Leave the server running in this terminal. Open a second terminal for other commands. Errors from your PHP code will appear in this terminal.

7. Follow along: set up Postman.
   - Create a workspace called `TodoPal`.
   - In it, create a collection called `Basic Tests`.
   - Create an environment called `Test` with three variables: `BASE_URI` set to `http://localhost:8000/todopal/api/`, `user`, and `token` (set its type to secret). Leave `user` and `token` empty for now.
   - In the top right corner, choose `Test` as the active environment.

   *Check: the environment name shows in the top right. `{{BASE_URI}}` turns orange or blue when you hover it in a request URL, to show it has a value.*

   The `todopal/support/Postman` folder has the finished collections as JSON files. You can import them later to compare, but build your own requests as we go: that is the practice.

## Done when

- [ ] `./sql reset todopal` works and you can see the three tables.
- [ ] `api/.env` exists, is not shown by Git, and `php dbcheck.php` connected.
- [ ] `php -S localhost:8000 index.php` is running, and the browser shows a blank page with no error.
- [ ] The Postman `TodoPal` workspace has a `Basic Tests` collection and a `Test` environment.
- [ ] `dbcheck.php` is deleted.

## Previous / Next

Previous: [01 REST concepts and small demos](../01-rest-concepts/README.md). Next: [03 Models](../03-models/README.md).
