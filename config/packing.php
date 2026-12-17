<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas & ukuran label
    |--------------------------------------------------------------------------
    |
    | Printer thermal autocut, kertas roll 80mm. Sisi pendek label = lebar kertas,
    | panjang label proporsional (label standar 109mm, label special 139mm).
    | Label dicetak diputar 90° supaya sisi panjangnya searah keluarnya kertas;
    | set PACKING_LABEL_ROTATE=false bila driver printer sudah memutar sendiri (landscape).
    | Bila tepi label terpotong (area cetak printer 80mm umumnya 72mm), set PACKING_LABEL_PAPER_WIDTH=72
    | dan seluruh label diperkecil proporsional.
    |
    */

    'company' => env('PACKING_COMPANY', 'PT SARI TAKAGI ELOK PRODUK'),

    'label' => [
        'paper_width' => (float) env('PACKING_LABEL_PAPER_WIDTH', 80),
        'rotate' => (bool) env('PACKING_LABEL_ROTATE', true),

        /*
         * Tulisan kecil di bawah nama perusahaan (label standar) & di bawah PIC (label special), per line.
         */
        'version' => [
            'adm' => env('PACKING_LABEL_VERSION_ADM', 'SPR ADM EXPORT Ver.2.0'),
            'tmmin' => env('PACKING_LABEL_VERSION_TMMIN', 'SPR STEP TMMIN CEVD Ver.6.0'),
            'export7l' => env('PACKING_LABEL_VERSION_TMMIN', 'SPR STEP TMMIN CEVD Ver.6.0'),
        ],
    ],

];
