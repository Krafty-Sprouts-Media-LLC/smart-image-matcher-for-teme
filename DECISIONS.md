# Decisions

## D-01 Numbers are part of a name (24/12/2026)

WordPress takes every small number off the end of a filename, so
`gifts-for-kids-11-12.jpg` became `gifts-for-kids` and went into
"gifts-for-kids-8-10". Here only one digit comes off, for a second copy such as
`photo-2.jpg`, and only when what is left is the article's exact name. Sizes come
off filenames, never addresses, and only at three digits or more: `10x42` is a
pair of binoculars.

## D-02 Plurals find their singular (24/12/2026)

WordPress left irregular plurals as they were, so "Gray Wolves" scored 67 against
`gray-wolf.jpg`, and it turned doves into "dof". Here wolves, geese, mice and
children find their singular, and a word ending in "-ves" loses only its "s"
unless it is in the list.

## D-03 Each word has one form (24/12/2026)

WordPress added the other spelling beside a word, so "color" counted twice, and
the check for a shared topic didn't know both. Here a word is singular and in
American spelling everywhere, an index included. Phrases are compared word by
word: "Black Bear" is not the start of `black-bearded-dragon.jpg`.

## D-04 A heading of one word isn't trusted alone (24/12/2026)

WordPress put `grizzly-bear-diet.jpg` under "Diet" in an article about red foxes.
Such a picture now waits in Review unless it is about nothing else, or shares the
article's own topic. Headings of only places and common words get nothing.

## D-05 A picture with another article's exact name waits (24/12/2026)

By the design, `red-fox.jpg` could go to "red-fox-den-facts" when that article ran
before "red-fox". It now waits in Review.

## D-06 Every script is read (24/12/2026)

WordPress saw only a to z, so two names in Hindi with the same year were the same.
Letters of every script are kept, and accents become plain letters.
