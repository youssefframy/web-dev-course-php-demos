# Checkpoint 01: Composer and autoloading

## Goal

Install Composer, use it to add a library to a tiny project, and make PHP load your own classes without a single `require`.

## Concepts

- **A dependency manager** downloads the libraries your project needs, and the libraries those libraries need, at the versions you ask for. If you have used `npm` with JavaScript, Composer is the same idea for PHP. You list the libraries in `composer.json`, and Composer puts them in a `vendor/` folder.
- **`composer.json`** describes the project. Under `require` you name each package (`vendor/package`) and a version rule. `^2.0` means "version 2.0 or newer, but not 3". `composer require some/package` adds the line for you and installs the package.
- **`vendor/` and `composer.lock`.** `vendor/` holds the downloaded code and is never committed: anyone can rebuild it by running `composer install`. `composer.lock` records the exact versions installed, so everybody on the team gets the same ones.
- **The autoloader.** Composer also writes `vendor/autoload.php`. When your code uses a class that has not been loaded yet, PHP asks the autoloader, and the autoloader finds the file and loads it. With it, your project needs one `require` for all time.
- **Namespaces** give a class a full name, such as `com\icemalta\demo\Greeter`, so two libraries can each have a class called `Greeter`. `use` lets you write the short name in a file.
- **PSR-4** is the rule that connects a namespace to a folder. In `composer.json`, `"autoload": {"psr-4": {"com\\icemalta\\demo\\": "src/"}}` says "a class whose name starts with `com\icemalta\demo\` lives under `src/`, and the rest of its name is the path". So `com\icemalta\demo\util\Greeter` is the file `src/util/Greeter.php`. The class name must match the file name exactly. In JSON a backslash is written twice.

## Before you start

You need a terminal in the dev container, which already has PHP. Check whether Composer is there:

```sh
composer --version
```

If you see a version number, carry on. If you see `command not found`, you are on your own computer or an older container. Install it from <https://getcomposer.org/download/> (the page has the exact commands for your system), then run `composer --version` again.

## Steps

All the work is in a new folder that is not part of the course project. Create it next to the checkpoint's README and go into it:

```sh
mkdir -p modules/m5-php/u10-php-and-friends/checkpoints/01-composer-and-autoloading/demo
cd modules/m5-php/u10-php-and-friends/checkpoints/01-composer-and-autoloading/demo
```

1. Follow along: create a project and add a library.

   ```sh
   composer init --no-interaction --name="demo/hello"
   composer require nesbot/carbon
   ```

   *Check: there is now a `composer.json`, a `composer.lock` and a `vendor/` folder. Open `composer.json`: the `require` section names `nesbot/carbon`.* The library is installed with the other libraries it needs. Look inside `vendor/` to see them.

2. Follow along: use the library. Create `today.php`:

   ```php
   <?php
   require __DIR__ . '/vendor/autoload.php';

   use Carbon\Carbon;

   echo Carbon::now()->format('l j F Y'), "\n";
   echo Carbon::now()->addDays(3)->diffForHumans(), "\n";
   ```

   Run it with `php today.php`. *Check: it prints today's date, and "3 days from now".* You never wrote a `require` for Carbon: the autoloader found it.

3. Follow along: write a class and let PSR-4 load it. Make a folder `src/util` and create `src/util/Greeter.php`:

   ```php
   <?php
   namespace com\icemalta\demo\util;

   class Greeter
   {
       public function __construct(private string $name) {}

       public function greet(): string
       {
           return "Hello, {$this->name}!";
       }
   }
   ```

   Open `composer.json` and add an `autoload` section next to `require`:

   ```json
   "autoload": {
       "psr-4": {"com\\icemalta\\demo\\": "src/"}
   }
   ```

   Composer builds its map of classes when you install, so tell it about the change:

   ```sh
   composer dump-autoload
   ```

4. Create `hello.php`:

   ```php
   <?php
   require __DIR__ . '/vendor/autoload.php';

   use com\icemalta\demo\util\Greeter;

   $greeter = new Greeter('Malta');
   echo $greeter->greet(), "\n";
   ```

   Run it with `php hello.php`. *Check: it prints `Hello, Malta!`.*

5. Break it on purpose, to learn the rules. Try each change, run `php hello.php`, and read the error. Then undo it.
   - Rename the file `src/util/Greeter.php` to `src/util/greeter.php`.
   - Change the first line of `Greeter.php` to `namespace com\icemalta\demo;`.
   - Remove the `use` line from `hello.php`.

   The first change may seem to work on a Mac or Windows computer, because their file systems ignore letter case, and the dev container shares your computer's folders. A Linux server does not ignore case, so the same code would fail there. Always match the case exactly.

6. Answer the questions in your own words, then compare with [answers.md](answers.md):
   1. Why is `vendor/` left out of Git when it holds code your project needs?
   2. What is the difference between `composer install` and `composer update`?
   3. A class is `com\icemalta\demo\util\Greeter` and the PSR-4 rule maps `com\icemalta\demo\` to `src/`. Which file must it be in?
   4. Why does `hello.php` still need one `require`?

## Done when

- [ ] `composer --version` works.
- [ ] `php today.php` prints a date, and `php hello.php` prints `Hello, Malta!`.
- [ ] You can explain how the namespace of a class tells the autoloader which file to load.
- [ ] You know what to do after you change the `autoload` section of `composer.json`.

## Previous / Next

Previous: [Unit 9, checkpoint 09](../../../u9-creating-rest-apis/checkpoints/09-self-study/README.md). Next: [02 Project setup](../02-project-setup/README.md).
