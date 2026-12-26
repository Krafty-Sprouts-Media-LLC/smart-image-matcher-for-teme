# Smart Image Matcher for Teme

Smart Image Matcher sets an article's featured image from a picture named after it. Upload `red-fox-diet.jpg`, and it becomes the featured image of the article at `/red-fox-diet/`.

**It knows only the pictures you add while it is on.** Teme doesn't let a plugin search the pictures already in your library yet ([temecms/teme#1411](https://github.com/temecms/teme/issues/1411)).

## Features

- **Matches by name.** The picture's filename is the article's address. Nothing to tag, and nothing to pick.
- **Works in either order.** Add the picture first or write the article first.
- **Ignores what doesn't matter.** Capitals, years and seasons, picture sizes, and the number of a second copy don't count.
- **Sets only what it's sure of.** A name that is only close is left alone.
- **Keeps your choices.** It never replaces a featured image, and never sets a picture again once you take it off.
- **Keeps out of your way.** It changes only articles and pictures nobody has touched for 15 minutes, never one you have open.
- **Never publishes your edits.** An article with edits waiting gets its picture in the draft, and it goes live when you publish.

## What matches

| Article's address | Picture | Result |
|---|---|---|
| `red-fox-diet` | `Red-Fox-Diet.jpg` | Set |
| `red-fox-diet` | `red-fox-diet-2.jpg` | Set, when there is no exact one |
| `deer-season-in-ohio-2026-27` | `deer-season-in-ohio-2025-26.jpg` | Set |
| `red-fox-diet` | `red-fox.jpg` | Left alone |
| `gifts-for-kids-8-10` | `gifts-for-kids-11-12.jpg` | Left alone |

## Requirements

- Teme 2.12 or later.
- Teme's scheduler and queue running, as they do on every normal Teme site.

## Install

1. In Teme, open **Plugins › Add plugin**.
2. Find **Smart Image Matcher** and add it.
3. Turn it on, and agree to what it asks for.

## Usage

1. Name the picture after the article's address. For `/red-fox-diet/`, name it `red-fox-diet.jpg`.
2. Upload it to your media library.
3. Leave the article and the picture alone. The plugin looks every 15 minutes, so the picture is set within about half an hour.

To see what it did, open **Tools › Jobs** and look for "Set featured images from new pictures".

## Configuration

Open Smart Image Matcher from its row in **Plugins**.

| Setting | What it does | At first |
|---|---|---|
| Content types | Which content gets featured images | Posts |
| Update published articles straight away | Off, a published article's new picture waits in its draft | On |
| Filenames never to use | Pictures to leave out, one a line, such as `logo.png` | None |

## What it can access

| It asks to | Why |
|---|---|
| Read your content | To know each article's address, and whether it has a featured image |
| Change your content | To set the featured image |
| Read your media | To learn the name of each picture you add |
| Run jobs | To do the work in the background |

It acts as the administrator who turned it on. Nothing leaves your site. It keeps two tables, one of picture names and one of article addresses, and removing the plugin's data deletes both.

## Not yet

- **Pictures already in your library** wait for [temecms/teme#1411](https://github.com/temecms/teme/issues/1411).
- **Scheduled articles** are left alone until [temecms/teme#1417](https://github.com/temecms/teme/issues/1417).
- **Pictures under headings, a review list and matching with AI** are planned for a later version.

## Problems

**The picture wasn't set.** Check that:

- the filename is the article's address, not only part of it;
- the picture was added after you turned the plugin on;
- the article has no featured image, isn't scheduled, and doesn't already show the picture in its text;
- half an hour has passed since you last saved the article.

**You took the picture off and want it back.** Set it by hand. The plugin won't set the same picture on that article again.

## Support

[Report a problem or suggest something](https://github.com/Krafty-Sprouts-Media-LLC/smart-image-matcher-for-teme/issues).

## Licence

GPL-2.0-or-later. Made by [Krafty Sprouts Media, LLC](https://kraftysprouts.com).
