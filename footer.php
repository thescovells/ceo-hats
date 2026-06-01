<?php
/**
 * CEO Hats - Custom App Footer
 */
?>
    <footer class="bg-brand-dark text-gray-400 py-12 px-6 border-t-8 border-brand-orange mt-auto">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-8 mb-12">
                <div>
                    <h3 class="font-display font-black text-xl text-white uppercase tracking-tighter mb-2">CEO Hats</h3>
                    <p class="text-sm max-w-sm">A provocation and roleplaying tool for high-energy strategy workshops.</p>
                </div>
                
                <?php require_once __DIR__ . '/../components/footer-links.php'; ?>
            </div>
            
            <div class="pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-4 text-[10px] uppercase tracking-widest font-bold">
                <p>Built with joyful friction by <a href="/" class="text-white hover:text-brand-orange transition-colors">TheScovells</a></p>
                <p class="text-white/30">&copy; <?= date('Y') ?> GPL 3.0</p>
            </div>
        </div>
    </footer>

<?php require_once __DIR__ . '/../components/foot.php'; ?>
