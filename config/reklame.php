<?php

return [
    'sheet_csv_url' => env(
        'REKLAME_SHEET_CSV_URL',
        'https://docs.google.com/spreadsheets/d/1EwhKwZOiBbZ2nNfPAz9ZZCF4pNxK7MGU3TKD-p5Ykc0/export?format=csv&gid=997903682'
    ),

    'auto_sync_minutes' => (int) env('REKLAME_AUTO_SYNC_MINUTES', 5),
];

