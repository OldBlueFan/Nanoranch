<?php
/**
 * nanoranch — the private areas people can be given access to.
 * Add an entry here and it appears on the People page. An optional 'card'
 * (title, description, image) is what a link to the area shows when it is
 * shared in a message: the sign-in page carries it for signed-out visitors,
 * so anyone with the link can read it. Put nothing private in it.
 * In the area's own code:
 *   require $_SERVER['DOCUMENT_ROOT'] . '/lib/auth.php';
 *   nr_require('its-key');       // sends anyone without access to sign in
 */
return [
    'kitchen' => ['name' => 'Kitchen', 'base' => '/space/kitchen', 'url' => '/space/kitchen/vault',
        'roles' => ['member' => 'Member', 'steward' => 'Steward, with downloads']],
    'boston'  => ['name' => 'Boston Begins', 'base' => '/space/boston', 'url' => '/space/boston/',
        'roles' => ['member' => 'Member']],
    'arcana'  => ['name' => 'Weird Arcana', 'base' => '/soul/arcana', 'url' => '/soul/arcana/',
        'roles' => ['member' => 'Member'],
        'card' => ['title' => 'Weird Arcana', 'image' => '/img/share/weird-arcana.jpg',
            'description' => 'A deck of cards for deciding what to do next. Draw one and see where the day goes.']],
];
