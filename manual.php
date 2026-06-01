<?php
require_once 'config.php';

$app_slug = 'ceo-hats';
$page_title = 'Facilitator Manual - CEO Hats';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-900 text-slate-100 relative overflow-hidden py-16">
    <!-- Background Decoration inside main area -->
    <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[500px] h-[500px] bg-blue-650/10 rounded-full blur-[140px] top-[-10%] left-[-10%]"></div>
        <div class="absolute w-[500px] h-[500px] bg-purple-650/10 rounded-full blur-[140px] bottom-[-10%] right-[-10%]"></div>
    </div>

    <section class="relative z-10 px-6 max-w-4xl mx-auto w-full space-y-12 font-sans">
        <div class="text-center space-y-4">
            <h2 class="font-display font-black text-5xl md:text-6xl tracking-tighter uppercase text-white font-playfair">
                Facilitator Manual
            </h2>
            <p class="text-xl text-blue-400 font-semibold tracking-wider uppercase text-center">
                How to run a CEO Hats strategy session
            </p>
        </div>

        <!-- Getting Ready Checklist -->
        <div class="bg-slate-800/60 border border-white/5 rounded-3xl p-8 space-y-6">
            <h3 class="text-2xl font-bold text-white font-playfair">1. Preparation & Setup</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-slate-300">
                <div class="space-y-3">
                    <h4 class="font-bold text-white uppercase text-xs tracking-wider">Physical Assets</h4>
                    <ul class="space-y-2 list-disc list-inside">
                        <li>Standard square Post-it notes (different color for each team).</li>
                        <li>Black Sharpies or heavy felt-tip markers.</li>
                        <li>Empty walls, windows, or boards labeled with columns.</li>
                    </ul>
                </div>
                <div class="space-y-3">
                    <h4 class="font-bold text-white uppercase text-xs tracking-wider">Digital Assets</h4>
                    <ul class="space-y-2 list-disc list-inside">
                        <li>A facilitator account on CEO Hats.</li>
                        <li>A central screen or projector to display the live monitor.</li>
                        <li>Good internet connections for players' smartphones.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Live Claiming Loop -->
        <div class="space-y-6">
            <h3 class="text-2xl font-bold text-white font-playfair">2. The Workshop Flow</h3>
            <div class="space-y-4 text-slate-300 text-sm leading-relaxed">
                <div class="flex items-start gap-4">
                    <span class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold shrink-0">1</span>
                    <div>
                        <strong class="text-white">Form Teams:</strong> Divide the workshop participants into small breakout groups (3-5 people per group). Give each group a stack of Post-its.
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <span class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold shrink-0">2</span>
                    <div>
                        <strong class="text-white">Start Session:</strong> The facilitator goes to the Dashboard, selects a card deck, and clicks <strong>⚡ Start Live Session</strong>. Project the Live Monitor page on the main room screen.
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <span class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold shrink-0">3</span>
                    <div>
                        <strong class="text-white">Rush & Claim:</strong> Groups scan the QR code on the projector. They type in their team name, scroll/swipe through the available CEOs, and tap <strong>Claim CEO</strong>.
                        <p class="mt-1 text-slate-400 text-xs italic">Note: Only one team can claim a CEO. Once claimed, that CEO card locks out for everyone else in real-time, forcing other teams to pick a different style.</p>
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <span class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold shrink-0">4</span>
                    <div>
                        <strong class="text-white">Provocation Storming:</strong> Teams flip their claimed card to view their three business model provocations. They spend 10-15 minutes brainstorming ideas applying that specific CEO's style to their company problem.
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <span class="w-8 h-8 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold shrink-0">5</span>
                    <div>
                        <strong class="text-white">Harvesting:</strong> Teams write their best ideas on physical Post-its and stick them to the wall. The facilitator leads a physical review of the divergent ideas generated.
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Deck Builder -->
        <div class="border-t border-white/10 pt-12 space-y-6">
            <h3 class="text-2xl font-bold text-white font-playfair">3. AI-Assisted Card Generation</h3>
            <p class="text-slate-300 text-sm leading-relaxed">
                If the starting set of 8 CEOs doesn't fit your client's industry, you can generate custom decks using ChatGPT or Claude. Copy the template below, replace the bracketed context, and paste it into the LLM.
            </p>

            <div class="bg-slate-950/70 p-6 rounded-2xl border border-slate-800 space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Master Prompt Template</span>
                    <button onclick="copyPromptText()" class="text-xs bg-slate-800 hover:bg-slate-700 px-3 py-1.5 border border-slate-700 rounded transition-colors text-slate-300 cursor-pointer">
                        Copy Prompt
                    </button>
                </div>
                <textarea id="prompt-template-text" readonly class="w-full h-64 bg-slate-950 text-slate-400 font-mono text-xs p-3 rounded-lg border border-slate-850 focus:outline-none resize-none">You are an expert workshop facilitator. I am running a strategy session for [INSERT CLIENT/INDUSTRY CONTEXT HERE].

I need you to generate a CSV file containing 8 Celebrity CEOs. For each CEO, rewrite 'specific_prov_1' and 'specific_prov_2' so they apply the CEO's unique management style directly to my client's specific industry context and challenges.

The CSV MUST have the following exact headers: id,name,company,archetype,background,style_bullets,specific_prov_1,specific_prov_2,specific_prov_3,image_filename

Make sure style_bullets uses | to separate bullets. Do not put markdown styling outside the code block. Output only the raw CSV block.

CEOs to generate:
1. Steve Jobs (Apple) - The Visionary Dictator
2. Yvon Chouinard (Patagonia) - The Purpose-Driven Rebel
3. Satya Nadella (Microsoft) - The Empathetic Transformer
4. Melanie Perkins (Canva) - The Democratizer
5. Mary Barra (General Motors) - The Crisis Manager
6. Reed Hastings (Netflix) - The Radical Candor Champion
7. Indra Nooyi (PepsiCo) - The Design-Thinking Strategist
8. Richard Branson (Virgin) - The Maverick Delegator</textarea>
            </div>
            <p class="text-slate-400 text-xs italic">
                Save the AI's output as a <strong>.csv</strong> file, then go to your dashboard and upload it directly to your custom deck.
            </p>
        </div>

        <div class="pt-8 text-center">
            <a href="/ceo-hats/index.php" class="inline-flex justify-center items-center px-8 py-3.5 border border-transparent text-base font-bold rounded-xl text-white bg-blue-600 hover:bg-blue-700 shadow-xl transition-all hover:scale-105 active:scale-95 cursor-pointer">
                Back to Game Board &rarr;
            </a>
        </div>
    </section>
</main>

<script>
    function copyPromptText() {
        const pBox = document.getElementById('prompt-template-text');
        pBox.select();
        document.execCommand('copy');
        alert('Master Prompt Template copied!');
    }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
