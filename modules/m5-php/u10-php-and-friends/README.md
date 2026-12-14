# Unit 10: PHP and Friends

In this unit you stop writing everything yourself. You use **Composer** to bring in libraries, **PSR-4 autoloading** to load your own classes, **AltoRouter** to route requests, and **Twig** to build web pages. You use them to build JobApp, a recruitment site in two parts: a REST API that holds the users, job listings and applications, and a PHP client that talks to the API with cURL and shows the data in Twig templates.

## What you need

The dev container from the earlier units, with the database running, and [Postman](https://www.postman.com/downloads/). Composer is installed in the dev container. Check in a terminal:

```sh
composer --version
```

If it is missing (you work on your own computer, or your container is older), install it from <https://getcomposer.org/download/>. Checkpoint 01 starts there.

## How to run it

JobApp is two programs, so it needs two servers, in two terminals. Both live in the unit's [`jobapp/`](jobapp) folder, which is the starter project.

```sh
# Terminal 1: the API
cd modules/m5-php/u10-php-and-friends/jobapp/api
php -S localhost:8000 index.php

# Terminal 2: the client (from checkpoint 07)
cd modules/m5-php/u10-php-and-friends/jobapp/client
php -S localhost:8001 index.php
```

The API is at <http://localhost:8000/jobapp/api/> and the client at <http://localhost:8001>. The word `index.php` at the end of each command is a router script: the server runs it for every URL, which is what rewrite rules do on a real web server. Errors from your PHP appear in the terminal that runs the server.

The slides run the project in Docker, or with `php -S` if you do not use Docker. Here the built-in server is used, so there is nothing to install apart from Composer. The database host is `db` in the dev container and `127.0.0.1` on your own computer. You set it in `jobapp/api/.env`, which you create in checkpoint 02.

Create the unit's database before checkpoint 02. In the repository root:

```sh
./sql reset jobapp
```

Loading it again later deletes every user, listing and application you made.

## Checkpoints

| No. | Title | Outcome |
|---|---|---|
| 01 | [Composer and autoloading](checkpoints/01-composer-and-autoloading/README.md) | A small project that uses a library and loads its own classes through PSR-4 |
| 02 | [Project setup](checkpoints/02-project-setup/README.md) | The database, `.env`, the API's libraries and a tour of the starter |
| 03 | [Routing with AltoRouter](checkpoints/03-routing-with-altorouter/README.md) | The API's front controller and the first route |
| 04 | [Users](checkpoints/04-users/README.md) | The `User` model, registration, and the account routes |
| 05 | [Authentication](checkpoints/05-authentication/README.md) | Login, logout and token checking, tested in Postman |
| 06 | [Listings and applications](checkpoints/06-listings-and-applications/README.md) | The rest of the API: listings, applying, and your applications |
| 07 | [The Twig client: layout and login](checkpoints/07-twig-client-layout-and-login/README.md) | Twig layouts, cURL to the API, sessions and the login page |
| 08 | [The Twig client: the rest of the views](checkpoints/08-twig-client-views/README.md) | Registration, listing detail, applying, account, logout and dark mode |
| 09 | [Self-study](checkpoints/09-self-study/README.md) | Withdraw an application, count applications per listing, and an admin area |

Reference answers are in [`solutions/`](../../../solutions/modules/m5-php/u10-php-and-friends/checkpoints), one folder per checkpoint, each with a `NOTES.md` that lists where the answer differs from the slides.

## The finished project

The reference answer for checkpoint 09 is the complete JobApp. To try it without writing any code:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/09-self-study/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
cd modules/m5-php/u10-php-and-friends/jobapp/api && cp .env.example .env && composer install
cd ../client && composer update
```

Then start both servers as above. This replaces your own work in `jobapp/`.
