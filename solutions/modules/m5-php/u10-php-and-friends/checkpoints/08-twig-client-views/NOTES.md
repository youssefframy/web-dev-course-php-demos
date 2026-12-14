# Notes: Unit 10 checkpoint 08

Differences from the slides:

- **`|raw`.** Descriptions are HTML, so the listing page prints them unescaped. The README explains that this is only safe because the text is ours (the seed data). If a stranger could write a listing, it would be a cross-site scripting hole, and the text should be cleaned (for example with an HTML allow-list library) before it is shown.
- **Post, redirect, get.** After applying, the answer stores a flash message in the session and redirects to `/applications`. The slides render the page in the same request, so a refresh applies again. The API's `409` would catch it, but the user would see an error.
- **Messages.** The API's own `error` text (for example "You have already applied for this job.") is shown, because these messages are written for users. A message from an unexpected failure is not shown.
- **Not found.** An unknown listing id shows a `404` page. An unknown address shows one too.
- **Colour mode.** `setColourMode()` accepts only `light` and `dark`, and goes back to the page the user was on using only the path and query of the `Referer`.
- **Logout** tells the API, then destroys the session, and starts a new one so the "logged out" message can be shown.
- **Applications table.** It makes one API call per application to get the listing. The README raises this as a question.
