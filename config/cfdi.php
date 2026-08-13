<?php

return [
    'namespace' => 'http://www.sat.gob.mx/cfd/4',
    'xsi_namespace' => 'http://www.w3.org/2001/XMLSchema-instance',
    'xsd_url' => 'https://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd',
    'timezone' => 'America/Mexico_City',

    'demo' => [
        'no_certificado' => env('CFDI_DEMO_NO_CERTIFICADO', '00001000000000000000'),
        'certificado' => env('CFDI_DEMO_CERTIFICADO', 'AA=='),
        'sello' => env('CFDI_DEMO_SELLO', 'AA=='),
    ],
];
