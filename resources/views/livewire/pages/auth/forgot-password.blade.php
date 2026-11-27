<?php

use App\Models\User;
use App\Services\AuthCodeService;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset code to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $normalizedEmail = mb_strtolower(trim($this->email));
        $user = User::where('email', $normalizedEmail)->first();

        if ($user) {
            $code = AuthCodeService::storePasswordResetCode($normalizedEmail);
            Mail::raw(
                "Код для смены пароля: {$code}\nОн действует 10 минут.",
                function ($m) use ($user): void {
                    $m->to($user->email)->subject('Код смены пароля');
                }
            );
        }

        $email = $this->email;
        $this->reset('email');

        session()->flash('status', 'Если такой email существует, мы отправили код для смены пароля.');

        $this->redirect(route('password.reset', ['email' => $email], absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Введите email. Мы отправим код для смены пароля.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Отправить код') }}
            </x-primary-button>
        </div>
    </form>
</div>
