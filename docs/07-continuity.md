# 7. Continuity: stepping in, handing over, shutting down

Last reviewed: December 27, 2026.

For the day the owner cannot run nanoranch's digital side, briefly or for
good. Written for a family member with no technical background, working with
an AI assistant.

## Who holds what today

| Role | What it can do | Held by |
|---|---|---|
| Owner | Holds every account: hosting, domain, source code, email. Pays the bills | Max |
| Admin | Manages who can open what, on the People page | Max |
| Kitchen steward | Opens the Vault and downloads the whole recipe archive | Max |
| Successors | Intended to hold admin and steward roles and a copy of the Continuity Kit | Two family members, named in the Kit. Added as ordinary members December 26; **not yet admins or stewards** (risk R3) |

## What a successor needs

1. **The Continuity Kit.** A private document, not in this repository. It
   lists every account, the identity it is registered under, where its
   password and recovery codes are kept, renewal dates, and the owner's
   wishes. Copies belong in a shared password-manager vault and on paper with
   each successor. **This handbook is useless for taking over without it.**
2. **Their own sign-in** at `nanoranch.org/account/`, with Admin ticked, set
   up while the owner is available.
3. **Their own copy of the recipe archive**, downloaded from Kitchen's "Take
   the archive with you" page. It opens offline with no account. This is the
   one protection that depends on no company.
4. **One practice run**: sign in, open the People page, download a volume,
   open it offline, read this file.

## If you are stepping in

Nothing needs doing in a hurry. The site runs unattended. In order:

1. **Find the Kit.** Do not guess at passwords or ask a support desk to reset
   them before reading it.
2. **Check the bills.** Hosting and the domain renew yearly. If either lapses
   the site goes dark, and a lapsed domain can be bought by a stranger. The
   Kit has the dates and where the payment card is set.
3. **Secure your copy of the archive** (item 3 above) if you have not already.
4. **Protect the email.** The domain's mailboxes are at Proton. Other
   accounts send their password resets there, so whoever controls that
   mailbox controls the rest.
5. **Then decide**: keep it running, hand it to someone else, or shut it down.

## Keeping it running

The minimum is small: pay the two yearly bills, renew one GitHub token a year
if you use the home-page editor, and follow the calendar in
`05-operations.md`. Everything else can wait indefinitely.

## Working with an AI assistant

Any capable assistant can help, given this repository. Start with:

> I am responsible for the website nanoranch.org. Its handbook is in the
> `docs` folder of the public GitHub repository OldBlueFan/Nanoranch. Read
> `docs/README.md` first and follow its rules for AI assistants. I am not
> technical. Explain each step in plain language, tell me what you verified
> and what you could not, and ask me before anything that sends messages to
> other people, deletes anything, or cannot be undone. Here is what I want to
> do: ...

Give it access only as needed, and never paste passwords, tokens or the
contents of the Kit into a chat. Where a secret must be entered, the tools in
this repository ask for it directly and hide it.

## Handing over to a new owner

1. Add them on the People page with Admin; have them do the practice run.
2. Transfer or share each account in the Kit: hosting, domain, GitHub
   repository, mail. Each provider has its own transfer process.
3. Replace every secret listed in `04-security.md` so the previous holder's
   copies stop working.
4. Rewrite the Kit in their name. Record the handover in `09-changelog.md`.

## Shutting down responsibly

Take these in order. Each stage is safe to stop at.

**1. Preserve.**
- Make sure at least two people hold the complete recipe archive: the five
  volume ZIPs, checked against the `SHA256SUMS` file inside each.
- The master copy is on the owner's Mac at
  `~/Sites/nanoranch-private/Kitchen`. Do not delete it as part of shutting
  down the website. It is a family keepsake, not a website file.
- Save a copy of `auth.sqlite` and `app.sqlite` from the host if anyone wants
  their favorites or the list of who had access.

**2. Tell people.** Let everyone on the People page know the date, and that
they can download the archive first.

**3. Close the private areas.** On the host, rename `archive.sqlite` and
`auth.sqlite` (see "Switches" in `05-operations.md`). Private pages stop
working; the public home page stays up.

**4. Remove private data from the host.** Delete `~/kitchen-private/` and
`~/nanoranch-private/` only after stage 1 is confirmed by a second person.

**5. Withdraw the keys.** Delete the Proton mail token, the GitHub deploy key
and secret, the content-editor token, the Turnstile widget and the Pushover
application. `04-security.md` lists them.

**6. Decide what stays public.** Options: leave the home page and Lori's
Gallery as a quiet memorial page; replace the site with a single farewell
page; or take the site down. The repository can be archived on GitHub
(read-only) or made private.

**7. The hosting account.** **Do not cancel the DreamHost account to close
nanoranch.** The same account hosts other family websites. Remove this one
site from it, or leave it.

**8. The domain and its email.** This is the step with consequences beyond
the website. Email addresses at nanoranch.org stop working if the domain
lapses or its mail plan ends, and other accounts may use them for sign-in or
recovery. Before letting the domain go, move those accounts to another
address. Consider keeping the domain registered for some years regardless: it
is cheap, and it stops a stranger from taking over the name and receiving
mail meant for the family.

Record what was done, and when, in `09-changelog.md`.
