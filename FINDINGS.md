# FINDINGS

What Smart Image Matcher needs from Teme and can't do yet. Where one of these
limits the code, put a comment there with the issue's link.

Checked against Teme 2.14.0 (24/12/2026).

| Issue | Kind | Finding | Until it's fixed |
|---|---|---|---|
| [temecms/teme#1411](https://github.com/temecms/teme/issues/1411) | wall, blocking | A plugin can't list or search the files already in the media library. `MediaWriter` only adds, and the `media.read` hooks tell only of files that change. | Version 1.0 knows only pictures added while it is on (`Storage\Index`), and says so. `src/Library/Candidates.php` carries a comment with this link, for the class that will read the library. No workaround. |
| [temecms/teme#1411](https://github.com/temecms/teme/issues/1411#issuecomment-8040733945) (comment) | wall | A plugin's own page can't show a library picture: the kit has a picker but no thumbnail, and no contract gives a preview address. | The Review page waits. |
| [temecms/teme#1417](https://github.com/temecms/teme/issues/1417) | wall | `ItemSnapshot` doesn't say which revision is scheduled. Teme publishes that exact revision, so a later change is left out of it. | Scheduled articles are left alone and counted. |
| [temecms/teme#1418](https://github.com/temecms/teme/issues/1418) | wall | `ContentWriter::change()` takes no revision ID, so an edit saved between a plugin's read and its write can be overwritten. | Read again just before writing, and stop if the revision changed. A small gap remains. |
| [temecms/teme#1419](https://github.com/temecms/teme/issues/1419) | wall | Published articles that are private or behind a password are in neither `published()` nor `queue()`, so a plugin can't find them. | Runs miss them, and the Run page says so. |
