<?php

return [
    'temporary_file_upload' => [
        'disk' => 'public',
        'directory' => 'livewire-tmp',
        'rules' => ['file', 'max:10240'],
        'middleware' => null,
    ],
];
