# 2. Requirements

Last reviewed: January 1, 2027.

What the owner asked for, in his words where possible, and where each item
stands. Sources: the owner's "Build Kitchen" brief of December 25, 2026 (kept
in the Claude project, not in this public repository) and his instructions in
the working sessions of December 25 and 26.

Status: **Done** (live and checked), **Partly**, **Not started**.

## Principles that apply to everything

| ID | Requirement | Status |
|---|---|---|
| P1 | Preservation without possession: Lori's collection gets care and accurate credit; each contributor keeps control of their own work and can leave with it | Partly: preservation and credit are in place; contributor features are not built |
| P2 | Never impersonate Lori, invent recollections or manufacture a family voice. Family writing is left to the family | Done as a rule. One placeholder sentence on the Kitchen landing page is the builder's, awaiting the owner's words |
| P3 | Private material never reaches the public site or repository | Done: archive moved out of the repository; private data lives outside the web folder |
| P4 | The parent brand is always written nanoranch; Kitchen is a product name used without "the" | Done in the product. Note: sender names in email are the owner's choice |
| P5 | Keep it clean and simple. No step-by-step approvals: the builder tests, it goes live, the owner tests in production | In force since December 25 |
| P6 | Anyone the owner names must be able to take over, with an AI assistant's help, or shut everything down responsibly | Partly: this handbook exists; the Continuity Kit and successor practice runs are outstanding |

## Kitchen

| ID | Requirement | Status |
|---|---|---|
| K1 | One permanent address, `/space/kitchen`, with no trailing slash | Done |
| K2 | `/kitchen` redirects to it in one hop, keeping any query string | Done |
| K3 | `kitchen.nanoranch.org` redirects to it | Not started: needs the DreamHost panel |
| K4 | Lori's Gallery (55 entries from her public site) is open to everyone | Done |
| K5 | Everything else is the Vault, for invited family only | Done |
| K6 | Browse and search every source, including scans not yet transcribed | Done |
| K7 | Open the original photo, scan or PDF, with zoom and rotation for viewing | Done |
| K8 | Cooking mode readable at arm's length on an iPad | Partly: large type and tap-to-mark-done; no ingredient scaling because recipes are not yet structured. Not yet tried on an iPad |
| K9 | Clean printing, always light | Done; not yet checked on paper |
| K10 | Favorites, private to each person | Done |
| K11 | Light by default, Dark by choice, remembered, Kitchen only | Done |
| K12 | Stewards can take the whole archive with them | Partly: the five original volume ZIPs download; per-format exports are not built |
| K13 | Public images carry no location or device metadata | Done |
| K14 | Add a recipe: photos from a phone, a note, save in seconds | Not started |
| K15 | "Make my version" with the original kept untouched | Not started |
| K16 | Comments, ratings, "Made it" journal | Not started |
| K17 | Curation queue: duplicates, credits, uncertain transcriptions | Not started |
| K18 | Structured recipes: ingredients, steps, scaling | Not started |
| K19 | Text recognition for scans, on the owner's Mac only; handwriting transcribed by hand | Not started |
| K20 | Personal exports (Markdown, JSON, CSV, offline HTML, print) and a tested restore | Not started |
| K21 | Family cookbook as a printable PDF | Not started |
| K22 | Check the owner's named test recipes (carnitas, Sedona lime bowl, vanilla buttercream, pumpkin cookies, brownies, the chocolate chip cookies marked "USE THIS ONE") | Not started |
| K23 | Confirm all 55 gallery entries are still live on Lori's public site | Not started |

## Weird Arcana

Asked for by the owner on December 31, 2026, by voice. Built on branch
`claude/soul-arcana` and merged to `main` the same evening on the owner's word.
"Built" below means built and tested by the builder; the owner's own checks
are listed in `06-testing-and-release.md`.

| ID | Requirement | Status |
|---|---|---|
| W1 | A private place to keep things to do around Austin, presented as tarot cards, behind the shared sign-in, for the owner and one other person | Built |
| W2 | Cards are drawn from the deck, not browsed by category; the draw decides what happens | Built |
| W3 | Three suits for everyday draws (food, fun, home) and a small stack of Majors for the big things, shuffled in at low odds | Built. Odds are 1 in 12, the builder's choice |
| W4 | Two ways to draw: one card for a short time together, a spread of three (one per suit) for a whole day | Built |
| W5 | One redraw per draw, never on a Major; the card passed on stays in the deck | Built |
| W6 | After a card is done it is retired, or marked back in the deck and returns after about 8 weeks | Built |
| W7 | A played pile with the date each card was done | Built |
| W8 | Either person can add a card on the site; the first list is pasted in once | Built |
| W9 | Keep the nanoranch look; line pictures per suit (a bass, a staff, a small ranch house) and per Major | Built. Pictures are the builder's own drawings of ordinary objects |
| W10 | A card can carry a last day and the weekdays its place is closed, and the deck respects both | Built. The builder's suggestion, accepted by the owner |
| W12 | A reset, with a confirmation, so the deck can be demonstrated more than once | Built January 1, 2027. Keeps every card; clears the table, pledges, rests and played pile |
| W11 | The cards themselves never enter the public repository | Built: they live in `arcana.sqlite` on the host |

## Home page cards

Asked for by the owner on January 1, 2027. "Built" means built and checked by
the builder in a browser at phone and desktop widths.

| ID | Requirement | Status |
|---|---|---|
| H1 | Add, change and remove cards in a conversation with an assistant, by pasting text or pictures or by describing what is wanted, instead of form entry | Built: the method is `11-content-by-chat.md`. Not yet used for a real card |
| H2 | Every card shows a round crop of a picture the owner supplies | Built. Ten of eleven cards have no picture yet and show a round placeholder |
| H3 | Each card's button is either LEARN MORE (opens the card) or GO THERE (goes straight to the destination) | Built. Travel, MaxMalloy.com, Boston Begins and Kitchen are set to GO THERE |
| H4 | A GO THERE card has no panel of its own | Built: no photos, text or message form |
| H5 | The editor at `/admin/` stays as a fallback for manual editing | Built: it has the two new fields |

## Link cards

Asked for by the owner on January 1, 2027: a link to any part of nanoranch,
sent in a message, should show a card with a picture, a title and a sentence.

| ID | Requirement | Status |
|---|---|---|
| L1 | The home page has a card | Built: it had one; its picture's address is now written in full so every app can load it |
| L2 | Soil, Space and Soul each have their own card | Not doing, by the owner's choice (D-034): they are not separate addresses, so their links show the home card |
| L3 | Each sub-site has its own card, using the picture from its home page card | Built for Earth & Cosmos, Kitchen and Weird Arcana. Boston Begins is on hold at the owner's request |
| L4 | Every future sub-site has a card | A rule: see `05-operations.md`, "Link cards" |

## Sign-in and access

| ID | Requirement | Status |
|---|---|---|
| A1 | One sign-in for all of nanoranch | Done |
| A2 | The owner can easily manage who can open which area | Done: the People page |
| A3 | Adding a future private area is easy | Done: one list entry and one check; see `lib/README.md` |
| A4 | Roles are granted explicitly, never by family relationship | Done |
| A5 | An admin does not automatically get into every area or see others' private notes | Done for areas; private notes do not exist yet |
| A6 | Two named family members can act as stewards and step in for the owner | Partly: both were added as ordinary members on December 26; steward and admin roles wait for their agreement |
| A7 | Launch membership is the owner and two family members; only admins invite | Done: all three are on the list. As of the December 26 backup, only the owner had signed in |

## Email

| ID | Requirement | Status |
|---|---|---|
| E1 | Sign-in emails arrive without an authentication warning | Done: confirmed by the owner December 26 |
| E2 | A sturdy, long-term way to send mail from the site | Done: one mailer, Proton, signed |

## Operations and continuity

| ID | Requirement | Status |
|---|---|---|
| O1 | Requirements, decisions and security considerations are documented thoroughly | Done: this handbook |
| O2 | Documentation is stored safely and reachable by successors | Partly: public handbook here; private Continuity Kit to be completed by the owner |
| O3 | QA, UAT and future development can rely on the notes | Done: `06-testing-and-release.md` |
| O4 | Automated, off-host, tested backups | Not started: see risk R1 |
| O5 | The site can be run five years from now without a development project | Partly: no build step, few dependencies; yearly calendar in `05-operations.md` |
