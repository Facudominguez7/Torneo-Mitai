<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Temas por edición
    |--------------------------------------------------------------------------
    |
    | Cada edición puede elegir un tema visual con el slug guardado en
    | `ediciones.tema`. Las vistas del tema viven en `ruta_vistas/{tema}` y se
    | resuelven antes que las vistas normales, así el tema solo sobreescribe
    | los archivos que cambia. Cada tema tiene además su entrada CSS propia.
    |
    | `ruta_css` es relativa a la raíz del proyecto porque es el mismo string
    | que usa Vite como entrada (ver vite.config.js y el @vite del head).
    |
    */

    'ruta_vistas' => resource_path('views/temas'),

    'ruta_css' => 'resources/css/temas',

];
