# Checkpoint 09: Self-study

## Goal

Extend JobApp on your own: withdraw an application, show how many people applied for each job, and (extra credit) let an administrator add listings.

## Concepts

- **Deleting safely.** `DELETE /application/[i:id]` must delete only the caller's own application. The `WHERE` clause has both the application id and the user id, and `rowCount()` tells you if anything went. No row means `404`.
- **Another verb from a form.** HTML forms can only send `GET` and `POST`. The client's form posts to `/action/withdraw`, and the PHP behind it sends a `DELETE` to the API with cURL (`CURLOPT_CUSTOMREQUEST`).
- **Aggregates.** `COUNT(*)` counts rows. Put it in a subquery inside the `SELECT` list, `(SELECT COUNT(*) FROM Application WHERE Application.listingId = Listing.id)`, and each listing gets its own count, with `0` for a listing nobody applied for. A `JOIN` with `GROUP BY` also works, but MariaDB then wants every selected column in the `GROUP BY`, and an inner `JOIN` would drop the listings with no applications.
- **Authorisation, not just authentication.** The admin area needs more than a valid token: the user must be an administrator. The API checks `accessLevel` on every request. Hiding the menu item in the client is only a convenience, and never a protection.

## Before you start

You need the finished client from checkpoint 08. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/08-twig-client-views/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

## Tasks

1. **Withdraw an application.** Add `DELETE /application/[i:id]` to the API: a model method, a controller method, a route. Then add a Withdraw button to each row of the applications table, with a confirmation, an action route in the client, and a flash message. Test the API in Postman first (`Applications > Withdraw`), and test that you cannot delete another user's application.

2. **Applications per listing.** Change `Listing::getAll()` and `Listing::get()` to count the applications with a subquery, add `applicationCount` to the JSON, and show "Applications: n" in the listing cards. Check that a listing with no applications shows `0`.

3. **Extra credit: the admin area.** Make the login response include the user's `accessLevel` and keep it in the session. Add `POST /listing` to the API that only an administrator can use (`403` for others), with validation (`400`) and `201` on success. In the client add a form view at `/admin/listing`, an action route, and a menu item shown only to administrators. To try it, give your own user the level `admin` in phpMyAdmin and log in again.

4. **Think about it.** Which of the checks you wrote does the database enforce, and which does PHP? What would happen to the `Application` rows if a listing were deleted?

## Done when

- [ ] You can withdraw your own application, but not anyone else's.
- [ ] Listings show how many people applied, including `0`.
- [ ] (Extra credit) Only an administrator can add a listing, and the API refuses everyone else.
- [ ] You can explain why hiding a menu item does not protect an endpoint.

## Previous / Next

Previous: [08 The Twig client: the rest of the views](../08-twig-client-views/README.md). Next: back to the [unit overview](../../README.md).
