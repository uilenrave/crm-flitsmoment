<?php

/**
 * Instellingen voor de eigen photobooth-software.
 *
 * Een nieuwe functie uitrollen: voeg hier een regel toe met 'default' => false, bouw de functie
 * in de booth-app achter deze sleutel, en zet hem daarna per booth aan in de CRM (Beheer → Booths).
 */
return [

    // Updatekanalen: 'beta' voor de testbooth, 'stable' voor de rest.
    'channels' => [
        'stable' => 'Stable',
        'beta'   => 'Beta (testbooth)',
    ],

    // Geen app-update als deze booth binnen zoveel uur een bevestigde boeking heeft.
    'update_freeze_hours' => 24,

    // Noodschakelaars per booth: sleutel => label + standaardwaarde. Wat een event mag, stel je in het
    // instellingenmenu op de booth in (of bij de boeking); hiermee zet je een onderdeel voor één
    // booth helemaal uit, bijvoorbeeld als het daar problemen geeft.
    'features' => [
        'gif'        => ['label' => 'GIF en boomerang', 'default' => true],
        'qr_sharing' => ['label' => 'Delen via QR en mail', 'default' => true],
        'ai_strips'  => ['label' => 'AI-foto',           'default' => true],
    ],

    // Gebeurtenissen die een booth mag melden, met label. 'mail' => true stuurt direct een mail.
    'events' => [
        'update_ok'       => ['label' => 'Update geslaagd',  'mail' => true,  'ok' => true],
        'update_failed'   => ['label' => 'Update mislukt',   'mail' => true,  'ok' => false],
        'rollback'        => ['label' => 'Rollback',         'mail' => true,  'ok' => false],
        'selftest_failed' => ['label' => 'Zelftest gefaald', 'mail' => true,  'ok' => false],
        'problem'         => ['label' => 'Storing',          'mail' => true,  'ok' => false],
        'info'            => ['label' => 'Melding',          'mail' => false, 'ok' => true],
    ],

    // Stijlen voor het AI-portret. De gast kiest er één; de CRM maakt het portret op de achtergrond
    // met de ingestelde beelddienst (services.image_generation). Elk portret kost geld bij die dienst.
    'ai_styles' => [
        'vintage' => [
            'label'  => 'Vintage',
            'prompt' => 'Maak van deze foto een warm vintage filmportret uit de jaren zeventig: zachte korrel, vervaagde kleuren, licht overbelicht. Behoud de personen, hun gezichten, hun houding en hun kleding precies; verander alleen de stijl van het beeld.',
        ],
        'aquarel' => [
            'label'  => 'Aquarel',
            'prompt' => 'Maak van deze foto een aquarelschilderij met zachte, vloeiende kleuren op wit papier. Behoud de personen, hun gezichten en hun houding herkenbaar; verander alleen de stijl van het beeld.',
        ],
        'popart' => [
            'label'  => 'Pop-art',
            'prompt' => 'Maak van deze foto een kleurrijke pop-art poster met felle vlakken en duidelijke lijnen. Behoud de personen, hun gezichten en hun houding herkenbaar; verander alleen de stijl van het beeld.',
        ],
    ],

    // Opslag van de galerij (foto's van gasten). 'local' = eigen server; later om te zetten naar R2.
    'gallery_disk' => env('BOOTH_GALLERY_DISK', 'local'),

    // Galerijen automatisch opruimen zoveel maanden na het event. null = nooit (nog niet besloten).
    'gallery_retention_months' => env('BOOTH_GALLERY_RETENTION_MONTHS'),

    // Mailadressen van gasten worden na zoveel dagen gewist.
    'email_retention_days' => 30,

    // Zelfde zelftest-storing niet vaker mailen dan eens per zoveel minuten per booth.
    'alert_cooldown_minutes' => 60,
];
