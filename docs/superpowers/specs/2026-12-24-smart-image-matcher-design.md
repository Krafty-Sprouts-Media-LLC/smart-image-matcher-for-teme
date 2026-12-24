# Smart Image Matcher for Teme: design

24/12/2026. Approved by the maintainer the same day. Checked against Teme 2.14.0.

## What it is for

A site has thousands of pictures in its library and thousands of articles that need them. This plugin finds the right library picture for each article and each heading in it, puts the sure ones in, and asks a person about the rest.

It is the Teme version of the WordPress plugin Smart Image Matcher (3.7.13). The matching rules carry over; the WordPress screens and block code don't.

**It works when** someone can start a run over a few hundred articles, come back, and find the obvious pictures in place, a short list to check, and nothing wrong on the live site.

**It has failed if** it does any of these, however good its matches are:

- puts one article's picture in another article;
- publishes edits somebody hadn't finished;
- changes an article nobody asked it to change;
- puts back a picture a person refused.

## Blocked by Teme

**[temecms/teme#1411](https://github.com/temecms/teme/issues/1411): a plugin can't list or search the files already in the library.** The plugin can't work without this and doesn't work around it. Until it ships:

- **only the matching rules and their tests are built**, because they take plain values. Runs, writing, AI and the screens wait, rather than being built on a guess at the reader's shape;
- the one class that will read the library, `Library\LibraryIndexer`, carries a comment with the issue's link;
- the plugin isn't enabled on a site.

It needs from that reader: every image page by page, those changed since a moment, and for each its ID, filename, title, alt text, and **an address for a small preview**. The preview is asked for in a comment on the issue. Without it the Review page can't show pictures, because Teme's kit has a picture picker but no thumbnail for a plugin's page.

**Three smaller gaps, filed on their own:**

- **Which revision is scheduled** ([temecms/teme#1417](https://github.com/temecms/teme/issues/1417)). Teme publishes the exact revision that was scheduled, and `ItemSnapshot` doesn't say which one that is. See "Writing safely".
- **Changing only what was read** ([temecms/teme#1418](https://github.com/temecms/teme/issues/1418)). `ContentWriter::change()` takes no revision ID, so an edit saved between the plugin's read and its write can be overwritten.
- **Finding private and password-protected articles** ([temecms/teme#1419](https://github.com/temecms/teme/issues/1419)). Teme lists neither to plugins once they are published.

`requires.teme` is set to the release that ships #1411. balafama runs 2.2.0 and must be updated to that release before the rest is built; until then nothing can be tried there by hand.

## Version 1.0, without the library reader

26/12/2026. The maintainer chose to list the plugin before #1411 ships. Version 1.0
does the one part Teme allows today; the rest of this design is a later version.

**It sets the featured image of an article from a picture named after it.** Only
pictures added while the plugin is on are known.

- The filename must be the article's address. Years, resized copies and the number
  of a second copy don't count. A filename that only starts the address isn't
  enough: `deer-hunting.jpg` would go to one of fifty articles at random.
- It looks every 15 minutes, at articles and pictures nobody has touched for 15
  minutes, so it never changes an article someone has open.
- It works both ways round: the picture first or the article first.
- An article with a featured image is left alone. So is one that already shows the
  picture in its body, and a scheduled one (temecms/teme#1417).
- It never sets the same picture on an article twice, so removing one is final.
- "Writing safely" below applies: waiting edits are never published.
- Unsure matches are left out, because there is no Review page yet.

## In the full version

1. **Featured images** by filename.
2. **Pictures under headings.**
3. **Runs** over many articles, with progress and a review list.
4. **AI matching** when filenames don't settle it.

## Not in the first version

AI image generation, fal recovery, alt text writing, matching when a picture is uploaded or an article is published, scheduled runs, removing pictures from articles, analytics, command-line commands, a pane in the editor, and bringing old matches or refusals over from WordPress. None is ruled out for later.

## Approaches

**A. Its own index, its own pages (chosen).** A job copies each image's words into the plugin's table and keeps them current. Matching reads that table. Run and Review are pages the plugin draws with Teme's kit. More to build, but the existing rules work unchanged, matching a heading is one quick query, and people see the pictures they approve.

**B. Ask Teme's library for each heading.** No index. Simpler, but the rules need word stems, spelling variants and place names, which a general search won't give. A run over 500 articles would make thousands of searches.

**C. AI for everything.** Fewer rules, but every heading costs money, a site without AI gets nothing, and results change between runs. The WordPress version tried letting AI overrule filenames, and exact matches were lost whenever a call failed (fixed in 3.7.10).

For the screens, Teme can also draw a plugin's tables itself. They show text only, so nobody could judge a picture from them.

## How matching works

The rules come from the WordPress code. The builder ports them with their tests and doesn't redesign them. Source: `src/Domain/Matcher.php`, `Normalizer.php`, `RelevanceGuard.php`, `HeadingLocator.php` and `src/FeaturedImages/FeaturedImageService.php` in the Smart-Image-Matcher repository, at 3.7.13.

### Three outcomes

Every slot (the featured image, or one heading) gets the best picture's score out of 100:

| Score | What happens |
|---|---|
| 90 or more | The picture goes in |
| 70 to 89 | It waits in Review |
| Under 70 | Nothing; counted as "no good match" |

Both numbers are settings.

### Featured image

Compare the article's slug with the picture's filename.

- Clean the filename first: extension, size and copy endings (`-scaled`, `-300x200`, and one number such as `-2`).
- Ignore years and seasons: `2026`, `2026-27`, `2025-2026`, and `26-27` at the end. Only 20xx is a year, so `1911` and `1873` stay. If fewer than two words would be left, change nothing.
- **Exact** scores 100. **Filename starts the slug** scores 96. **Slug starts the filename** scores 88. Anything else is scored by shared words, 92 at most.
- **Only exact and starts-the-slug matches go in by themselves.** Any other match of 70 or more waits in Review, even at 90 or above.
- A picture that has another article's exact name waits in Review too, unless it has this one's.
- Numbers are part of a name. `kids-8.jpg` isn't the start of "kids-8-10".
- An article that has a featured image is left alone, unless the run was told to replace it. It is read from the draft's `featured_image` field, so a picture chosen but not yet published counts.
- When a picture already in the body becomes the featured image, its copies in the body are taken out in the same save, as in WordPress. Pictures inside a gallery stay.

### Headings

- **Which headings:** H2 always; H3 to H6 unless they mostly repeat the H2 above (70% shared words). The choices are this, H2 only, or all.
- Compare the heading's words with the filename, title and alt text, with word stems and US and UK spellings.
- **Refuse a picture from another place:** an article about Ohio never gets a picture named for Texas.
- **Refuse a picture that shares only generic words**, such as "law" or "rules".
- **A heading of one word says too little.** Under "Diet", a picture goes in by itself only when it is about nothing else or shares the article's own topic; otherwise it waits in Review. A heading of only places and generic words, such as "State Laws", gets nothing in that case.
- The word rules are English, so headings are matched only in articles in English. Featured images are matched in every language.
- A heading that already has a picture directly after it is left alone.
- Each picture is used once per article, and the featured image is never repeated in the body. When an article has no featured image yet, its best featured match is kept out of the body.

A heading is known by its level, its text and which repeat of that text it is. Never by its position.

### Another article's picture

A picture belongs to another article when it is that article's featured image, or its filename is an exact or starts-with match for that article's slug. It is then never used, and the next best is tried, five times at most.

- The same article in another year is the same series, not another article.
- The language versions of one article are the same article, so a translation may use its original's pictures.
- Articles in the trash own nothing.
- For the featured image, only the first test applies.
- A picture used as a site-wide placeholder belongs to nobody. In Teme these are named in a setting, since there is nothing to detect them from.

### AI

AI is asked only when a slot has no match good enough to go in by itself, the setting is on, and an administrator has chosen a model in Settings › AI.

- It gets the heading or title, the slug, and up to 20 candidate pictures that already passed the rules above, as words only. It never gets the article's text or the picture files. For a draft this still sends its title and headings, so the task is declared as sending `draft`.
- It answers with picture IDs and scores. An ID that wasn't in the list is ignored.
- **Featured:** its pick always waits in Review.
- **Headings:** its pick goes in only at 90 or more, and only when the word match alone scores 70 or more. Otherwise it waits in Review.
- If the call fails or is refused, the word match stands, and the run says once that AI wasn't available.

This differs from WordPress, where AI replaced word matching for headings. It follows what was agreed: AI only when the filename doesn't settle it.

## Writing safely

All changes to one article are made in one save, so its history shows one new revision for each run.

| The article | What the plugin does |
|---|---|
| Draft, or in review | Saves the pictures in the draft |
| Published, nothing waiting | Saves and publishes, so the pictures go live |
| Published, with edits waiting | Saves in the draft only. The run says "waiting to be published" |
| Published, but private or behind a password | Saves in the draft only, because the plugin can't tell whether edits are waiting |
| Scheduled | Left alone and counted, until Teme says which revision is scheduled |

Teme doesn't list private or password-protected published articles to plugins. A run started from the Run page misses them, and so does the check for another article's picture, unless a hook has told the plugin of them. The Run page says so.

"Nothing waiting" means the working revision and the published revision are the same one. Teme's own quick edit follows this rule. A setting can turn publishing off, so that everything stays in drafts.

The plugin reads the article again just before it writes. If the revision changed since matching, it matches again, once, then leaves the article and says so.

Everything runs as the person who started it. An article they may not edit is skipped; one they may edit but not publish keeps its pictures in the draft.

A picture is placed as Teme's own `image` block, directly after its heading, with its library ID.

## Screens

One entry, **Smart Image Matcher**, under Content, with two tabs. Editors and administrators can open it.

### Run

```
Smart Image Matcher                              [ Run | Review 14 ]

Articles   (•) Missing a featured image   ( ) All   ( ) Chosen ones
Type       [ Posts v ]     Status  [x] Published  [x] Drafts  [ ] In review
Fill       (•) Featured image and headings  ( ) Featured  ( ) Headings
[ ] Replace featured images that are already set

412 articles                                         [ Start run ]
------------------------------------------------------------------
Running: 180 of 412                                      [ Stop ]
96 pictures added · 41 to review · 38 no good match · 5 skipped
```

- The count shows before anyone starts.
- Only one run goes at a time. A second one waits its turn, and the page says whose run is ahead.
- Stopping keeps what is done.
- Each skipped article is listed with its reason.
- "Replace" is off each time the page opens.

### Review

```
Grizzly bear diet in Montana                          Published
  Under "What do grizzlies eat in spring?"
  [picture]  grizzly-eating-berries.jpg     78 · shares: grizzly, eat
             [ Use ]  [ Not this one ]  [ Choose another ]

  Featured image
  [picture]  montana-grizzly.jpg            85 · picked by AI
             [ Use ]  [ Not this one ]  [ Choose another ]

[ Use all on this page ]                           1-20 of 41
```

- Grouped by article, newest first, 20 cards a page.
- **Use** puts it in, by the rules in "Writing safely".
- **Not this one** is remembered: that picture is never offered for that slot again.
- **Choose another** opens Teme's picture picker. A person's own choice skips the matching rules.
- A card whose heading or picture has gone is dropped, with a line that says so.

### Posts list

**Match images** in each row's menu and in the bulk bar, up to 100 articles. It starts a run on those articles: featured image and headings, replacing nothing, and publishing as the setting says. Teme's confirm question says that live articles may change.

Teme shows list actions to everyone who can edit an item. When someone who can't open the plugin's pages uses it, the job stops at once and says who can.

### Settings

- Score to insert, score to review, which headings.
- Content types the plugin works on (Posts at first).
- Publish changes to published articles (on).
- Use AI (off).
- Filenames never to use; placeholder pictures.
- Place names (US states and DC at first) and generic words.

## What it keeps

| Table | What it holds |
|---|---|
| `smart_image_matcher_images` | Each image's ID, filename, title, alt text, cleaned slug and word stems |
| `smart_image_matcher_articles` | Each article's ID, type, status, slug without years, and featured image |
| `smart_image_matcher_runs` | Each run: who, choices, counts, state |
| `smart_image_matcher_run_items` | Each article in a run and how it ended |
| `smart_image_matcher_matches` | Each suggestion: article, slot, picture, score, how it was found, and whether it waits, was used or was refused |

- **Keeping current:** a first long job reads the whole library and all articles. After that, Teme's media and content hooks update single rows. A daily job catches what hooks missed, since imports aren't announced to plugins.
- A run can't start until the first read has finished. The Run tab shows its progress.
- Runs are deleted after 90 days. Refusals stay until the article or picture is deleted.

## How work is cut up

A run is a chain of short jobs. Each takes a few articles, writes what it did, and queues the next, because Teme stops a job after 75 seconds. Each step can safely run twice: an article marked done is skipped, and a heading that has a picture gets no second one.

With AI on, each article can mean many requests, and Teme allows a plugin 120 an hour unless an administrator raises it. The run carries on without AI once that is used up, and says so.

## Limits to meet

- Matching one heading against 20,000 images: under 100 ms, by looking up word stems first and scoring only what they find.
- Every page read: under Teme's 250 ms.
- Teme's workshop rules: contracts only, no other Composer libraries, no real keys, tests only against `smart_image_matcher_test`.

## Tests

- The matching rules, ported with the WordPress cases, each past bug included: years and seasons, `1911`, bare `26-27`, trashed owners, another article's picture, place conflicts, repeated headings.
- Each row of "Writing safely", above all that waiting edits are never published.
- Running a step twice changes nothing the second time.
- AI refused, failing, and answering with an unknown ID.
- By hand on balafama: a run, a review, and the article opening cleanly in the editor.

## Calls made here, open to change

1. The name is Smart Image Matcher, chosen by the maintainer. The code is `smart-image-matcher` and the package `krafty-sprouts/smart-image-matcher`.
2. Pictures go live on published articles straight away, as in WordPress, unless edits are waiting.
3. Scheduled articles are left alone for now.
4. Headings are matched in English only.
5. A picture that becomes the featured image is taken out of the body.
6. No editor pane in the first version.
7. AI is off until someone turns it on.
8. Refusals and matches from the WordPress plugin aren't imported.
9. Two WordPress bugs, found while planning, aren't carried over. It drops every number at the end of a filename, so `gifts-for-kids-11-12.jpg` goes into "gifts-for-kids-8-10"; and it never matches wolves to wolf, or geese to goose.

## Left to the builder

Class layout beyond `LibraryIndexer`, table columns and indexes, how many articles go in one step, exact wording, and the look of the two pages within Teme's kit.
