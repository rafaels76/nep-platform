<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $website = ''; // Honeypot anti-spam

    /**
     * Crea una cuenta de freelancer. No asigna empresa ni rol: el administrador
     * lo hace después desde el formulario interno de usuarios.
     */
    public function register(): void
    {
        $this->ensureIsNotRateLimited();

        // Honeypot: los bots suelen completar campos ocultos.
        if ($this->website !== '') {
            $this->redirect(route('login', absolute: false), navigate: true);

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'Indica tu nombre completo.',
            'email.required' => 'Indica tu correo electrónico.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'password.required' => 'Crea una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        // El tipo no es asignable en masa en el modelo, se fija explícitamente.
        $user->forceFill([
            'type' => 'specialist',
        ])->save();

        event(new Registered($user));

        Auth::login($user);

        RateLimiter::hit($this->throttleKey(), 3600);

        $this->redirect(route('verification.notice', absolute: false), navigate: true);
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 3)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => 'Demasiados intentos de registro. Intenta de nuevo en '.ceil($seconds / 60).' minuto(s).',
        ]);
    }

    protected function throttleKey(): string
    {
        return 'register-freelancer:'.request()->ip();
    }
}; ?>

<div>
    <h1 class="text-xl font-semibold text-gray-900">Registro de freelancer</h1>
    <p class="mt-1 text-sm text-gray-500">
        Crea tu cuenta para vincularte al ecosistema NEP. Después de registrarte deberás
        verificar tu correo electrónico. Un administrador te asignará las empresas y los roles
        con los que trabajarás.
    </p>

    <form wire:submit="register" class="mt-6">
        <!-- Honeypot anti-spam (no completar) -->
        <div class="absolute -left-[9999px] top-auto h-0 w-0 overflow-hidden" aria-hidden="true" tabindex="-1">
            <label for="website">Sitio web</label>
            <input wire:model="website" id="website" type="text" name="website" autocomplete="off" tabindex="-1" />
        </div>

        <!-- Nombre -->
        <div>
            <x-input-label for="name" :value="__('Nombre completo')" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Correo electrónico -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Contraseña -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                          type="password"
                          name="password"
                          required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirmar contraseña -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                          type="password"
                          name="password_confirmation"
                          required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <p class="mt-4 text-xs text-gray-500">
            Al registrarte recibirás un correo para confirmar tu dirección. Esto nos ayuda a evitar registros no válidos.
        </p>

        <div class="flex items-center justify-between mt-6">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
               href="{{ route('login') }}" wire:navigate>
                {{ __('Ya tengo cuenta') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Registrarme') }}
            </x-primary-button>
        </div>
    </form>
</div>
