# Notes: Unit 11 checkpoint 01

This checkpoint has no code, so there is no answer folder. These are the points the discussion questions should reach.

- **Library or framework.** A library is called by your code. A framework calls your code, and fixes the structure and the order of events. Good answers also say frameworks are built from libraries (Laravel uses Symfony components).
- **The JobApp mapping.** AltoRouter to `routes/web.php`; controllers to `app/Http/Controllers`; hand-written PDO models to Eloquent; `seeds/jobapp.sql` to migrations; Twig to Blade; hand-written `filter_var` checks to validation rules; hand-written CORS and token checks to middleware.
- **What convention costs.** You must learn where things go and what they are called, and fighting the convention is harder than in a plain-library project.
- **Step 5.** (a) Laravel (accounts, a shop, an API, a big community). (b) CodeIgniter, or Laravel if the student already knows it. (c) Symfony, as its components can be used on their own. Any choice with a reason is acceptable.
- **Laravel 13, not 10.** The slides use Laravel 10 and PHP 8.2. These answers use the current Laravel 13 (`composer create-project laravel/laravel:^13.0`), which needs PHP 8.3 or newer, the same as the dev container. Differences students may notice: a new project uses SQLite until `.env` is changed; the session driver defaults to `database` (the course changes it to `file` so no sessions table is needed); there is no `app/Http/Kernel.php` (middleware is set in `bootstrap/app.php`); there is no `routes/api.php`; and `route:list` shows 8 routes, not 13, because Laravel 10's extra Ignition and Sanctum routes are gone.
