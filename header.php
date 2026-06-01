<?php
/**
 * CEO Hats - Custom App Header
 */
require_once __DIR__ . '/../components/head.php';
?>
<!-- App Specific Styles -->
<link rel="stylesheet" href="/ceo-hats/assets/css/style.css">
<?php
require_once __DIR__ . '/../components/brand-bar.php';
?>

<!-- App Specific Header -->
<header class="p-6 md:px-12 flex justify-between items-center bg-slate-900 border-b border-white/10 text-white">
    <a href="/ceo-hats/" class="group flex items-center gap-4">
        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-650 flex items-center justify-center rounded-xl transition-transform group-hover:rotate-6 shadow-lg border border-white/20">
            <span class="text-white font-black text-xl">🎩</span>
        </div>
        <div>
            <h1 class="font-display font-black text-2xl uppercase tracking-tighter leading-none text-white">CEO Hats</h1>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Workshop Strategy Catalyst</p>
        </div>
    </a>

    <nav class="hidden md:flex gap-6 font-bold uppercase tracking-widest text-xs">
        <a href="/ceo-hats/" class="hover:text-blue-400 transition-colors">Game Board</a>
        <a href="/ceo-hats/manual.php" class="hover:text-blue-400 transition-colors">Facilitator Manual</a>
        <a href="/ceo-hats/about.php" class="hover:text-blue-400 transition-colors">About</a>
        <a href="/ceo-hats/dashboard.php" class="hover:text-blue-400 transition-colors text-purple-400">Facilitator Dashboard</a>
    </nav>

    <!-- Mobile Menu Button -->
    <div class="md:hidden">
        <button id="app-menu-toggle" class="text-slate-200 font-black uppercase tracking-widest text-xs border border-white/20 px-3 py-1 rounded bg-slate-800 hover:bg-slate-700 transition-colors">
            Menu
        </button>
    </div>
</header>

<!-- App Mobile Menu Overlay -->
<div id="app-mobile-menu" class="fixed inset-0 bg-slate-950/95 z-[100] transform translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col text-white">
    <div class="p-6 flex justify-between items-center border-b border-white/10">
        <div class="font-display font-black text-2xl uppercase tracking-tighter">
            CEO Hats
        </div>
        <button id="app-menu-close" class="text-slate-400 font-black uppercase text-xs">
            [ Close ]
        </button>
    </div>
    
    <div class="flex-grow flex flex-col justify-center items-center gap-12 p-12 text-center">
        <a href="/ceo-hats/" class="font-display font-black text-4xl uppercase tracking-tighter hover:text-blue-400 transition-colors">Game Board</a>
        <a href="/ceo-hats/manual.php" class="font-display font-black text-4xl uppercase tracking-tighter hover:text-blue-400 transition-colors">Facilitator Manual</a>
        <a href="/ceo-hats/about.php" class="font-display font-black text-4xl uppercase tracking-tighter hover:text-blue-400 transition-colors">About</a>
        <a href="/ceo-hats/dashboard.php" class="font-display font-black text-4xl uppercase tracking-tighter text-purple-400 hover:text-blue-400 transition-colors">Facilitator Dashboard</a>
        
        <div class="mt-12 pt-12 border-t border-white/10 w-full flex flex-col gap-6">
            <a href="/" class="text-xs font-bold uppercase tracking-widest text-slate-400 hover:text-white">Back to TheScovells</a>
            <a href="/tools-database/" class="text-xs font-bold uppercase tracking-widest text-slate-400 hover:text-white">All Tools</a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('app-menu-toggle');
        const close = document.getElementById('app-menu-close');
        const menu = document.getElementById('app-mobile-menu');

        if (toggle && close && menu) {
            toggle.addEventListener('click', () => menu.classList.remove('translate-x-full'));
            close.addEventListener('click', () => menu.classList.add('translate-x-full'));
            
            // Close menu when clicking a link
            menu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => menu.classList.add('translate-x-full'));
            });
        }
    });
</script>
