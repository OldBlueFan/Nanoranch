# 3. Decision log

Append-only. Newest at the bottom. To change a decision, add a new entry that
names the one it replaces.

"Decided by" says who made the call. Entries marked **builder's default** were
chosen by the AI assistant doing the work and not objected to; the owner can
overturn any of them.

| ID | Date | Decision | Why | Turned down | Decided by |
|---|---|---|---|---|---|
| D-001 | 2026-12-25 | The recipe archive lives at `~/Sites/nanoranch-private/Kitchen`, outside the repository | It was sitting inside a public repository whose `main` branch auto-publishes; one `git add .` would have exposed it | Leaving it in place behind a Git ignore rule | Owner |
| D-002 | 2026-12-25 | Lori's Gallery (the 55 gallery entries) is public; everything else is the private Vault | The gallery is what Lori chose to publish herself; the rest is unreviewed and includes other people's cookbook pages | Fully private launch; a hand-picked public shelf | Owner |
| D-003 | 2026-12-25 | Public means the gallery entry itself. A suggested match with an Evernote note does not make that note public | A title match is not a review | | Builder's default |
| D-004 | 2026-12-25 | Public images are copies with metadata removed; originals stay private | Photos can carry location and device data | | Builder's default |
| D-005 | 2026-12-25 | Backend is PHP with SQLite on the existing DreamHost account. Heavy processing happens on the owner's Mac | No new cost or vendor; the host already supports it; lowest lock-in | A managed backend (Supabase) at about $25 a month | Owner |
| D-006 | 2026-12-25 | Two databases: a read-only catalogue rebuilt from the archive, and a separate one for people's own data | Rebuilding the catalogue can then never disturb favorites | One database | Builder's default |
| D-007 | 2026-12-25 | Two family members are both to be second stewards, pending their agreement | No single point of failure; two other households | One successor; none at launch | Owner |
| D-008 | 2026-12-25 | Launch membership is the owner and those two; only admins can invite | Small enough to test; access does not spread by other people's judgment | Any member can invite | Owner |
| D-009 | 2026-12-25 | Text recognition is local-first; handwriting is transcribed by hand; no outside AI service in the first release | Nothing leaves the Mac; a confident wrong fraction is worse than no transcript | A hosted vision model, which remains a later, separately approved option | Owner |
| D-010 | 2026-12-25 | The automatic deploy stays on; new work happens on branches | Keeps the content editor working; the deploy only fires on `main` | Disabling the deploy workflow during builds | Builder's recommendation, superseded in spirit by D-011 |
| D-011 | 2026-12-25 | No step-by-step approvals. The builder tests, changes go live, the owner tests in production | The owner judged the collection not sensitive enough to justify the overhead | Private previews and per-step sign-off, as the original brief asked | Owner |
| D-012 | 2026-12-25 | Kitchen Release 1 scope: public gallery, Vault sign-in, browse and search, original viewer, cooking mode, print, favorites, themes, steward download | Useful immediately while review continues | Building the full brief before launch | Owner |
| D-013 | 2026-12-25 | Kitchen's code lives in `space/kitchen-app/`; no folder named `space/kitchen` may exist | The web server adds a trailing slash to real folders, which would break the canonical address | A real folder with a site-wide server setting changed | Builder's default |
| D-014 | 2026-12-26 | Site email is sent through Proton's authenticated mail server | The domain's mail is at Proton; mail sent straight from the web server failed the domain's own policy and showed a warning | Adding DreamHost to the SPF record (does not fix it when mail is hosted elsewhere); a separate sending service such as Resend | Owner |
| D-015 | 2026-12-26 | One sign-in for all of nanoranch, with a People page to manage access by area | The owner expects more private areas and wants one easy place to manage them | A separate gate per area, as Boston Begins and Kitchen each had | Owner |
| D-016 | 2026-12-26 | Being an admin does not open any area; access is always granted explicitly | Matches the owner's rule that administrators get no automatic access to others' material | Admins see everything | Builder's default |
| D-017 | 2026-12-26 | Downloading the archive and changing people require a code entered in the last 12 hours | One sign-in means one compromised inbox reaches more; sensitive actions get a fresh check | No extra check | Builder's default |
| D-018 | 2026-12-26 | The earlier sign-ins stay in the code as a fallback, switched off by the presence of `auth.sqlite` | A one-command undo with no redeploy | Deleting the old gates at once | Builder's default |
| D-019 | 2026-12-26 | This handbook lives in the repository as the source of truth; secrets and account details live in a private Continuity Kit outside it | A successor must reach the documentation without the owner's Claude or GitHub login; a public repository must hold no secrets | Documentation only in the owner's Claude project; a separate private repository | Builder's default, at the owner's request for durable documentation |
| D-020 | 2026-12-26 | Public documents refer to successors by role, not by name | Avoids advertising who holds admin rights | | Builder's default |
| D-021 | 2026-12-31 | Weird Arcana is private, behind the shared sign-in, at `/soul/arcana/` | It is for two people | A public page like Earth & Cosmos | Owner |
| D-022 | 2026-12-31 | The cards are data on the host (`~/nanoranch-private/arcana.sqlite`), added through the site; the code holds none | The repository is public; the list is personal | A JSON file in the repository, as Earth & Cosmos uses | Builder's recommendation, accepted by the owner |
| D-023 | 2026-12-31 | The list is pasted in once and then kept on the site with an "add a card" form | Apple Notes offers no way for a website to read a shared note | Syncing from the shared note | Owner |
| D-024 | 2026-12-31 | Deck rules: three suits plus Majors; draw one or a spread; one redraw, none on a Major; done cards are retired or rest 8 weeks | The owner's choices, made by voice | A Major as a fourth suit; unlimited redraws; cards staying in the deck forever | Owner |
| D-025 | 2026-12-31 | A drawn Major cannot be passed on or put back. Accepting it pledges it: it leaves the deck and waits on the front page until done | A Major is a trip that takes planning, so it must not block everyday draws while it waits | Holding the table until the trip happens | Builder's default |
| D-026 | 2026-12-31 | A Major replaces the whole draw, spreads included, at 1 in 12. A card within 21 days of its last day is three times as likely to be drawn. "It didn't happen" clears the table without using the redraw | Keeps Majors rare; gives ending things a fair chance; a full restaurant must not trap the deck. The last is an honour system | | Builder's default |
| D-028 | 2027-01-01 | On Weird Arcana the word "Weird" is set in five unrelated display faces with a moving labradorite fill; the page has about 420 stars, some twinkling, and a horizon in the labradorite colours | The owner asked for a deliberate break from the brand on this one word, and more of the nanoranch sky | Keeping the name in Crimson Pro | Owner |
| D-029 | 2027-01-01 | Those five faces are kept in the repository, each cut down to one letter (about 7 KB in all), not loaded from Google Fonts | Open Font License allows it; no new outside request; the builder could check exactly what ships | Five more Google Fonts requests | Builder's default |
| D-027 | 2026-12-31 | Weird Arcana uses no scripts; the card turn is a CSS animation and every action is a form | Fewer moving parts, a strict content policy, works on any phone | A scripted draw animation | Builder's default |
