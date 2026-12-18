<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Promotion name
    |--------------------------------------------------------------------------
    |
    | Shown on the public pages people see after scanning a QR code.
    |
    */

    'name' => env('PROMO_NAME', 'Yara Christmas Lucky Draw'),

    // The brand, as it appears in sentences ("purchase a Yara …").
    'brand' => env('PROMO_BRAND', 'Yara'),

    // Shown under the logo on every lucky draw screen.
    'tagline' => env('PROMO_TAGLINE', 'Christmas Lucky Draw'),

    // The pack the QR card is inside, as customers know it. Used in "How to Join",
    // the Terms & Conditions and the "code not found" screen.
    'product' => env('PROMO_PRODUCT', 'Yara Christmas Gift Pack'),

    // Footer on every lucky draw screen.
    'copyright' => env('PROMO_COPYRIGHT', '© 2026 Yara'),

    /*
    |--------------------------------------------------------------------------
    | Terms & Conditions details
    |--------------------------------------------------------------------------
    |
    | Filled into the Terms & Conditions page. The wording there is a
    | placeholder: replace it with the client's approved text before launch.
    |
    */

    'organiser' => env('PROMO_ORGANISER', 'Yara'),

    'period' => [
        'opens' => env('PROMO_OPENS', '20 December 2026'),
        'closes' => env('PROMO_CLOSES', '31 January 2027'),
    ],

    // Link to the organiser's privacy policy. The sentence is left out if empty.
    'privacy_url' => env('PROMO_PRIVACY_URL'),

    /*
    |--------------------------------------------------------------------------
    | Support contact
    |--------------------------------------------------------------------------
    |
    | Optional phone number for campaign enquiries (e.g. "+94 77 123 4567"),
    | shown as a tappable link in the Terms & Conditions. Hidden if empty.
    |
    */

    'support_contact' => env('PROMO_SUPPORT_CONTACT'),

    /*
    |--------------------------------------------------------------------------
    | QR code base URL
    |--------------------------------------------------------------------------
    |
    | Gift QR codes point to "{qr_base_url}/r/{code}" and the shared "try
    | again" QR code points to "{qr_base_url}/try-again". Set this to your
    | live website address BEFORE exporting codes for printing; it can't be
    | changed once the packages are printed.
    |
    */

    'qr_base_url' => env('PROMO_QR_BASE_URL', env('APP_URL', 'http://localhost')),

    /*
    |--------------------------------------------------------------------------
    | Gift QR codes
    |--------------------------------------------------------------------------
    |
    | Each gift's numbered houses (drawers) at Yara House, keyed by the
    | App\Enums\Gift value, from Yara's "Gift Numbering" list: 25 gifts in
    | all. One unique QR code is generated per house, and a winner is told
    | their house number on screen. Only gift packages get a unique code; all
    | other packages share one "try again" QR code.
    |
    */

    'gifts' => [
        'smart_tv' => [17],
        'galaxy_tab' => [4, 23],
        'smart_band' => [1, 9, 14],
        'air_fryer' => [6, 21],
        'wave_beam_earbuds' => [3, 8, 12, 19, 25],
        'power_bank' => [2, 16, 24],
        'apple_watch' => [11],
        'jbl_grip' => [5],
        'partybox' => [20],
        'jbl_go' => [7, 13], // listed as both "JBL Go 4" and "JBL Go 4 Bluetooth Speaker"
        'sony_headphones' => [10, 15, 18, 22],
    ],

    /*
    |--------------------------------------------------------------------------
    | QR code colour
    |--------------------------------------------------------------------------
    |
    | Colour of the QR code and the code text on the cards (and of the bare
    | QR images), as RGB hex. #114376 is Yara's navy (Pantone 4154C in the
    | brand guide), 10:1 contrast on white. Keep it dark: scanners need strong
    | contrast against white.
    |
    */

    'qr_color' => env('PROMO_QR_COLOR', '#114376'),

    /*
    |--------------------------------------------------------------------------
    | Printed card
    |--------------------------------------------------------------------------
    |
    | The designer's card artwork (a one-page PDF) that every QR code is
    | printed onto, and the square box in that artwork where the QR code
    | goes, in millimetres from the card's top-left corner.
    |
    | The default is a PLACEHOLDER 56 × 85 mm card, so the print export works
    | before the real artwork arrives. When the designer's file is ready, set
    | PROMO_CARD_TEMPLATE (or replace the file) and measure its QR box.
    |
    */

    'card' => [
        'template' => env('PROMO_CARD_TEMPLATE', resource_path('print/yara-qr-card-placeholder.pdf')),

        'qr_box' => [
            'x' => 13.268,
            'y' => 28.872,
            'size' => 29.464,
        ],

        // White gap between the box edge and the QR code, in mm. 0 = the QR code fills
        // the box exactly; the artwork's white frame around the box is the clear
        // border scanners need. This relies on remove_box_outline: an outline touching
        // the QR code makes scans fail.
        'qr_margin' => env('PROMO_CARD_QR_MARGIN', 0.0),

        // Hide the thin outline the designer drew around the box to mark the QR
        // position. The artwork file itself is not changed.
        'remove_box_outline' => env('PROMO_CARD_REMOVE_BOX_OUTLINE', true),

        // Each gift card's code, printed at the bottom right (e.g. "YR-QNTU8RJF7YCH")
        // in the QR colour. It mirrors the "* Terms & Conditions Apply" text at the
        // bottom left: same baseline, same distance from the edge.
        'code_text' => [
            'enabled' => env('PROMO_CARD_CODE_TEXT', true),
            'prefix' => 'YR-',
            // Printed on the shared try-again card (with the prefix: "YR-MERRYXMAS").
            // Typing it in the home page search opens the try-again page. Keep it a
            // different length from gift codes (12 characters) so they never clash.
            'try_again_code' => env('PROMO_TRY_AGAIN_CODE', 'MERRYXMAS'),
            // FPDF font definition made from Stint Ultra Condensed (SIL Open Font License).
            // For another font: cd resources/fonts && php ../../vendor/setasign/fpdf/makefont/makefont.php /path/to/Font.ttf
            'font' => resource_path('fonts/StintUltraCondensed-Regular.json'),
            'size' => 10.5,      // pt; capitals about 2.5 mm tall
            'right' => 3.08,     // mm from the card's right edge to the end of the text
            'baseline' => 82.81, // mm from the card's top
        ],
    ],

];
