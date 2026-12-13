<?php

return [
    /*
    | Decoración navideña (nieve, luces y gorro en el logo).
    | auto: se muestra del 1 de diciembre al 6 de enero.
    | on / off: fuerza mostrarla u ocultarla (ELISA_NAVIDAD en .env).
    */
    'navidad' => env('ELISA_NAVIDAD', 'auto'),
];
