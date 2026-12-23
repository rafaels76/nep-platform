<?php

use App\Models\Company;
use App\Models\Country;
use App\Models\CountryState;
use App\Models\User;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Spatie\Permission\PermissionRegistrar;

new #[Layout('layouts.guest')] class extends Component
{
    public string $company_name = '';
    public string $legal_name = '';
    public string $tax_id = '';
    public string $city = '';
    public ?int $country_id = null;
    public ?int $country_state_id = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $website = ''; // Honeypot anti-spam

    public function mount(): void
    {
        $this->country_id = Country::where('iso2', 'VE')->value('id');
    }

    public function updatedCountryId(): void
    {
        $this->country_state_id = null;
    }

    /**
     * Crea la empresa, provisiona sus roles y crea el usuario principal con rol "empresa".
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
            'company_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('companies', 'tax_id')->whereNull('deleted_at'),
            ],
            'city' => ['nullable', 'string', 'max:120'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'country_state_id' => [
                'nullable',
                'integer',
                Rule::exists('country_states', 'id')->when($this->country_id, fn ($q) => $q->where('country_id', $this->country_id)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'company_name.required' => 'Indica el nombre comercial de la empresa.',
            'tax_id.required' => 'Indica la identificación fiscal (RIF / EIN).',
            'tax_id.unique' => 'Ya existe una empresa registrada con esa identificación fiscal.',
            'name.required' => 'Indica el nombre del usuario principal.',
            'email.required' => 'Indica el correo electrónico.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'password.required' => 'Crea una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $company = Company::create([
                'name' => $validated['company_name'],
                'legal_name' => $validated['legal_name'] ?: null,
                'tax_id' => $validated['tax_id'],
                'city' => $validated['city'] ?: null,
                'country_id' => $validated['country_id'] ?: null,
                'country_state_id' => $validated['country_state_id'] ?: null,
                'status' => 'active',
            ]);

            app(CompanyRoleProvisioner::class)->provision($company);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->forceFill([
                'type' => 'company_user',
            ])->save();

            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($company->id);
            $user->assignRole('empresa');

            $user->companies()->syncWithoutDetaching([
                $company->id => ['role' => 'empresa'],
            ]);

            session(['active_company_id' => $company->id]);

            return $user;
        });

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
        return 'register-company:'.request()->ip();
    }

    public function with(): array
    {
        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = $this->country_id
            ? CountryState::where('country_id', $this->country_id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return [
            'countries' => $countries,
            'states' => $states,
        ];
    }
}; ?>

<div>
    <h1 class="text-xl font-semibold text-gray-900">Registro de empresa</h1>
    <p class="mt-1 text-sm text-gray-500">
        Crea tu empresa y el usuario principal para usar la plataforma NEP. Después del registro deberás verificar el correo electrónico.
    </p>

    <form wire:submit="register" class="mt-6 space-y-4">
        <!-- Honeypot anti-spam (no completar) -->
        <div class="absolute -left-[9999px] top-auto h-0 w-0 overflow-hidden" aria-hidden="true" tabindex="-1">
            <label for="website">Sitio web</label>
            <input wire:model="website" id="website" type="text" name="website" autocomplete="off" tabindex="-1" />
        </div>

        <div class="rounded border border-gray-200 bg-gray-50 p-4 space-y-4">
            <p class="text-sm font-medium text-gray-700">Datos de la empresa</p>

            <div>
                <x-input-label for="company_name" :value="__('Nombre comercial')" />
                <x-text-input wire:model="company_name" id="company_name" class="block mt-1 w-full" type="text" name="company_name" required autofocus />
                <x-input-error :messages="$errors->get('company_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="legal_name" :value="__('Razón social (opcional)')" />
                <x-text-input wire:model="legal_name" id="legal_name" class="block mt-1 w-full" type="text" name="legal_name" />
                <x-input-error :messages="$errors->get('legal_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="tax_id" :value="__('Identificación fiscal (RIF / EIN)')" />
                <x-text-input wire:model="tax_id" id="tax_id" class="block mt-1 w-full" type="text" name="tax_id" required />
                <x-input-error :messages="$errors->get('tax_id')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="city" :value="__('Ciudad (opcional)')" />
                    <x-text-input wire:model="city" id="city" class="block mt-1 w-full" type="text" name="city" />
                    <x-input-error :messages="$errors->get('city')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="country_state_id" :value="__('Estado (opcional)')" />
                    <select wire:model="country_state_id" id="country_state_id" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" @disabled(! $country_id)>
                        <option value="">Selecciona un estado</option>
                        @foreach ($states as $stateOption)
                            <option value="{{ $stateOption->id }}">{{ $stateOption->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('country_state_id')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="country_id" :value="__('País')" />
                <select wire:model.live="country_id" id="country_id" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Selecciona un país</option>
                    @foreach ($countries as $countryOption)
                        <option value="{{ $countryOption->id }}">{{ $countryOption->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('country_id')" class="mt-2" />
            </div>
        </div>

        <div class="rounded border border-gray-200 bg-gray-50 p-4 space-y-4">
            <p class="text-sm font-medium text-gray-700">Usuario principal</p>

            <div>
                <x-input-label for="name" :value="__('Nombre completo')" />
                <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Correo electrónico')" />
                <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Contraseña')" />
                <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                              type="password"
                              name="password"
                              required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
                <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                              type="password"
                              name="password_confirmation"
                              required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <p class="text-xs text-gray-500">
            Al registrarte recibirás un correo para confirmar tu dirección. Esto nos ayuda a evitar registros no válidos.
        </p>

        <div class="flex items-center justify-between pt-2">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
               href="{{ route('login') }}" wire:navigate>
                {{ __('Ya tengo cuenta') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Registrar empresa') }}
            </x-primary-button>
        </div>
    </form>
</div>
