# krafty-sprouts/smart-image-matcher

Smart Image Matcher for Teme: finds the library picture that fits an article and
each of its headings.

## State

Version 1.0 sets featured images from pictures named after their article, for
pictures added while the plugin is on. The rest of the design waits for
[temecms/teme#1411](https://github.com/temecms/teme/issues/1411). `ArticleMatcher`,
`HeadingScorer`, `RelevanceGuard`, `Decision` and `Library\Candidates` belong to
that part: they are tested, and nothing uses them yet.

## Rules

- **No workarounds.** Where a Teme gap limits the code, put a comment there with
  the issue's link, file it on temecms/teme, and list it in `FINDINGS.md`.
- The matching rules come from the WordPress plugin. Where they differ on purpose,
  `DECISIONS.md` says why.
- `src/Matching` takes plain values and answers plain values: no database, no Teme
  contracts, no settings lookups.

## Where things are

| Path | What |
|---|---|
| `src/SmartImageMatcher.php` | The plugin class: hooks and jobs |
| `src/Jobs/` | Setting featured images, and finding older articles |
| `src/Storage/Index.php` | The only class that uses the database |
| `src/Matching/` | The rules |
| `src/Library/Candidates.php` | What the rules need from the library |
| `docs/superpowers/` | The design and the plan |

## Tests

From this folder, in Git Bash. The rules need no site and no database:

```sh
PHP="$(cygpath "$USERPROFILE")/.config/herd/bin/php84/php.exe"
"$PHP" ../../../vendor/bin/pest --configuration=tests/phpunit.xml
"$PHP" ../../../vendor/bin/pint --config=pint.json --test src tests database
```

`tests/Kit` runs the plugin on Teme with the testing kit, against the database
`smart_image_matcher_test`, never `balafama`. Read *balafama is the only place to
test* in the workshop's AGENTS.md first. Copy balafama's `phpunit.xml` here as
`phpunit.local.xml` (git-ignored), set `DB_PORT` 5432, `DB_DATABASE`
`smart_image_matcher_test`, `REDIS_PORT` 6379 and the bootstrap
`../../../tests/bootstrap.php`, then from balafama:

```sh
DB_DATABASE=smart_image_matcher_test DB_PORT=5432 "$PHP" vendor/bin/pest \
  --configuration=workshop/plugins/smart-image-matcher/phpunit.local.xml \
  workshop/plugins/smart-image-matcher/tests/Kit
```
