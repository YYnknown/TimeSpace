<?php

use App\Models\User;
use App\Services\AuthCodeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Livewire\Volt\Component;

/**
 * VOLT-КОМПОНЕНТ ОБНОВЛЕНИЯ ПРОФИЛЯ
 */
new class extends Component
{
    public string $name = '';
    public string $email = '';

    public ?int $age = null;        // ← теперь может быть null
    public ?string $phone = '';     // ← тоже может быть null
    public ?string $role = '';      // ← тоже

    public function mount(): void
    {
        $user = Auth::user();

        $this->name  = $user->name;
        $this->email = $user->email;

        $this->age   = $user->age ?? null;
        $this->phone = $user->phone ?? '';
        $this->role  = $user->role ?? 'Пользователь';   // если нет роли — user
    }


    /**
     * Обновление данных пользователя
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'age'   => ['nullable', 'integer', 'min:1', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        // Заполняем модель пользователя
        $user->fill($validated);

        $user->save();

        // Сообщаем интерфейсу об успешном сохранении
        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Повторная отправка письма верификации email
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));
            return;
        }

        $code = AuthCodeService::storeEmailVerificationCode($user->id);
        Mail::raw(
            "Ваш код подтверждения email: {$code}\nОн действует 10 минут.",
            function ($m) use ($user): void {
                $m->to($user->email)->subject('Код подтверждения email');
            }
        );
        Session::flash('status', 'verification-code-sent');
    }
};

?>

<section>
    <header>
    <h2 class="text-lg font-medium text-gray-900">
        Профиль пользователя
    </h2>
</header>


    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">

        <!-- Name -->
        <div>
            <x-input-label for="name" value="Имя" />
            <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email (только просмотр) -->
        <div>
            <x-input-label value="Email" />
            <div class="mt-1 block w-full rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-gray-800">
                {{ $email }}
            </div>

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-sm text-gray-800">
                        {{ __('Your email address is unverified.') }}
                        <button wire:click.prevent="sendVerification"
                                class="underline text-sm text-gray-600 hover:text-gray-900">
                            Повторно отправить код подтверждения
                        </button>
                    </p>

                    @if (session('status') === 'verification-code-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            Новый код подтверждения отправлен.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Age -->
        <div>
            <x-input-label for="age" value="Возраст" />
            <x-text-input wire:model="age" id="age" type="number" class="mt-1 block w-full" />
            <x-input-error :messages="$errors->get('age')" class="mt-2" />
        </div>

        <!-- Phone -->
        <div>
            <x-input-label for="phone" value="Телефон" />
            <x-text-input wire:model="phone" id="phone" type="text" class="mt-1 block w-full" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Save -->
        <div class="flex items-center gap-4">
            <x-primary-button>
                {{ __('Сохранить') }}
            </x-primary-button>

            <x-action-message on="profile-updated" class="text-green-600">
                {{ __('Сохранено.') }}
            </x-action-message>
        </div>

    </form>
</section>

