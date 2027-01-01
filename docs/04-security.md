# 4. Security

Last reviewed: January 1, 2027.

No secret values appear in this file. It records what protects what, where
secrets are kept, and what risks were accepted knowingly.

## What is being protected, and from whom

| Asset | Why it matters | Main threats |
|---|---|---|
| The Vault: family recipes, scans, personal notes, three voice recordings | Private family material; many scans are pages from other people's cookbooks and may not be republished | A visitor guessing addresses; a leaked sign-in; an accidental commit |
| The archive master on the owner's Mac | Irreplaceable | Disk failure; accidental deletion; accidental publication |
| The people list and who can open what | Controls everything else | A compromised admin inbox; a tampered database |
| The ability to send email as nanoranch.org | Could be used to impersonate the family | A leaked mail token |
| The ability to publish to the site | Defacement, or publishing private files | A leaked GitHub token or deploy key |

The realistic adversaries are automated scanners, a curious stranger, and
honest mistakes. This is a family site, not a target of determined attackers,
and the design is proportionate to that.

## The boundaries

1. **Public repository, public web folder.** Anything in Git is public twice.
   Private data and secrets live in folders beside the web folder, never in it.
2. **Access is decided on the server**, on every request, including for every
   image and file. Nothing private is protected only by being unlinked.
3. **The browser is not trusted.** Text from the archive is escaped before
   display and images from outside addresses are never loaded. Kitchen and
   the account pages also send a strict content security policy.

## Sign-in

| Property | How |
|---|---|
| No passwords | A six-digit code is emailed; it lasts 10 minutes and allows 5 tries |
| A code only works where it was requested | The requesting browser gets a random cookie; the code is stored against it |
| The site does not reveal who has an account | Same reply and same waiting time for any address |
| Guessing and flooding are limited | Per-connection and per-address limits on code requests |
| Sessions can be ended centrally | The cookie holds a random token; only its hash is stored; deleting the row ends the session |
| Sessions expire | 30 days idle, 180 days at most |
| Sensitive actions need a recent code | Archive downloads and the People page: within 12 hours |
| Forms cannot be submitted from other sites | A per-session token on every form, plus an origin check |
| Removing access is immediate | Checked against the central list on every request |
| The site cannot be left without an admin | The last admin cannot be removed or demoted |
| Changes are recorded | Who changed whose access, and sign-ins, in an activity log on the People page |

Cookies are marked secure, HTTP-only and same-site, and use the `__Host-`
prefix on the live site.

**The limit of this design: a person's email inbox is their key.** Whoever
can read someone's mail can sign in as them. Members should protect their
email account with two-step verification. Passkeys are the planned
improvement.

## Email

Sign-in codes and message-form mail go out through Proton's mail server over
an encrypted, certificate-verified connection, signed in with a token that
can send as one address only and cannot read mail. If sending fails, the site
reports failure; it never falls back to unsigned mail.

Known side effect: Proton keeps a copy of each sent message in the owner's
Sent folder, so the owner can see other members' codes. They expire in ten
minutes. Members should be told.

## Kitchen

- Public pages show only sources marked public. A Vault record cannot be
  reached through a gallery address.
- Previews are served only if the file belongs to a public source or the
  visitor has Kitchen access. Originals are never public.
- Voice recordings are hidden from everyone except stewards until reviewed.
- Vault pages tell search engines not to index them and tell browsers not to
  cache them.

## Weird Arcana

- Every address under `/soul/arcana/` is answered by one file that asks the
  shared sign-in first. Only its stylesheet is served directly.
- The cards, draws and played pile are in `~/nanoranch-private/arcana.sqlite`,
  outside the web folder and the repository. Anyone granted the area can add,
  change and remove cards; there is one role.
- Every form carries the session token and is refused from another site.
  Pages send a content policy that allows no scripts, and tell browsers and
  search engines not to cache or index them.
- The area's name appears in this public repository. Its contents do not.

## Link cards

An area listed in `lib/areas.php` may carry a `card`: a title, a picture and
one sentence. The sign-in page shows it, as hidden page information, to any
signed-out visitor sent there from that area, so that a link shared in a
message looks right. Anyone with the link can therefore read those three
things. Keep them free of names, places and anything else private. The
pictures are public files in `img/share/`. Weird Arcana has a card; Boston
Begins and Kitchen's Vault do not.

## Where secrets live

Values are never written here. "Kit" means the private Continuity Kit.

| Secret | Kept in | Who can replace it | If it leaks |
|---|---|---|---|
| Proton mail token | `~/nanoranch-private/mail.php` on the host | Owner, in Proton settings | Delete it in Proton; make a new one; run `mail-tool.php setup` |
| Sign-in database | `~/nanoranch-private/auth.sqlite` on the host | | Sign everyone out (delete the `sessions` rows) and review the People page |
| Message-form secrets (Turnstile, Pushover) | `~/nanoranch-private/messages.php` on the host | Owner, in those services | Regenerate in each service; update the file |
| Kitchen form-signing key | `~/kitchen-private/secret.key` on the host | Created automatically | Delete it; a new one is made |
| Deploy key | GitHub repository secret `DREAMHOST_SSH_KEY`; private half also on the owner's Mac | Owner | Remove its public half from the host's authorized keys; create a new pair |
| Owner's own SSH access to the host | The owner's Mac | Owner | Remove the key on the host |
| Content-editor token (GitHub, write access to this repository) | The owner's password manager; expires yearly | Owner, in GitHub settings | Delete it in GitHub |
| Logins: DreamHost, GitHub, Proton, domain registrar, Cloudflare, Pushover | Listed in the Kit | Owner | Change the password; check for changes made |

## Risks accepted knowingly

| Risk | Why it is accepted |
|---|---|
| Shared hosting: DreamHost staff, and a flaw in their isolation, could expose files; data is not encrypted at rest | Proportionate for family recipes; D-005 |
| The repository is public, including the design of the sign-in | Security does not depend on the code being secret; no secrets are in it |
| Emailed codes are weaker than passkeys | Familiar, no passwords to manage; passkeys planned |
| Pages load fonts from Google, which sees visitors' addresses | Existing site practice; could be self-hosted later |
| Other people's cookbook pages are stored | Kept in the private Vault only; never published |

## Open security items

Tracked with owners and dates in `08-risks-and-backlog.md`: only a
manual backup of the people and favorites databases (R1); one email address visible
in the public repository and its history (R5); unneeded source files served
on the website (R16); no routine security checks yet (R17). The plan for
ongoing checks is in `10-pick-up-here.md`.

## If something goes wrong

| Situation | First step |
|---|---|
| A member's email was compromised | People page: "Sign out everywhere" for them, then remove or re-add |
| The owner's email was compromised | Secure the mailbox first. Then, on the host: `php ~/nanoranch.org/lib/auth-tool.php admin <address>` to restore an admin, and review the activity log |
| A secret was committed to the repository | Treat it as leaked: replace it at once. Removing it from history is secondary |
| Private files were published | Take Kitchen offline (see `05-operations.md`), remove the files, then investigate |
| The site was defaced or the host compromised | Rename the private folders' databases to take private areas offline; change DreamHost and GitHub passwords; replace the deploy key and mail token; redeploy `main` |
