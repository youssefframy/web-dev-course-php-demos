# Notes: Unit 10 checkpoint 02

`jobapp/` is the starter project: the checkpoint's answer is the same as the starter that students receive. The Postman files are only in the starter (`modules/m5-php/u10-php-and-friends/jobapp/support/Postman/`).

Differences from the slides:

- **The starter is original.** The slides start from a repository this course does not use. This starter was written for the course, with the same class and method names as the slides (`ApiHelper`, `DBConnect`, `AccessToken`, `User`, `Listing`, `Application` and the controllers), so the slides still map onto it.
- **No Docker for the project.** The slides offer Docker (`./run.cmd`, with `mariadb` as the database host) or `php -S` without it. The course takes the second way, with an `.env` file for the host, as in Unit 9, because the dev container already runs the database. The autoloader uses the slides' non-Docker mapping, `"."`.
- **Database.** `seeds/jobapp.sql` creates `User`, `AccessToken`, `Listing` and `Application`. `Application` has `UNIQUE (userId, listingId)`, which the slides do not have, and `ON DELETE CASCADE` on both foreign keys. The three listings and their companies are made up.
- **`.env` is read once.** `DBConnect` finds `.env` from its own folder (`dirname(__DIR__)`), so it works whichever folder the server was started in, and it reports a missing file in plain words.
- **`DBConnect`** has a private constructor and a `getInstance()` as in Unit 9, and it does not put the password in an error message.
