# Checkpoint 01: Overview of PHP frameworks

## Goal

Explain the difference between a library and a framework, know what the five best-known PHP frameworks are for, and see where each tool you used in Unit 10 turns up inside Laravel.

## Concepts

- **A library is something you call. A framework is something that calls you.** AltoRouter, Twig and Bootstrap are libraries: each does one job, and you decide how they fit together. In Unit 10 *you* wrote `index.php`, loaded the router, loaded Twig, and glued them to your models. A framework turns that around. It owns the structure of the application and the order things happen in, and you fill in the pieces it asks for: a route here, a controller there, a template in the folder it expects.
- **Boilerplate is the work every project repeats.** Almost every web app needs models, a page that lists rows, a form to insert or update one, validation, and changes to the database. Writing that again for each project is slow and dull, and the copies drift apart. A framework gives you one tested way of doing each, plus command-line tools that write the repetitive files for you.
- **Convention over configuration.** Frameworks choose sensible defaults: where views live, what a controller is called, how a model maps to a table. You write less setup because you follow the convention. The price is that you must learn the conventions.
- **MVC.** Most frameworks split an application three ways. The **model** knows the data and the rules about it. The **view** turns data into HTML. The **controller** receives a request, asks the model for what it needs, and hands the result to a view. You already built this by hand in Unit 10 (model classes, controller classes, Twig templates).
- **Frameworks use libraries.** Laravel is built on parts of Symfony, and Symfony's parts are libraries you can use alone. Frameworks and libraries are not opposites; a framework is a bundle of libraries plus the structure that joins them.

### The five frameworks

| Framework | First released | What it is known for |
|---|---|---|
| **Laravel** | 2011 | The most popular. A large feature set (Eloquent ORM, Blade templates, migrations, an `artisan` command line, API support) and a big community. Built on Symfony components. |
| **Symfony** | 2005 | Very respected and very flexible. Both a framework and a collection of standalone components (YAML parser, event dispatcher, dependency injection) that many other projects use. Uses Doctrine and Twig. |
| **Yii** | 2008 | Old but still updated. Fast, with a gentler learning curve than Symfony, good caching and code generators. |
| **CakePHP** | 2005 | Modelled on Ruby on Rails: strong conventions, MVC, built-in security features and easy testing. |
| **CodeIgniter** | 2006 | Small and quick. Models and views are optional, which suits small projects and beginners. |

There is no best framework. Laravel is the one this unit uses because it is the most widely used, and what you learn about routes, controllers, models, migrations and views carries over to the others.

## Steps

There is no code in this checkpoint. Work through these on paper or in a notes file.

1. Follow along: open your finished JobApp from Unit 10 (or its README). List, for the *API* and for the *client*, every library you installed with Composer and the job each one does.

2. Match each job to its Laravel counterpart, using the table below as a check once you have tried:

   | In Unit 10 you wrote or installed | In Laravel it is |
   |---|---|
   | AltoRouter, and the `$router->map(...)` lines in `index.php` | `routes/web.php`, with `Route::get(...)` and `Route::resource(...)` |
   | The controller classes in `controller/` | Controller classes in `app/Http/Controllers/` |
   | Model classes with hand-written SQL and PDO | **Eloquent** models in `app/Models/` |
   | `seeds/jobapp.sql`, run by `./sql reset` | **Migrations** in `database/migrations/`, run by `php artisan migrate` |
   | Twig templates with `{% extends %}` and `{% block %}` | **Blade** templates in `resources/views/`, with `@extends` and `@yield` |
   | `filter_var()` and `if` statements checking input | **Validation rules** such as `required\|integer\|min:1` |
   | `.env` read by your own `DBConnect` class | `.env` read by Laravel's `config/` files |
   | The CORS and token code you wrote by hand | Middleware that ships with the framework |

3. Pick a feature JobApp needed that cost you the most code (for example checking a token on every request, or building the list page). Write one sentence on how a framework could remove that work.

4. Write two sentences, in your own words, that complete: "A library ... but a framework ...".

5. For each of these projects, choose a framework from the table and give one reason: (a) a large public web app with accounts, a shop and an API, built by a team; (b) a tiny internal tool for one person, which must be done in an afternoon; (c) a project that must reuse the same date and YAML-parsing code in three unrelated PHP programs.

## Done when

- [ ] You can state the difference between a library and a framework without using the word "bigger".
- [ ] You can name the five frameworks and one thing each is known for.
- [ ] You can say where JobApp's router, models, templates and migrations-like database setup would live in Laravel.
- [ ] You can say what "convention over configuration" trades away.

## Previous / Next

Previous: the [unit overview](../../README.md). Next: [02 Creating a Laravel project](../02-creating-a-laravel-project/README.md).
