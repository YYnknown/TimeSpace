<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>TimeSpace</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:500,600,700|manrope:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>[x-cloak]{ display:none !important; }</style>
</head>

<body class="min-h-screen flex flex-col text-[color:var(--ts-ink)] bg-[color:var(--ts-cream)]">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -top-40 -left-24 h-[520px] w-[520px] rounded-full bg-[radial-gradient(circle_at_center,rgba(197,107,61,0.25),rgba(197,107,61,0))] blur-2xl ts-float"></div>
        <div class="absolute top-32 -right-28 h-[460px] w-[460px] rounded-full bg-[radial-gradient(circle_at_center,rgba(47,111,115,0.22),rgba(47,111,115,0))] blur-2xl"></div>
        <div class="absolute bottom-0 left-1/3 h-[420px] w-[420px] rounded-full bg-[radial-gradient(circle_at_center,rgba(234,223,206,0.7),rgba(234,223,206,0))] blur-3xl"></div>
    </div>

    <!-- ===== Р§РЃР РќР«Р™ РҐР•Р”Р•Р  (РєР°Рє РЅР° welcome) ===== -->
    <header class="fixed top-0 left-0 right-0 z-40 bg-white">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">

            <!-- Р›РћР“Рћ + РЎРЎР«Р›РљР -->
            <div class="flex items-center space-x-8">
                <a href="{{ url('/') }}" class="text-2xl font-semibold ts-display tracking-wide text-[color:var(--ts-ink)] hover:text-[color:var(--ts-accent)] transition">
                    TimeSpace
                </a>
	                <nav class="hidden md:flex items-center gap-4 text-sm font-semibold text-stone-600">
	                    <a href="{{ route('menu.index') }}" class="hover:text-[color:var(--ts-accent)] transition">Меню</a>
	                    <a href="{{ route('board-games.index') }}" class="hover:text-[color:var(--ts-accent)] transition">Игры</a>
	                </nav>
            </div>

            <!-- РџР РћР¤РР›Р¬ -->
            <div class="relative inline-block" id="profile-menu">

                <button id="profile-button" class="flex items-center gap-2 rounded-full border border-[#e6d8c8] bg-white/70 px-4 py-2 text-sm font-semibold text-[color:var(--ts-ink)] shadow-sm hover:border-[#d7c2a8] transition">
	                    {{ Auth::check() ? Auth::user()->name : 'Профиль' }}
	                    <span id="dropdown-arrow" class="transform transition-transform duration-200">▼</span>
                </button>

                <div
                    id="dropdown-content"
                    class="absolute right-0 mt-3 w-44 rounded-2xl border border-[#eadfce] bg-white/95 text-[color:var(--ts-ink)] shadow-xl opacity-0 hidden
                           transition-all duration-200 transform -translate-y-2 z-50"
                >
	                    @guest
	                        <a href="{{ route('login') }}" class="block px-4 py-2 hover:bg-[#f3e8db]">Войти</a>
	                        <a href="{{ route('register') }}" class="block px-4 py-2 hover:bg-[#f3e8db]">Регистрация</a>
	                    @else
	                        <a href="{{ route('profile') }}" class="block px-4 py-2 hover:bg-[#f3e8db]">Профиль</a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
	                            <button class="w-full text-left px-4 py-2 hover:bg-[#f3e8db]">
	                                Выйти
	                            </button>
                        </form>
                    @endguest
                </div>

            </div>

        </div>
    </header>

    <!-- ===== РџР РћРЎРўР РђРќРЎРўР’Рћ Р”Р›РЇ РљРћРќРўР•РќРўРђ РЎРўР РђРќРР¦ ===== -->
    <main class="flex-grow pt-24">
        {{ $slot }}
    </main>

    <!-- ===== Р¤РЈРўР•Р  ===== -->
	    <footer class="mt-auto border-t border-[#e6d8c8] bg-white/70 backdrop-blur py-6">
	        <div class="max-w-7xl mx-auto px-6 text-center text-sm text-stone-600">
	            © {{ date('Y') }} TimeSpace — Все права защищены
	        </div>
	    </footer>

    <!-- ===== JS: Р’Р«РџРђР”РђР®Р©Р•Р• РњР•РќР® ===== -->
    <script>
        function initProfileMenu() {
            const menu = document.getElementById('profile-menu');
            const btn = document.getElementById('profile-button');
            const box = document.getElementById('dropdown-content');
            const arrow = document.getElementById('dropdown-arrow');

            if (!menu || !btn || !box) return;

            let timeout;

            function open() {
                clearTimeout(timeout);
                box.classList.remove('opacity-0', 'hidden', '-translate-y-2');
                box.classList.add('opacity-100', 'block', 'translate-y-0');
                arrow.classList.add('rotate-180');
            }

            function close() {
                timeout = setTimeout(() => {
                    box.classList.remove('opacity-100', 'block', 'translate-y-0');
                    box.classList.add('opacity-0', 'hidden', '-translate-y-2');
                    arrow.classList.remove('rotate-180');
                }, 100);
            }

            menu.addEventListener('mouseenter', open);
            menu.addEventListener('mouseleave', e => {
                if (!menu.contains(e.relatedTarget)) close();
            });

            btn.addEventListener('click', e => {
                e.stopPropagation();
                box.classList.contains('opacity-100') ? close() : open();
            });

            document.addEventListener('click', e => {
                if (!menu.contains(e.target)) close();
            });
        }

        document.addEventListener('DOMContentLoaded', initProfileMenu);
        document.addEventListener('livewire:navigated', initProfileMenu);
    </script>

    <!-- ===== Lightbox for review photos ===== -->
    <div id="ts-lightbox" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/60 p-6">
        <div id="ts-lightbox-panel" class="relative w-full max-w-5xl opacity-0 scale-95 transition duration-200 ease-out">
            <button id="ts-lightbox-close" type="button" class="absolute -top-4 -right-4 w-10 h-10 rounded-full bg-white/90 text-stone-700 shadow-lg hover:bg-white transition">
                ✕
            </button>
            <img id="ts-lightbox-img" src="" alt="" class="mx-auto max-h-[80vh] w-auto rounded-2xl shadow-2xl bg-white">
        </div>
    </div>

    <script>
        function initTsLightbox() {
            const overlay = document.getElementById('ts-lightbox');
            const panel = document.getElementById('ts-lightbox-panel');
            const img = document.getElementById('ts-lightbox-img');
            const closeBtn = document.getElementById('ts-lightbox-close');
            if (!overlay || !panel || !img || !closeBtn) return;

            const open = (src) => {
                img.src = src;
                overlay.classList.remove('hidden');
                overlay.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                requestAnimationFrame(() => {
                    panel.classList.remove('opacity-0', 'scale-95');
                    panel.classList.add('opacity-100', 'scale-100');
                });
            };

            const close = () => {
                panel.classList.remove('opacity-100', 'scale-100');
                panel.classList.add('opacity-0', 'scale-95');
                document.body.classList.remove('overflow-hidden');
                setTimeout(() => {
                    overlay.classList.add('hidden');
                    overlay.classList.remove('flex');
                    img.src = '';
                }, 180);
            };

            document.addEventListener('click', (e) => {
                const link = e.target && e.target.closest ? e.target.closest('[data-ts-lightbox]') : null;
                if (!link) return;
                e.preventDefault();
                const src = link.getAttribute('href');
                if (src) open(src);
            });

            closeBtn.addEventListener('click', close);
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) close();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !overlay.classList.contains('hidden')) close();
            });
        }

        document.addEventListener('DOMContentLoaded', initTsLightbox);
        document.addEventListener('livewire:navigated', initTsLightbox);
    </script>

    @livewireScripts
</body>
</html>
