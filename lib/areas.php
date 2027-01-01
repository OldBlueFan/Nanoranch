<?php
/**
 * nanoranch — the private areas people can be given access to.
 * Add an entry here and it appears on the People page. In the area's own code:
 *   require $_SERVER['DOCUMENT_ROOT'] . '/lib/auth.php';
 *   nr_require('its-key');       // sends anyone without access to sign in
 */
return [
    'kitchen' => ['name' => 'Kitchen', 'base' => '/space/kitchen', 'url' => '/space/kitchen/vault',
        'roles' => ['member' => 'Member', 'steward' => 'Steward, with downloads']],
    'boston'  => ['name' => 'Boston Begins', 'base' => '/space/boston', 'url' => '/space/boston/',
        'roles' => ['member' => 'Member']],
    'arcana'  => ['name' => 'Weird Arcana', 'base' => '/soul/arcana', 'url' => '/soul/arcana/',
        'roles' => ['member' => 'Member']],
];
