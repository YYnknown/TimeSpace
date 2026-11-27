<?php

use App\Livewire\Actions\Logout;
use App\Services\AuthCodeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $code = '';

    public function mount(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
        }
    }

    /**
     * Verify email with a one-time code.
     */
    public function verifyCode(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'min:4', 'max:10'],
        ]);

        $user = Auth::user();

        if (AuthCodeService::verifyEmailVerificationCode($user->id, $this->code)) {
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->reset('code');
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        $this->addError('code', 'Неверный или просроченный код.');
    }

    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        $user = Auth::user();
        $code = AuthCodeService::storeEmailVerificationCode($user->id);
        Mail::raw(
            "Ваш код подтверждения email: {$code}\nОн действует 10 минут.",
            function ($m) use ($user): void {
                $m->to($user->email)->subject('Код подтверждения email');
            }
        );

        Session::flash('status', 'verification-code-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Мы отправили код подтверждения на вашу почту. Введите его ниже. Если код не пришел, можно отправить новый.') }}
    </div>

    @if (session('status') == 'verification-code-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('Новый код подтверждения отправлен на вашу почту.') }}
        </div>
    @endif

    <form wire:submit="verifyCode" class="mb-4">
        <div>
            <x-input-label for="code" :value="__('Код подтверждения')" />
            <x-text-input wire:model="code" id="code" class="block mt-1 w-full" type="text" name="code" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-primary-button>
                {{ __('Подтвердить') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-2 flex items-center justify-between">
        <x-primary-button wire:click="sendVerification">
            {{ __('Отправить код повторно') }}
        </x-primary-button>

        <button wire:click="logout" type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            {{ __('Log Out') }}
        </button>
    </div>
</div>
