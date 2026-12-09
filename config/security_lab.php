<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Laboratorio de seguridad
    |--------------------------------------------------------------------------
    |
    | Las rutas /lab/seguridad solo existen para practicar y demostrar
    | vulnerabilidades en local o en la suite de pruebas. No deben
    | activarse en un despliegue real.
    |
    */

    'enabled' => env('SECURITY_LAB_ENABLED', false),

];
