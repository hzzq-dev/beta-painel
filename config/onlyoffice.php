<?php

return [
    'url' => rtrim((string) env('ONLYOFFICE_URL', ''), '/'),
    'jwt_secret' => (string) env('ONLYOFFICE_JWT_SECRET', ''),
    'jwt_header' => (string) env('ONLYOFFICE_JWT_HEADER', 'Authorization'),
];
