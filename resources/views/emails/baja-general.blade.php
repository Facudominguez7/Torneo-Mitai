<x-guest-layout>
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[1.625rem] font-extrabold leading-tight sm:text-[2rem]">Gestionar suscripción por email</h1>
        <p class="text-[0.9375rem] text-brand-navy-deep/75">
            Ingresá tu correo para dejar de recibir resúmenes automáticos del torneo.
        </p>
    </div>

    @if (session('success'))
        <x-acceso.aviso tipo="exito">{{ session('success') }}</x-acceso.aviso>
    @endif

    <form method="POST" action="{{ route('email.baja-general.procesar') }}" class="flex flex-col gap-5">
        @csrf
        <x-acceso.campo id="email" label="Correo electrónico" name="email" type="email" :value="old('email')"
            :errores="$errors->get('email')" required autocomplete="email" />
        <x-acceso.boton>Darme de baja</x-acceso.boton>
    </form>
</x-guest-layout>
