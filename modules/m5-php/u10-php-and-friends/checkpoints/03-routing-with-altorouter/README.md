# Checkpoint 03: Routing with AltoRouter

## Goal

Write the API's front controller so that a request to a URL runs the right controller method, and test the first route in Postman.

## Concepts

- **A router** maps a request (a method such as `GET` and a path such as `/listing/3`) to the code that should handle it. In Unit 9 you did this by hand with `switch` and string handling. **AltoRouter** does it for you, from a list of routes you declare.
- **`map()`** declares a route: `$router->map('GET', '/listing/[i:id]', 'ListingController#get', 'listing_get')`. The four arguments are the HTTP method, the path pattern, a *target* (any value you like; here a controller class and method joined with `#`), and a name. `[i:id]` matches whole numbers and hands the number to you as `id`. `[a:colour]` would match letters and digits.
- **`match()`** looks at the current request and returns either `false`, or an array with the `target` and the `params` that were in the path. With `setBasePath()` the router ignores the part of the path that is the same for every route.
- **Calling the target.** The target `ListingController#get` is split at the `#`. `__NAMESPACE__` is the name of the namespace this file is in, and PHP can call a static method from a string: `call_user_func_array('com\icemalta\jobapp\api\controller\ListingController::get', [$params, $data])`. Every controller method then has the same two parameters: the URL parameters and the request data.
- **One require.** `index.php` begins with `require 'vendor/autoload.php'`. It is the only `require` in the API. Every class that a route names is loaded by the autoloader on first use.
- **Safety net.** A route that throws an exception must not leak the error to the client. We catch `Throwable`, write it to the server log with `error_log()`, and send a plain `500`. The status is set before anything is echoed, because echoing sends the headers.

## Before you start

You need the project from checkpoint 02. If you skipped it, the starter is the same as its reference answer:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/02-project-setup/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Then do steps 1 to 3 of checkpoint 02 (database, `.env`, `composer install`). Keep the API server running.

## Steps

All the code goes in `api/index.php`, which has only a `TODO` comment. Replace the comment.

1. Follow along: start the file. Declare the namespace, import what you use, and load the autoloader.

   ```php
   <?php
   namespace com\icemalta\jobapp\api;

   use AltoRouter;
   use com\icemalta\jobapp\api\helper\ApiHelper;
   use Throwable;

   require __DIR__ . '/vendor/autoload.php';
   ```

2. Set the base path and the response type, and let browsers on other origins call the API:

   ```php
   $BASE_URI = '/jobapp/api';
   header('Content-Type: application/json; charset=UTF-8');
   ApiHelper::handleCors();
   ```

3. Create the router and declare the test route:

   ```php
   $router = new AltoRouter();
   $router->setBasePath($BASE_URI);

   $router->map('GET', '/', 'AuthController#connectionTest', 'test');
   ```

   Open `controller/AuthController.php`. `connectionTest()` is already written, so the route has something to call.

4. Match the request and call the target. Put this at the end of the file:

   ```php
   $match = $router->match();

   if (is_array($match)) {
       [$class, $action] = explode('#', $match['target']);
       $params = $match['params'];
       $requestData = ApiHelper::getRequestData();
       try {
           call_user_func_array(__NAMESPACE__ . "\\controller\\$class::$action", [$params, $requestData]);
       } catch (Throwable $e) {
           error_log((string) $e);
           http_response_code(500);
           echo json_encode(['error' => 'Internal server error.']);
       }
   } else {
       http_response_code(404);
       echo json_encode(['error' => 'Endpoint not found.']);
   }
   ```

5. In Postman, send `Test Route > Connection test`. *Check: status `200`, and a body with `data` that says "Welcome to the JobApp API!".* Change the URL to `{{BASE_URI}}nothing` and send it. *Check: status `404` and `Endpoint not found.`.* Put the URL back.

6. Look at the terminal that runs the server. Each request is logged there. Temporarily add `throw new \Exception('boom');` at the top of `connectionTest()`, send the request, and see what Postman gets and what the terminal gets. Remove the line.

## Done when

- [ ] The connection test returns `200` with the welcome message, and an unknown path returns `404`.
- [ ] `index.php` has exactly one `require`.
- [ ] A thrown exception gives the client a plain `500` and gives you the details in the terminal.
- [ ] You can explain how `AuthController#connectionTest` becomes a method call.

## Previous / Next

Previous: [02 Project setup](../02-project-setup/README.md). Next: [04 Users](../04-users/README.md).
