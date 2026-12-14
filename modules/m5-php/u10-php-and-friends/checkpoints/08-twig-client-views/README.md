# Checkpoint 08: The Twig client, the rest of the views

## Goal

Finish the client: registration, listing detail, applying, the account page, logout, the applications table and dark mode.

## Concepts

- **Actions and views.** Two kinds of route. A *view* route (`GET`) shows a page. An *action* route (`POST`, or `GET` for logout) changes something, and then either shows a page or redirects. Keeping them apart means a refresh of the page never repeats an action.
- **Post, redirect, get.** After `POST /action/apply` the client redirects to `/applications`. If it just rendered the page, pressing refresh would send the form again. A redirect leaves the browser on a page that is safe to reload.
- **Flash messages.** A redirect loses the variables, so `flash()` stores a message in the session. `showView()` merges it into the next page and deletes it, so it shows once.
- **Joining data in the client.** An application holds only a `listingId`. For the table we need the job title, so `UserController::getApplications()` asks the API for each listing. That is one request per row, which is fine for a short list, and a good question for later ("what would you change in the API to avoid it?").
- **`|raw`.** Twig escapes everything, which is why a description written as HTML would show its tags as text. `{{ listing.description|raw }}` switches the escaping off for that one value. It is only safe because the descriptions come from our own seed data. If users could write them, `|raw` would let them put `<script>` in the page (cross-site scripting). Never use it on text a stranger wrote.
- **Colour mode.** `/colour/dark` stores the choice in the session and sends the user back to the page they were on. Bootstrap reads `data-bs-theme` on `<html>`.

## Before you start

You need the login and listings from checkpoint 07. If you skipped it, copy the reference answer over your project:

```sh
cp -R solutions/modules/m5-php/u10-php-and-friends/checkpoints/07-twig-client-layout-and-login/jobapp/. modules/m5-php/u10-php-and-friends/jobapp/
```

Run `composer update` in `client/` if `vendor/` or `lib/` is missing. Keep both servers running.

## Steps

1. Follow along: registration. Write `UserController::register()` (post `email` and `password` to `/user`), and `RouteController::viewRegister()` and `actionRegister()`. On success show the login view with a `success` message. On failure show the register view with the API's `error`. Add the two routes, and turn `register.twig` into a view with `extends` and `block`.

   *Check: register a new person, see "Registration succeeded", and log in. Register the same email again and see the API's message.*

2. The listing page. Write `ListingController::getListing()`, `viewListing()` and the route `GET /listing/[i:id]`, and turn `listing.twig` into a view. Use `|raw` for `description` and `requirements`, and read the Concepts about it first. If the API gives no listing, call `notFound()`.

3. Link the cards. In `listings.twig`, add a "Listing detail" link to `/listing/{{ listing.id }}` and an Apply form (a `POST` to `/action/apply` with a hidden `listingId`).

4. Applying. Write `UserController::apply()` and `RouteController::actionApply()`: call the API, store a `success` or `error` flash message, and redirect to `/applications`. Add the route.

5. The applications page. Write `UserController::getApplications()` (get the applications, then attach each listing) and `viewApplications()`, and turn `applications.twig` into a `{% for %}` table. Show a friendly message when the list is empty.

6. The account page. Write `UserController::getInfo()`, `viewAccount()`, and turn `account.twig` into a view that shows the email, access level and number of applications. Add a log out link to `/action/logout`.

7. Logout. Write `AuthController::logout()` (tell the API, empty `$_SESSION`, `session_destroy()`), and `actionLogout()`: start a new session so a flash message can survive, and redirect to `/login`.

8. Colour mode. Write `setColourMode()`, and the route `GET /colour/[a:colour]`. Only accept `light` and `dark`.

9. Add the remaining routes to `index.php`, in their groups, then try everything: register, log in, apply twice for the same job (the second shows an error), look at your applications and your account, switch to dark mode, log out. *Check: after logout, the back button shows the old page but any link sends you to the login page.*

## Done when

- [ ] You can register, log in, view a listing, apply, see your applications and your account, and log out.
- [ ] Applying twice shows an error, and applying shows a success message once, not again after a refresh.
- [ ] Dark mode stays on as you move between pages.
- [ ] You can explain the risk of `|raw`, and where it is safe.

## Previous / Next

Previous: [07 The Twig client: layout and login](../07-twig-client-layout-and-login/README.md). Next: [09 Self-study](../09-self-study/README.md).
