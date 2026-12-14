# Answers: checkpoint 01

1. `vendor/` can always be rebuilt from `composer.json` and `composer.lock` with `composer install`, so storing it adds nothing. It is large, it changes whenever a library updates, and it would fill the history of the repository with code that belongs to other people. The two small files are committed instead.
2. `composer install` installs exactly the versions written in `composer.lock`, so every computer gets the same ones. `composer update` ignores the lock file, looks for the newest versions that `composer.json` allows, installs them, and rewrites `composer.lock`. Use `install` for normal work and `update` when you want newer libraries.
3. `src/util/Greeter.php`. The part of the name after the mapped prefix, `util\Greeter`, becomes the path, and `.php` is added.
4. PHP has to be told where the autoloader is before it can use it. `vendor/autoload.php` is that one file, and everything else is loaded for you from then on.
