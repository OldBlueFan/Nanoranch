<?php
/**
 * Kitchen — private configuration. Copy to ~/kitchen-private/config.php on
 * the host and fill it in there. The real file never goes in git.
 *
 * To add or remove someone, edit 'members' and save. Removing an address
 * signs that person out within a few seconds, on every device.
 * Roles: 'steward' can also download the complete archive; 'member' cannot.
 */
return [
    'members' => [
        'you@example.com'     => ['name' => 'Your name', 'role' => 'steward'],
        // 'someone@example.com' => ['name' => 'Their name', 'role' => 'steward'],
    ],
    // Should exist as a real address or alias on the domain so mail is accepted.
    'mail_from'      => 'kitchen@nanoranch.org',
    'mail_from_name' => 'Kitchen',
    'contact'        => '',          // optional Reply-To for sign-in emails
    'session_days'   => 30,
];
