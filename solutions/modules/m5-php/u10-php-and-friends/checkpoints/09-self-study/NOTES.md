# Notes: Unit 10 checkpoint 09

This is the complete project. The slides give three tasks and no answers, so everything here was written for the course.

- **Withdraw.** `DELETE /application/[i:id]` deletes only when both the application id and the token's user id match, and answers `404` when nothing was deleted. The client posts to `/action/withdraw` and the PHP behind it sends the `DELETE` with cURL.
- **Application count.** `Listing::getAll()` and `get()` add `(SELECT COUNT(*) FROM Application WHERE Application.listingId = Listing.id) AS applicationCount` to the `SELECT`. A listing with no applications shows `0`. A `LEFT JOIN` with `GROUP BY Listing.id` failed on the course's MariaDB (`ONLY_FULL_GROUP_BY` rejects the other selected columns), and an inner join would drop listings with no applications.
- **Admin area.** Login now returns `accessLevel`, and the client keeps it in the session for the menu only. `POST /listing` on the API loads the user's real access level from the database and answers `403` unless it is `admin`, so the check does not depend on what the client says. The listing form takes the logo as a path (for example `/img/harbour-digital.svg`).
- **Trying it.** To become an administrator, set `accessLevel` to `admin` for your user in phpMyAdmin and log in again, since the level is read at login.
- **HTML in listings.** An administrator's description is printed with `|raw` (see checkpoint 08). That is acceptable for a trusted administrator in a course project, and not for a public site.
