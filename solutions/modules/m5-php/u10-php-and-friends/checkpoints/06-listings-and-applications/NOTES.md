# Notes: Unit 10 checkpoint 06

Differences from the slides:

- **`Listing::get()`** returns `null` for a missing id, and the controller answers `404`. The slides return an empty array and the response is `200`.
- **`apply`** checks that `listingId` is a positive number (`400`), that the listing exists (`404`), and turns a repeat application into `409` through the `UNIQUE (userId, listingId)` index. The slides insert whatever they get.
- **Application privacy.** `Application::get()` puts the user id in the `WHERE` clause, so another user's application is a `404`. The slides' `get` takes only the application id, so any logged-in user can read any application by guessing ids.
- **Read-back.** `apply` loads the new application again so the response has the `appDate` the database set.
- **Order.** Listings and applications are returned newest first. The slides do not say.
- **Connection.** Static methods fetch the connection themselves, as in checkpoint 04. The slides' `Application` and `Listing` methods do not.
