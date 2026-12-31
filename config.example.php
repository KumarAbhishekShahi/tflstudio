<?php
/* Copy to config.php on the server and fill in. Never commit or share the real config.php. */
return [
    'site_name'   => 'Leap Discovery Studio',
    'base_url'    => 'https://studio.thefinalleap.top',

    // MySQL: mysql:host=HOSTNAME;dbname=DATABASE_NAME;charset=utf8mb4
    'db_dsn'  => 'mysql:host=localhost;dbname=CHANGE_ME;charset=utf8mb4',
    'db_user' => 'CHANGE_ME',
    'db_pass' => 'CHANGE_ME',

    'admin_password_hash' => '',   // password_hash() output

    'whatsapp'  => '',
    'email'     => '',
    'notify_to' => '',

    'debug'     => false,          // true shows raw errors to visitors: use only briefly while debugging
];
