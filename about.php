<?php
require_once 'config.php';

$app_slug = 'ceo-hats';
$page_title = 'About CEO Hats';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-900 text-slate-100 relative overflow-hidden py-16">
    <!-- Background Decoration inside main area -->
    <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[500px] h-[500px] bg-blue-600/10 rounded-full blur-[140px] top-[-10%] left-[-10%]"></div>
        <div class="absolute w-[500px] h-[500px] bg-purple-650/10 rounded-full blur-[140px] bottom-[-10%] right-[-10%]"></div>
    </div>

    <section class="relative z-10 px-6 max-w-4xl mx-auto w-full space-y-12">
        <div class="text-center space-y-4">
            <h2 class="font-display font-black text-5xl md:text-6xl tracking-tighter uppercase text-white font-playfair">
                About CEO Hats
            </h2>
            <p class="text-xl text-blue-400 font-semibold tracking-wider uppercase font-sans">
                The Thinking Behind the Toys
            </p>
        </div>

        <!-- The Insight Banner -->
        <div class="bg-gradient-to-r from-blue-900/40 to-purple-900/40 p-8 rounded-3xl border border-white/10 space-y-4 shadow-2xl">
            <h3 class="text-xs font-bold uppercase tracking-widest text-blue-300 font-sans">The Unscrapable Insight</h3>
            <p class="text-2xl font-light font-playfair italic leading-relaxed text-white">
                "Warm-up exercises for strategy workshops are often fun but add little to the thinking. CEO Hats is a fun and safe way to explore what participants would do if they ran the company—through the lens of notable CEOs whose styles they can apply to their thinking."
            </p>
        </div>

        <!-- Core Philosophy -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-6 font-sans">
            <div class="space-y-4">
                <h3 class="text-xl font-bold text-white font-playfair">The Joy of Roleplaying</h3>
                <p class="text-slate-300 text-sm leading-relaxed">
                    Brainstorming is hard. When people are asked to solve complex business model challenges, they often default to safe, conventional ideas. However, when we give someone a "hat" (a new identity), we bypass their internal editor. 
                </p>
                <p class="text-slate-300 text-sm leading-relaxed">
                    By adopting the persona of a celebrity business leader like Steve Jobs or Yvon Chouinard, participants are granted permission to be ruthlessly simple, purpose-driven, or radically candid without personal risk.
                </p>
            </div>
            <div class="space-y-4">
                <h3 class="text-xl font-bold text-white font-playfair">Keep the Friction Tactile</h3>
                <p class="text-slate-300 text-sm leading-relaxed">
                    While the card deck is digital, the collaboration is physical. CEO Hats intentionally avoids capturing ideas inside the application. 
                </p>
                <p class="text-slate-300 text-sm leading-relaxed">
                    Instead, we force teams to communicate, debate, and document their thoughts on physical Post-it notes. This keeps people looking at each other—not down at screens—and keeps the workshop high-energy and conversational.
                </p>
            </div>
        </div>

        <!-- The formula -->
        <div class="border-t border-white/10 pt-12 text-center space-y-6">
            <h3 class="text-2xl font-bold text-white font-playfair">The Blended Provocation Formula</h3>
            <p class="text-slate-300 text-sm max-w-2xl mx-auto leading-relaxed font-sans">
                Each card display utilizes a strict <strong>1+2 provocation structure</strong> to keep thinking focused and prevent cognitive overload:
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 text-left font-sans">
                <div class="bg-slate-800/50 border border-white/5 p-6 rounded-2xl">
                    <span class="text-xs font-bold text-blue-400 uppercase tracking-wider block mb-2">1 Shared Provocation</span>
                    <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                        A core question regarding client/customer experience or internal organization structure that appears on every single card. This anchors the strategic baseline.
                    </p>
                </div>
                <div class="bg-slate-800/50 border border-white/5 p-6 rounded-2xl">
                    <span class="text-xs font-bold text-purple-400 uppercase tracking-wider block mb-2">2 Specific Provocations</span>
                    <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                        Hyper-focused questions based on the specific CEO's unique style (e.g. Canva's Melanie Perkins regarding removing approval gatekeepers, or Reed Hastings on the "Keeper Test").
                    </p>
                </div>
            </div>
        </div>

        <!-- CTA back to play -->
        <div class="pt-8 text-center font-sans">
            <a href="/ceo-hats/index.php" class="inline-flex justify-center items-center px-8 py-3.5 border border-transparent text-base font-bold rounded-xl text-white bg-blue-600 hover:bg-blue-700 shadow-xl transition-all hover:scale-105 active:scale-95 cursor-pointer">
                Back to Game Board &rarr;
            </a>
        </div>

    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
