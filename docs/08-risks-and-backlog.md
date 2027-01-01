# 8. Risks, open actions and backlog

Last reviewed: December 31, 2026.

## Risk register

Impact and likelihood are plain judgments, not measurements.

| ID | Risk | Impact | Likelihood | Mitigation today | Next step | Owner |
|---|---|---|---|---|---|---|
| R1 | People, access and favorites are backed up only by hand, to one Mac (first copy 2026-12-26). DreamHost may delete data it judges against policy, and makes no long-term backups | High | Low | Manual copy procedure in `05-operations.md` | Automate an off-host copy; test a restore | Owner to choose where; builder to implement |
| R2 | Every account is in one person's name | High | Certain, eventually | This handbook | Complete the Continuity Kit; share it | Owner |
| R3 | Successors cannot yet take over: they are ordinary members, not admins or stewards, with no Kit and no practice run | High | | Both are on the People page as members | Ask them; add them as admins and stewards; practice run | Owner |
| R4 | A member's email inbox is their key to every area they can open | Medium | Low | Fresh code for downloads and people changes; sessions can be ended centrally | Ask members to use two-step verification on their email; add passkeys | Owner; builder |
| R5 | The public repository shows one personal email address (Boston's earlier list), in the current files and in history. The repository's `CLAUDE.md` is also readable on the website | Low | Certain | Boston's list is no longer used | Remove the list from the file. History keeps it unless the repository is made private or rewritten; decide whether that matters | Owner to decide |
| R6 | Pushing to `main` publishes. A careless commit, or a leaked content-editor token or deploy key, publishes too | Medium | Low | Branch rule; tests; token expires yearly | Consider branch protection on GitHub | Owner |
| R7 | The original archive master is on one Mac | High | Low | Five ZIPs beside it; a full copy on the host; stewards can download | Confirm the Mac is backed up; successors download their copies | Owner |
| R8 | The message form's email path changed on 2026-12-26 and has not been tried live | Low | | Automated tests pass; phone alert is a second channel | Send one test message | Owner |
| R9 | The domain's SPF record may still include DreamHost entries added on 2026-12-25 | Low | Unknown | | Check with `dig +short TXT nanoranch.org`; should list Proton only | Owner |
| R10 | Other members' sign-in codes are visible in the owner's Sent mail | Low | Certain | Codes expire in 10 minutes | Tell members; or move sending to a dedicated service later | Owner |
| R11 | Two copies of the repository on the Mac; the older one is far behind | Low | | Handbook names the right one | Remove `~/nanoranch` when convenient | Owner |
| R12 | Scans of other people's cookbooks are stored | Medium if published | Low | Private Vault only; public shelf limited to Lori's own gallery | Keep the rule when building sharing features | Builder |
| R13 | Third-party pieces can change or disappear: the content-editor script, Google Fonts, DreamHost's PHP versions and plan terms | Low | Medium over years | Script pinned with an integrity hash; no build step | Yearly review | Owner |
| R14 | This handbook drifts from reality | Medium | Medium | Rule: same commit as the change; yearly review | | Whoever makes a change |
| R15 | Unknowns: where the domain is registered and DNS is edited; how the host's publish hook works; whether `seed/`, `hero-spike/` and `memory/` are still needed | Low | | Marked unverified where they appear | Record in the Kit; inspect the hook; decide on the folders | Owner; builder |
| R16 | The website serves source code nobody needs, including the `seed/` server code and `CLAUDE.md`. It is public on GitHub anyway and holds no known secrets | Low | Certain | `docs/` and `lib/` are blocked | Block or remove the rest: step 5 in `10-pick-up-here.md` | Builder |
| R17 | No routine security checks are running yet | Medium | Medium | GitHub alerts and push protection, on since 2026-12-27; automated tests, run by hand | The four-layer programme in `10-pick-up-here.md` | Owner; builder |

## Open actions

For the order to do these in, see `10-pick-up-here.md`.

| # | Action | Who | Status |
|---|---|---|---|
| 1 | Commit and push this handbook | Owner | Done 2026-12-27 |
| 2 | Fill in the Continuity Kit; store it in a shared vault and on paper | Owner | Started 2026-12-26; the family's password manager will hold it |
| 3 | Ask the two successors; then raise them from member to Admin and Kitchen steward | Owner | On hold by the owner's choice (2026-12-26): he will talk with them first |
| 4 | Each successor: practice run and own copy of the archive | Successors | Open |
| 5 | Run the manual backup once now | Owner | Done 2026-12-26 |
| 6 | Decide on automated backups (R1) | Owner | Open |
| 7 | Work through "UAT still to do" in `06-testing-and-release.md` | Owner | Open |
| 8 | Check the SPF record (R9) | Owner | Open |
| 9 | Remove Boston's earlier email list from the repository (R5) | Builder, on the owner's word | Open |
| 10 | Replace the placeholder sentence on Kitchen's landing page with the family's own words | Owner | Open |
| 11 | Delete leftover build files on the Mac: `archive.sqlite.tmp`, `archive.sqlite.tmp-journal`, `.keep` in `kitchen-build/`; and the empty `space/kitchen` folder if it remains | Owner | Open |

## Backlog

Not scheduled. Order within each group is a suggestion.

**Weird Arcana**
- Include `arcana.sqlite` in automated backups when they exist (R1)
- More Major pictures as Majors are added
- A way to plan a spread for a named day, so closed days are judged for that day and not today
- A spread that turns up a Major gives only the Major; revisit if that disappoints

**Kitchen** (requirement numbers from `02-requirements.md`)
- Add a recipe from a phone (K14)
- Structured recipes and scaling (K18); cooking mode improvements (K8)
- "Make my version" (K15)
- Comments, ratings, journal (K16)
- Curation queue; resolve the 32 suggested gallery matches (K17)
- Local text recognition for printed scans (K19)
- Personal exports and a tested restore (K20); cookbook PDF (K21)
- The owner's named test recipes (K22); confirm gallery entries are still live (K23)
- `kitchen.nanoranch.org` redirect (K3); sitemap for public recipes

**Sign-in**
- Passkeys, with email codes as the fallback
- Automated backup of `auth.sqlite`
- Remove the earlier per-area sign-in code once the shared one has run for a while (D-018)
- An invitation that expires if unused

**Site**
- Decide on `seed/`, `hero-spike/` and `memory/`
- Keep `.md` files in the repository from being served on the website
- Self-host fonts
