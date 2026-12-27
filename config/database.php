<?php

$directory = env('NERACA_DATA_DIR', storage_path('accounting'));
$sqlite = [
    'driver' => 'sqlite',
    'prefix' => '',
    'foreign_key_constraints' => true,
    'busy_timeout' => 5000,
    'transaction_mode' => 'IMMEDIATE',
];

return [
    'default' => 'company',
    'connections' => [
        'company' => $sqlite + ['database' => $directory.'/company.sqlite'],
        'demo' => $sqlite + ['database' => $directory.'/demo.sqlite'],
    ],
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
];
