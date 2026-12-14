# Checkpoint 06: Listings and applications

## Goal

Finish the API: list and view job listings, apply for a job, and list the applications of the logged-in user.

## Concepts

- **Route parameters.** `/listing/[i:id]` puts the number from the path into `$params['id']`, and the router only matches when it is a whole number. Cast it with `(int)` before you use it.
- **`404 Not Found`.** `Listing::get()` returns `null` when there is no row. The controller turns that into a `404` and not into a `200` with an empty body, so a client can tell "no such listing" from "a listing with nothing in it".
- **Whose data is it?** Listings are public to any logged-in user. Applications are private: `Application::get()` and `getAll()` take the user id from the token, and put it in the `WHERE` clause. Asking for someone else's application gives `404`, exactly as if it did not exist, so nobody can learn which ids are in use.
- **Applying.** `POST /application` takes a `listingId`. It checks the token (`403`), checks the id is a positive number (`400`), checks the listing exists (`404`), and inserts. The `UNIQUE (userId, listingId)` index makes a second application for the same job fail with SQLSTATE `23000`, which we turn into `409 Conflict`. The database enforces the rule, so even two requests at the same moment cannot break it.
- **Read it back.** After the insert, the controller loads the application again, so the response holds the `appDate` that the database stamped on it.

## Before you start

You need the authentication from checkpoint 05. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/05-authentication/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Keep the API server running, and log in with Postman so `user` and `token` are set.

## Steps

1. Follow along: write `model/Listing.php`. The constructor and `jsonSerialize()` are given. Write `getAll()`, newest first, and `get()`, which returns the first row or `null`:

   ```php
   public static function get(Listing $listing): ?Listing
   {
       self::$db = DBConnect::getInstance()->getConnection();
       $sql = 'SELECT jobTitle, company, location, description, requirements, companyImage, postDate, wageIndication, id
               FROM Listing WHERE id = :id';
       $sth = self::$db->prepare($sql);
       $sth->bindValue('id', $listing->getId());
       $sth->execute();
       $found = $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Listing(...$fields));
       return $found[0] ?? null;
   }
   ```

2. Write `model/Application.php`: `get()` (with the user id in the `WHERE`), `getAll()` for one user, newest first, and `save()`.

3. Write `controller/ListingController.php`: `getAll()` and `get()`. Both check the token first. `get()` answers `404` for `null`.

4. Write `controller/ApplicationController.php`: `getAll()`, `get()` and `apply()`. For `apply()`, use `self::parseId($data['listingId'] ?? null)`, `Listing::get()`, and a `try` and `catch` around the save, the way `register()` did.

5. Add the routes:

   ```php
   $router->map('GET', '/listing', 'ListingController#getAll', 'listing_get_all');
   $router->map('GET', '/listing/[i:id]', 'ListingController#get', 'listing_get');

   $router->map('GET', '/application', 'ApplicationController#getAll', 'application_get_all');
   $router->map('GET', '/application/[i:id]', 'ApplicationController#get', 'application_get');
   $router->map('POST', '/application', 'ApplicationController#apply', 'application_apply');
   ```

6. Test in Postman and check each result:
   - `Listings > All listings`: `200`, three listings, newest first.
   - `One listing` for id `1`: `200`. Change the id to `99`: `404`.
   - `Applications > Apply` with `listingId` of `1`: `201`, with an `appDate`.
   - `Apply` again: `409`. `Apply` with `listingId` of `99`: `404`. Without `listingId`: `400`.
   - `All my applications` and `User Management > My applications (via user)`: the application appears in both.
   - `Account information`: `applications` is now `1`.
   - Remove the token headers from `All listings`: `403`.

7. Check privacy. Register and log in as a second user, then ask for `application/1` with that user's token. *Check: `404`.* Log in again as the first user.

## Done when

- [ ] Every route in the API works from Postman, with the status codes above.
- [ ] You cannot apply twice for the same job, and you cannot read someone else's application.
- [ ] You can say why asking for another user's application gives `404` and not `403`.
- [ ] You can say who prevents a duplicate application: the controller, or the database.

## Previous / Next

Previous: [05 Authentication](../05-authentication/README.md). Next: [07 The Twig client: layout and login](../07-twig-client-layout-and-login/README.md).
