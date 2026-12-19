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
    | `ruta_css` y `ruta_js` son relativas a la raíz del proyecto porque son los
    | mismos strings que usa Vite como entradas (ver vite.config.js y el @vite del
    | head). El JS del tema es opcional: solo se carga si `{ruta_js}/{tema}.js`
    | existe (mejoras de comportamiento, como el liquid glass del tema).
    |
    */

    'ruta_vistas' => resource_path('views/temas'),

    'ruta_css' => 'resources/css/temas',

    'ruta_js' => 'resources/js/temas',

];
