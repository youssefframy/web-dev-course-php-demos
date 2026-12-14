# Notes: Unit 10 checkpoint 01

This checkpoint has no project files: the work is a throwaway `demo/` folder that students build from the README, and the answers to the questions are in the checkpoint's `answers.md`.

Differences from the slides:

- **Libraries.** The slides add a library with `composer require` and then use it. The README uses `nesbot/carbon`, a widely used date library, so that the first dependency is one that does something visible in two lines. Any package would teach the same thing.
- **Case sensitivity.** The slides do not mention it. Step 5 has students rename `Greeter.php` to show that PSR-4 depends on exact file names, which is invisible on a Mac or Windows computer and breaks on the Linux dev container and on servers.
- **`composer dump-autoload`.** Added, because changing the `autoload` section does nothing until Composer rebuilds its class map.
