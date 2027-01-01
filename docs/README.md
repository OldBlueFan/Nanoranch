# nanoranch handbook

Everything a person or an AI assistant needs to run, test, extend, hand over
or shut down the digital side of nanoranch. Last reviewed: January 1, 2027.

**This folder is the source of truth.** A copy is kept in the owner's Claude
project ("nanoranch", under `handbook/`). If the two differ, this folder wins.

## Read this first

| You are | Read, in order |
|---|---|
| Stepping in for the owner | `07-continuity.md`, then `01-system-overview.md`, then `05-operations.md` |
| Testing a change (QA or UAT) | `06-testing-and-release.md`, `02-requirements.md` |
| Building something new | `01-system-overview.md`, `04-security.md`, `03-decisions.md`, then `CLAUDE.md` and `lib/README.md` |
| Resuming administration or security work | `10-pick-up-here.md` |
| An AI assistant | All of the above, starting with "Rules for AI assistants" below |

## What is in here

| File | What it answers |
|---|---|
| `01-system-overview.md` | What exists, where it runs, where the data is |
| `02-requirements.md` | What the owner asked for, and what has been delivered |
| `03-decisions.md` | What was decided, when, why, and what was turned down |
| `04-security.md` | How access is protected, where secrets live, known risks |
| `05-operations.md` | How to do each routine job, and the yearly calendar |
| `06-testing-and-release.md` | Automated checks, hands-on checks, release steps |
| `07-continuity.md` | Stepping in, handing over, and shutting down responsibly |
| `08-risks-and-backlog.md` | Open risks, open actions, and work not yet done |
| `09-changelog.md` | What went live, and when |
| `10-pick-up-here.md` | Next steps for administration and security, and the plan for security sweeps |
| `11-content-by-chat.md` | How home page cards are added, changed and removed in a conversation with an assistant |

## What is deliberately not in here

This repository is public. The handbook therefore holds **no passwords,
tokens, keys, personal email addresses or account numbers**, and never will.

Those live in the **Continuity Kit**, a private document the owner keeps
outside this repository. It lists every account nanoranch depends on, who
holds it and where its credentials are stored. `07-continuity.md` describes
what it contains and where copies should be. Without it, this handbook
explains the system but cannot open it.

## Keeping it true

1. A change to the site changes the handbook in the same commit.
2. `03-decisions.md` and `09-changelog.md` are append-only. Correct a past
   entry by adding a new one that refers to it.
3. Every claim is either verified or marked **unverified**. Do not write down
   what you assume.
4. Update "Last reviewed" in any file you touch.
5. Review the whole handbook once a year (see the calendar in
   `05-operations.md`).

## Rules for AI assistants

1. **Pushing to `main` publishes to the live site within about a minute.**
   Work on a branch. Merge to `main` only when the owner or an admin says to.
2. **Never put private material in this repository**: no member emails, no
   secrets, no family archive content, no database files. Tests use invented
   data only.
3. **One sign-in, one mailer.** Private areas use `lib/auth.php`. Email goes
   through `lib/mailer.php`. Do not write a second gate or call `mail()`.
4. **The family archive is read-only.** Never modify, move or delete it.
5. **Ask before anything that reaches other people or cannot be undone**:
   sending invitations, removing a person, deleting data, changing DNS,
   cancelling a service.
6. **Say what you verified and what you did not.** The owner tests in
   production; your report is what tells them where to look.
7. Never impersonate Lori, and never invent recollections, quantities or
   credits for the recipe collection.
8. When you finish, update this handbook.
