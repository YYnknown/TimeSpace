<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="text-3xl font-semibold ts-display">Вход</h1>
        <p class="mt-2 text-sm text-stone-600">Рады видеть вас снова в TimeSpace.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="'Электронная почта'" />
            <x-text-input wire:model="form.email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="'Пароль'" />

            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-[#e6d8c8] text-[color:var(--ts-accent)] shadow-sm focus:ring-[color:var(--ts-accent)]" name="remember">
                <span class="ms-2 text-sm text-stone-600">Запомнить меня</span>
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mt-6">
            @if (Route::has('password.request'))
                <a class="text-sm text-stone-600 hover:text-[color:var(--ts-accent)] underline underline-offset-4" href="{{ route('password.request') }}" wire:navigate>
                    Забыли пароль?
                </a>
            @endif

            <x-primary-button>
                Войти
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 text-center text-sm text-stone-600">
        <span>Нет аккаунта?</span>
        <a class="ms-1 font-semibold text-[color:var(--ts-accent)] hover:text-[color:var(--ts-accent-2)] underline underline-offset-4" href="{{ route('register') }}" wire:navigate>
            Зарегистрироваться
        </a>
    </div></div>
