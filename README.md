# Smart Image Matcher for Teme

Name a picture after an article, upload it, and it becomes that article's featured image.

`red-fox-diet.jpg` goes to the article at `/red-fox-diet/`. It works in either order: write the article first, or add the picture first.

## What it does

- **Looks every 15 minutes**, and only at articles and pictures nobody has touched for 15 minutes, so it never changes an article you have open.
- **Ignores what doesn't matter in a name:** capitals, years and seasons (`deer-season-in-ohio-2025-26.jpg` fits "Deer Season in Ohio 2026-27"), sizes, and the number of a second copy.
- **Sets nothing it isn't sure of.** `red-fox.jpg` doesn't go to "Red Fox Diet".
- **Never replaces a featured image,** and never sets a picture again once you take it off.
- **Never publishes your edits.** A published article gets its picture straight away, unless it has edits waiting. Then the picture waits with them.

## What it doesn't do

- **It doesn't know pictures you added before you turned it on.** Teme doesn't let a plugin search the library yet ([temecms/teme#1411](https://github.com/temecms/teme/issues/1411)).
- **It leaves scheduled articles alone** ([temecms/teme#1417](https://github.com/temecms/teme/issues/1417)).
- **It adds no pictures inside articles.** Pictures under headings, a review list and matching with AI are planned, once Teme allows the first point.

## Install

You need Teme 2.12 or later. In Teme, open **Plugins › Add plugin**, find Smart Image Matcher and turn it on.

## Configuration

- **Content types:** which content gets featured images. Posts at first.
- **Update published articles straight away:** turn it off to have every new picture wait in the draft.
- **Filenames never to use:** one a line, such as `logo.png`.

To see what it did, open its runs under **Tools › Jobs**.

## Privacy

Nothing leaves your site. The plugin keeps two tables: the names of the pictures you add, and the addresses of your articles. Removing the plugin's data deletes both.

## Support

[Report a problem](https://github.com/Krafty-Sprouts-Media-LLC/smart-image-matcher-for-teme/issues).

## Licence

GPL-2.0-or-later. Made by [Krafty Sprouts Media](https://kraftysprouts.com).
