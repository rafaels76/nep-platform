<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $cv = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Sube o reemplaza el CV en PDF del freelancer autenticado.
     */
    public function updateCv(): void
    {
        $user = Auth::user();

        abort_unless($user->isSpecialist(), 403);

        $this->validate([
            'cv' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'cv.required' => 'Selecciona un archivo PDF.',
            'cv.mimes' => 'El CV debe ser un archivo PDF.',
            'cv.max' => 'El CV no debe pesar más de 10 MB.',
        ]);

        $previousPath = $user->cv_path;

        $path = $this->cv->storeAs(
            'users/'.$user->id.'/cv',
            Str::random(40).'.pdf',
            'local'
        );

        $user->forceFill([
            'cv_path' => $path,
            'cv_original_name' => $this->cv->getClientOriginalName(),
            'cv_uploaded_at' => now(),
        ])->save();

        if ($previousPath) {
            Storage::disk('local')->delete($previousPath);
        }

        $this->reset('cv');

        $this->dispatch('cv-updated');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            <x-action-message class="me-3" on="profile-updated">
                {{ __('Saved.') }}
            </x-action-message>
        </div>
    </form>

    @if (auth()->user()->isSpecialist())
        <div class="mt-10 pt-6 border-t border-gray-200">
            <header>
                <h3 class="text-lg font-medium text-gray-900">
                    {{ __('Curriculum vitae (CV)') }}
                </h3>

                <p class="mt-1 text-sm text-gray-600">
                    {{ __('Sube tu CV en formato PDF (máximo 10 MB). Puedes reemplazarlo cuando quieras.') }}
                </p>
            </header>

            @if ($userCvUrl = auth()->user()->cvUrl())
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-700">
                    <a href="{{ $userCvUrl }}" target="_blank" rel="noopener"
                       class="font-medium text-indigo-600 underline hover:text-indigo-900">
                        {{ __('Ver CV actual') }}
                    </a>
                    <span>{{ auth()->user()->cv_original_name }}</span>
                    @if (auth()->user()->cv_uploaded_at)
                        <span class="text-gray-500">
                            ({{ __('Subido el') }} {{ auth()->user()->cv_uploaded_at->format('d/m/Y') }})
                        </span>
                    @endif
                </div>
            @endif

            <form wire:submit="updateCv" class="mt-4 space-y-4">
                <div>
                    <x-input-label for="cv" :value="auth()->user()->hasCv() ? __('Reemplazar CV (PDF)') : __('Subir CV (PDF)')" />
                    <input wire:model="cv" id="cv" name="cv" type="file" accept="application/pdf,.pdf"
                           class="mt-1 block w-full text-sm text-gray-600 file:me-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                    <x-input-error class="mt-2" :messages="$errors->get('cv')" />
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button wire:loading.attr="disabled">
                        {{ auth()->user()->hasCv() ? __('Reemplazar CV') : __('Subir CV') }}
                    </x-primary-button>

                    <x-action-message class="me-3" on="cv-updated">
                        {{ __('CV guardado.') }}
                    </x-action-message>
                </div>
            </form>
        </div>
    @endif
</section>
