# Checkpoint 02: Creating a Laravel project

## Goal

Create a new Laravel project with Composer, point it at a MariaDB database, and see its welcome page in your browser.

## Concepts

- **`composer create-project`** downloads a ready-made project skeleton and installs everything it needs, in one command. `laravel/laravel` is the skeleton, and `:^13.0` asks for Laravel 13 (any 13.x). Pinning the major version matters: a framework changes between major versions, and this unit's code is written for 13.
- **The project folder.** Laravel puts every kind of file in a fixed place, which is the "convention" from checkpoint 01. These are the ones you will use:

  | Folder or file | What lives there |
  |---|---|
  | `app/Models/` | Your models, one class per table |
  | `app/Http/Controllers/` | Your controllers |
  | `app/Http/Requests/` | Form request classes, used for validation |
  | `routes/web.php` | The routes people visit in a browser |
  | `resources/views/` | Blade templates |
  | `database/migrations/` | Files that create and change tables |
  | `config/` | Settings, which mostly read their values from `.env` |
  | `public/` | The only folder the web server shows. `public/index.php` is the **front controller**: every request enters here, as with your own `index.php` in Unit 10 |
  | `storage/` | Logs, cached files and sessions. Laravel writes here |
  | `vendor/` | The libraries, put there by Composer. Never edited, never committed |
  | `.env` | Settings that differ per computer, and secrets (the database password, the app key) |
  | `artisan` | The command-line tool. `php artisan ...` runs it |

- **`.env`.** The same idea as Unit 10's `.env`: values that change between your computer, a teammate's and a server live in one file that is not committed. Laravel's `.env` also holds `APP_KEY`, a random secret that `create-project` generated for you. It signs and encrypts cookies and sessions. Never share it.
- **`artisan`** is the command-line interface that comes with Laravel. It writes boilerplate files for you (`make:model`, `make:controller`), runs migrations (`migrate`), lists routes (`route:list`) and starts a test server (`serve`). Run `php artisan list` to see them all.

## Before you start

You need Composer, and the database service running. In the repository root:

```sh
docker compose up -d --wait
composer --version
```

The earlier units' work is not needed. This checkpoint starts a new project.

## Steps

1. Follow along: create the database that ProductDB will use. Laravel will create the tables, but the empty database has to exist first. In the repository root:

   ```sh
   echo "CREATE DATABASE IF NOT EXISTS productDB;" | scripts/sql.sh
   ```

   *Check: in phpMyAdmin at <http://localhost:8080> there is an empty database called `productDB`.* The name is case-sensitive on Linux, so keep the capital DB.

2. Create the project, inside this unit's folder. It takes a minute or two:

   ```sh
   cd modules/m5-php/u11-php-frameworks
   composer create-project laravel/laravel:^13.0 productdb
   cd productdb
   ```

   *Check: there is a `productdb/` folder with `artisan`, `app/`, `routes/` and `vendor/` in it.* Near the end the output shows a few migrations running. They ran against a small SQLite file that Laravel uses until you give it a database, and you do not need them. In the next steps you switch to MariaDB.

3. Follow along: look around. Open `routes/web.php` (one route that returns a view called `welcome`), then `resources/views/welcome.blade.php`, then `public/index.php`. Find the folders from the table above in your editor. Laravel also adds a `README.md`, `AGENTS.md` and `CLAUDE.md`; they describe the framework and can be ignored.

4. Open `.env` and find the database section. By default it uses SQLite, and the MariaDB lines are commented out with `#`. Change them to this, with `DB_HOST=db` in the dev container and `DB_HOST=127.0.0.1` on your own computer:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=productDB
   DB_USERNAME=root
   DB_PASSWORD=root
   ```

   Then find `SESSION_DRIVER` and change `database` to `file`:

   ```dotenv
   SESSION_DRIVER=file
   ```

   A session remembers things between page loads, such as a form's error messages. `file` stores sessions as files in `storage/`, so they do not need a table. The password `root` is the local practice database's; never reuse it.

5. Start the server, and leave it running:

   ```sh
   php artisan serve
   ```

   *Check: it prints `Server running on [http://127.0.0.1:8000]`.* Open <http://localhost:8000>. *Check: Laravel's welcome page.*

6. In a second terminal, in the `productdb` folder, ask Laravel what it sees:

   ```sh
   php artisan about
   ```

   *Check: under `Drivers`, `Database .. mysql` and `Session .. file`. Near the top, `Laravel Version .. 13.x` and your PHP version.* Then:

   ```sh
   php artisan db:show
   ```

   *Check: it names the connection `mysql`, the database `productDB`, and your host.* If it cannot connect, read the error: a wrong host, password or database name is the usual cause. After you change `.env`, stop `php artisan serve` with Ctrl+C and start it again.

7. Run `php artisan list` and read the names of the commands. Find `make:model`, `make:controller`, `migrate` and `route:list`. You use all four in the next checkpoint.

## If something goes wrong

- **"Permission denied" writing to `storage/logs`** (or `bootstrap/cache`): Laravel must be able to write to those folders. Run `chmod -R u+rwX storage bootstrap/cache` in `productdb`. Avoid `chmod 777`, which lets every user on a machine write there.
- **The welcome page shows a `500` error saying `Table 'productDB.sessions' doesn't exist`:** `SESSION_DRIVER` is still `database`, so Laravel tries to keep the session in a table that you have not created yet. Set it to `file` (step 4) and restart the server.
- **`composer create-project` says a package requires a newer PHP:** check `php -v`. Laravel 13 needs 8.3 or newer.

## Done when

- [ ] `productDB` exists and `php artisan db:show` connects to it.
- [ ] <http://localhost:8000> shows the Laravel welcome page.
- [ ] `php artisan about` shows `Database .. mysql` and `Session .. file`.
- [ ] You can say what `public/index.php`, `routes/web.php` and `.env` are each for.
- [ ] You can say why `vendor/` and `.env` are not committed.

## Previous / Next

Previous: [01 Overview of PHP frameworks](../01-overview-of-php-frameworks/README.md). Next: [03 Model, migration and routes](../03-model-migration-and-routes/README.md).
