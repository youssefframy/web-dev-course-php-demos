# Checkpoint 02: Project setup

## Goal

Get JobApp's database, API dependencies and API server running, and find your way around the starter project.

## Concepts

- **JobApp** is a recruitment site. People register and log in, read job listings, apply for them, and see the jobs they applied for. It is built as two programs, like TodoPal: an **API** that owns the data and answers with JSON, and a **client** that is a PHP web site. The client never touches the database. It asks the API, with cURL, and turns the answers into HTML pages.
- **Layers.** The API is split in three. A *model* class knows one table and talks to the database. A *controller* class receives a request, checks it, uses the models and sends the response. `index.php` is the *front controller*: every request arrives there, and it decides which controller method runs. Keeping the layers apart means each file has one job.
- **Where the classes live.** Unit 9 kept classes in deep `com/icemalta/...` folders. Here `composer.json` maps the namespace `com\icemalta\jobapp\api\` straight to the `api/` folder, so `model/User.php` has the namespace `com\icemalta\jobapp\api\model`. The folder names after the mapped prefix are the namespace names, and nothing else is needed.
- **A starter with gaps.** `ApiHelper`, `DBConnect`, `AccessToken` and the base `Controller` are finished. The models and controllers are stubs that compile but do nothing, each marked `TODO (checkpoint NN)`. You fill them in over the next four checkpoints.

## Before you start

You need Composer from checkpoint 01, and the database service running. If you skipped checkpoint 01, only install Composer (see its README).

The starter project is already in `modules/m5-php/u10-php-and-friends/jobapp/`. There is nothing to copy from a previous checkpoint.

## Steps

1. Follow along: create and load the database. In the repository root run:

   ```sh
   ./sql reset jobapp
   ```

   *Check: it prints `jobapp now matches the reference state after m5u10.` In phpMyAdmin at <http://localhost:8080> there is a `jobapp` database with the tables `User`, `AccessToken`, `Listing` and `Application`, and three rows in `Listing`.* Open `seeds/jobapp.sql` and read it. Note the `UNIQUE (userId, listingId)` in `Application`: it is how the database will stop one person applying twice for the same job.

2. Create the settings file the API reads. In `modules/m5-php/u10-php-and-friends/jobapp/api`:

   ```sh
   cp .env.example .env
   ```

   In the dev container, change `DB_HOST` to `db`. On your own computer leave it as `127.0.0.1`. Git ignores `.env`, because it holds a password.

3. Install the API's libraries:

   ```sh
   cd modules/m5-php/u10-php-and-friends/jobapp/api
   composer install
   ```

   *Check: a `vendor/` folder appears. `vendor/altorouter/altorouter` holds the router and `vendor/autoload.php` is the autoloader.* Open `composer.json` and find the two things this project asks of Composer: the library it requires, and the PSR-4 line that maps the namespace to `.`.

4. Read the starter. Open each file and answer, for yourself:
   - `model/DBConnect.php`: where does it read the database password from?
   - `model/AccessToken.php`: how long does a token last, and who decides?
   - `helper/ApiHelper.php`: where is the user id read from, and why not from the body?
   - `controller/Controller.php`: what shape does every response have?

5. Start the API server in a terminal, and leave it running:

   ```sh
   cd modules/m5-php/u10-php-and-friends/jobapp/api
   php -S localhost:8000 index.php
   ```

   Open <http://localhost:8000/jobapp/api/> in a browser. *Check: a blank page, with no error.* `index.php` is nearly empty, so there is nothing to show yet. The next checkpoint fills it.

6. Set up Postman. Import every file in `modules/m5-php/u10-php-and-friends/jobapp/support/Postman/`, and select the `Test` environment. Its `BASE_URI` is `http://localhost:8000/jobapp/api/`, and it has `user` and `token` variables that the Login request fills in for you.

## Done when

- [ ] `./sql reset jobapp` succeeds and `jobapp` has four tables.
- [ ] `api/vendor/autoload.php` exists and `api/.env` points at your database.
- [ ] The API server starts and the blank page loads without an error in the terminal.
- [ ] You can say what a model, a controller and the front controller each do.

## Previous / Next

Previous: [01 Composer and autoloading](../01-composer-and-autoloading/README.md). Next: [03 Routing with AltoRouter](../03-routing-with-altorouter/README.md).
