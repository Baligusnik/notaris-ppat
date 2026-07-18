<?php

return [
    'template_version' => [
        'notarial_deed' => 'notarial-deed-v1',
        'legalization' => 'legalization-v1',
        'waarmerking' => 'waarmerking-v1',
        'bill_protest' => 'bill-protest-v1',
        'ppat' => env('REPERTORIUM_PPAT_TEMPLATE_APPROVED', false) ? 'ppat-v1' : 'ppat-draft-v1',
        'summary' => 'summary-v1',
    ],

    'ppat_template_approved' => env('REPERTORIUM_PPAT_TEMPLATE_APPROVED', false),

    'nihil_text' => 'Pada bulan :month tahun :year, tidak terdapat pencatatan pada Repertorium :type. NIHIL.',

    'storage_disk' => 'private',
];
