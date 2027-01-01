# Sign-in and email for all of nanoranch

- `auth.php`: one sign-in at `/account/`, by emailed code. Admins manage who can open what at `/account/people.php`.
- `areas.php`: the list of private areas and their roles.
- `mailer.php`: the only place the site sends email from (Proton SMTP, signed).
- `auth-tool.php`, `mail-tool.php`: command-line setup and recovery.

Nothing in this folder is an address (`.htaccess` denies it).

## Private files on the host, in `~/nanoranch-private/`

`mail.php` (SMTP token), `auth.sqlite` (people, access, sessions), `messages.php` (message form). Never in git.

## Adding a private area

1. Add it to `areas.php`. It appears on the People page at once. Give it a `card` (title, description, image in `/img/share/`) if a shared link should show one; anyone with the link can read the card, so nothing private goes in it.
2. At the top of its PHP front controller:

   ```php
   require $_SERVER['DOCUMENT_ROOT'] . '/lib/auth.php';
   $person = nr_require('its-key');   // email, name, role
   ```

3. Every file in the area must pass through that check. A static file beside
   the PHP is public. Copy the `.htaccess` in `space/boston/`, which routes
   every request through `index.php`. `soul/arcana/` is the smallest example.

Forms in an area should print `nr_csrf()` in a hidden `csrf` field and check
`nr_post_ok(true)`. For sensitive actions, require `nr_confirmed()` too.

## Commands, on the host

```sh
php ~/nanoranch.org/lib/mail-tool.php setup            # save or replace the token
php ~/nanoranch.org/lib/mail-tool.php test you@you.com
php ~/nanoranch.org/lib/auth-tool.php init             # switch the shared sign-in on
php ~/nanoranch.org/lib/auth-tool.php admin you@you.com   # locked out? make yourself admin
```

**Undo:** `mv ~/nanoranch-private/auth.sqlite ~/nanoranch-private/auth.off` and
Kitchen and Boston Begins go back to their own earlier sign-ins and lists.
**Token leaked:** delete it in Proton, make a new one, run `mail-tool.php setup`.
Back up `auth.sqlite` with the rest of the private data.

## Tests

`lib/tests/run.sh` (email) and `lib/tests/auth.sh` (sign-in). Invented people only.
