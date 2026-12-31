<?php
/*
 * Access-gate settings — read by tfl-gate.php. Copy to tfl-gate.config.php on the server and fill in.
 * The real tfl-gate.config.php is private: it is git-ignored and blocked from the web by .htaccess.
 * Make a new user/key pair with:  php tfl-gate.php --set-key   (paste the printed hash below)
 */
return [
    'enabled'   => true,             // set false to switch the login off for this site
    'site'      => 'studio',
    'title'     => "The Final Leap Studio",
    'mode'      => 'app',      // 'app' = PHP app calls tflg_enforce(); 'static' = .htaccess routes everything through tfl-gate.php
    'base_path' => 'auto',
    'user'      => 'CHANGE-ME',
    'hash'      => '',              // bcrypt of the access key, from: php tfl-gate.php --set-key
    'secret'    => '',              // 64 random hex characters; signs the login cookie. Change it to log everyone out.
    'ttl'       => 43200,           // login lasts this many seconds
    'exempt'    => [],
];
