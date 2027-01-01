# 9. Changelog

Append-only. What reached the live site, and notable operational events.

| Date | What | Commit | Notes |
|---|---|---|---|
| 2026-10-18 | Automatic deploy from GitHub to DreamHost | `c79dbff` | Before this, deploys were manual pushes |
| 2026-11-22 | Home-page cards read from `content/*.json`; content editor at `/admin/`; message form | `5aa2c3d`, `08045be`, `bcce741` | |
| 2026-11-27 | Message form switched on with spam protection | `7cefab7` | |
| 2026-12-25 | Recipe archive moved out of the repository to `~/Sites/nanoranch-private/Kitchen` | none | It had been sitting untracked inside the public repository |
| 2026-12-25 | **Kitchen, Release 1** at `/space/kitchen` | `1e718bc` | 1,352 sources imported with no validation problems. Data uploaded to `~/kitchen-private/` (4.3 GB) |
| 2026-12-26 | **Shared sign-in and signed email** | `fa8bdac` | `/account/` and the People page. Mail through Proton. Kitchen, Boston Begins and the message form moved to the shared mailer |
| 2026-12-26 | Proton mail token saved on the host; shared sign-in switched on | none | Owner is the only person and the admin, with Kitchen and Boston Begins. Owner confirmed emails arrive without a warning |
| 2026-12-26 | Handbook written (`docs/`) | pending | |
| 2026-12-26 | Two family members added on the People page as members of Kitchen and Boston Begins; first manual backup of people and favorites | none | Corrects the earlier entry's "only person", which was true at switch-on. Backup opened and passed an integrity check December 27 |
| 2026-12-27 | Administration and security work paused; pickup guide and security programme written | pending | |
| 2026-12-31 | Home page trimmed to cards with content: two cards hidden in each of soil, space and soul (kept in the editor, "Show on the site" off); new Travel card in soul linking to `/soul/travel/` | pending | Content files only |
| 2026-12-31 | **Weird Arcana** built on branch `claude/soul-arcana`: a private deck at `/soul/arcana/` behind the shared sign-in | pending | Not live until merged to `main`. No cards are in the repository |
| 2026-12-31 | **Weird Arcana** merged to `main` on the owner's word, to be previewed live | `6e566b0` | No one holds the area until the owner grants it on the People page. Its rewrite rules were first exercised by this release |
| 2027-01-01 | Weird Arcana: **Start the deck over**, with a confirmation, for demonstrations | `16340f6` | Clears the played pile for good; cards are kept |
| 2027-01-01 | Weird Arcana look: labradorite horizon, a denser star field with twinkle, and "Weird" set in five faces with a shimmering fill | `90ce49d` | Five small font files added under `soul/arcana/assets/fonts/` |
| 2027-01-01 | Weird Arcana on phones: the top links fold into a tap menu; the star field is thinner and dimmer | `5697ac0` | The menu is a `<details>` element, so still no scripts |
| 2027-01-01 | Weird Arcana: less space between the top links and the title; cards about a third smaller on phones | `46ec50e` | |
| 2027-01-01 | Weird Arcana: the message after an action hovers over the page in a flash of light and leaves after three seconds | pending | CSS only. A form's own error still stays beside the form. With reduced motion the message stays in the page and does not leave |
| 2027-01-01 | Home page cards: round pictures, LEARN MORE or GO THERE per card, and the method for managing cards by chat (`11-content-by-chat.md`). Built on branch `claude/home-cards-chat` | pending | Not live until merged to `main`. Four cards set to GO THERE |
| 2027-01-01 | Home page cards (round pictures, LEARN MORE or GO THERE, content by chat) merged to `main` on the owner's word | `755b67c` | Travel, MaxMalloy.com, Boston Begins and Kitchen now go straight to their destinations |
| 2027-01-01 | Home page content by chat, first day: Boston Begins card hidden; pictures added to Kitchen, Travel and MaxMalloy.com; Weird Arcana card added to soul | `f5c5204`, `74a986d`, `236b1dd` | Content only |
| 2027-01-01 | Link cards for Earth & Cosmos, Kitchen and Weird Arcana; home card's picture address written in full. Built on branch `claude/link-previews` | pending | Not live until merged to `main` |
| 2027-01-01 | Link cards merged to `main` on the owner's word, with his sentences for the home page, Kitchen and Weird Arcana | `e74417c` | The home page's search description now matches its card |
| 2027-01-01 | Home page wording: the line above the mark reads "Rewilding in residence"; the cosmos added to the rewilding sentence; "personal rewilding" becomes "rewilding in residence". Built on branch `claude/home-copy` | pending | The longer line above the mark is kept to one line on phones with tighter letter-spacing |
| 2027-01-01 | Home page wording merged to `main` on the owner's word | `eb5ad3c` | |
| 2027-01-01 | Home page now loads its styles and script with a version tag. The owner's phone had shown the new wording with the old styles, so the top line wrapped off-centre | pending | Change the tag whenever `css/main.css` or `js/main.js` changes; see `CLAUDE.md` |
| 2027-01-01 | Weird Arcana: an "Add a card" button at the foot of The deck | pending | |
| 2027-01-01 | Home page cards sit two to a row on phones, smaller, so a section with several shows several at once; an opened card still takes the full width. Built on branch `claude/smaller-cards` | pending | Desktop unchanged |
| 2027-01-01 | Smaller home page cards on phones merged to `main` on the owner's word | `08a92dd` | |
