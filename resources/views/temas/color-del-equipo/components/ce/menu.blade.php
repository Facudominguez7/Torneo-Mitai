@props(['rotulo', 'etiqueta', 'clase' => ''])
{{-- Menú de vidrio con <details>: funciona sin JS; el tema agrega cierre con Esc y clic afuera. --}}
<details class="ce-menu {{ $clase }}" data-ce-menu>
    <summary class="ce-vidrio {{ $etiqueta->attributes->get('class') }}" aria-label="{{ $rotulo }}">{{ $etiqueta }}</summary>
    <div class="ce-menu-hoja ce-vidrio">{{ $slot }}</div>
</details>
