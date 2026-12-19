{{-- Tema Mitai Cup 2027 (L19–L21, L25, L34, L35): el fondo de la home pasa de la
    marca de agua del logo a un collage "racimos" de chicos recortados. Mismo
    tratamiento que .tm-marca-agua (capa fija detrás de todo, contexto aislado,
    sin filtro, sin puntero y oculta al imprimir; ver theme CSS). Los 14
    recortes se usan una sola vez y cada racimo es una caja de aspecto fijo con
    las figuras posicionadas en porcentaje, así escalan con el alto de la ventana.
    El filtro #refraccion lo consume .reflejo (vidrio líquido en CSS + SVG). --}}
<div class="mitai-fondo" aria-hidden="true">
    <div class="racimo racimo--a">
        <img class="rc-06" src="{{ asset('temas/mitai-cup-2027/collage/chico-06.webp') }}" alt="" width="376" height="520" decoding="async">
        <img class="rc-01" src="{{ asset('temas/mitai-cup-2027/collage/chico-01.webp') }}" alt="" width="189" height="520" decoding="async">
        <img class="rc-14" src="{{ asset('temas/mitai-cup-2027/collage/chico-14.webp') }}" alt="" width="378" height="520" decoding="async">
        <img class="rc-10" src="{{ asset('temas/mitai-cup-2027/collage/chico-10.webp') }}" alt="" width="244" height="520" decoding="async">
        <img class="rc-07" src="{{ asset('temas/mitai-cup-2027/collage/chico-07.webp') }}" alt="" width="233" height="520" decoding="async">
    </div>
    <div class="racimo racimo--b">
        <img class="rc-08" src="{{ asset('temas/mitai-cup-2027/collage/chico-08.webp') }}" alt="" width="518" height="520" decoding="async">
        <img class="rc-04" src="{{ asset('temas/mitai-cup-2027/collage/chico-04.webp') }}" alt="" width="444" height="520" decoding="async">
        <img class="rc-13" src="{{ asset('temas/mitai-cup-2027/collage/chico-13.webp') }}" alt="" width="520" height="462" decoding="async">
    </div>
    <div class="racimo racimo--c">
        <img class="rc-09" src="{{ asset('temas/mitai-cup-2027/collage/chico-09.webp') }}" alt="" width="520" height="423" decoding="async">
        <img class="rc-05" src="{{ asset('temas/mitai-cup-2027/collage/chico-05.webp') }}" alt="" width="210" height="520" decoding="async">
        <img class="rc-03" src="{{ asset('temas/mitai-cup-2027/collage/chico-03.webp') }}" alt="" width="255" height="520" decoding="async">
    </div>
    <div class="racimo racimo--d">
        <img class="rc-11" src="{{ asset('temas/mitai-cup-2027/collage/chico-11.webp') }}" alt="" width="387" height="520" decoding="async">
        <img class="rc-02" src="{{ asset('temas/mitai-cup-2027/collage/chico-02.webp') }}" alt="" width="412" height="520" decoding="async">
        <img class="rc-12" src="{{ asset('temas/mitai-cup-2027/collage/chico-12.webp') }}" alt="" width="278" height="520" decoding="async">
    </div>
</div>
<svg class="defs" aria-hidden="true" focusable="false">
    <filter id="refraccion" x="-30%" y="-30%" width="160%" height="160%" color-interpolation-filters="sRGB">
        <feTurbulence type="fractalNoise" baseFrequency="0.009 0.014" numOctaves="2" seed="7" result="ruido"/>
        <feGaussianBlur in="ruido" stdDeviation="2.4" result="ruidoSuave"/>
        <feDisplacementMap in="SourceGraphic" in2="ruidoSuave" scale="18" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
</svg>
