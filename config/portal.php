<?php

return [

    /*
    | Initial admin account created by the database seeder. Set ADMIN_PASSWORD in
    | the environment; when it is empty the seeder generates a random password.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin SMPN 6 Petarukan'),
        'email' => env('ADMIN_EMAIL', 'admin@smpn6petarukan.sch.id'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
