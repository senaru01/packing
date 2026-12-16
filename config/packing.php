<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas & ukuran label
    |--------------------------------------------------------------------------
    |
    | Ukuran kertas label thermal printer. Sesuaikan dengan media yang dipakai.
    |
    */

    'company' => env('PACKING_COMPANY', 'PT SARI TAKAGI ELOK PRODUK'),

    'label' => [
        'width' => env('PACKING_LABEL_WIDTH', '100mm'),
        'height' => env('PACKING_LABEL_HEIGHT', '70mm'),
    ],

];
