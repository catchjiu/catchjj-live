    <footer class="bg-[#050508] border-t border-white/[0.06] text-slate-300 py-12 mt-16">
        <div class="container mx-auto px-4 text-center">
            <h3 class="text-xl font-bold mb-4 text-slate-100"><?php echo ($pageLang ?? 'en') === 'zh' ? '追蹤我們' : 'Follow Us'; ?></h3>
            <p class="text-slate-500 mb-2"><?php echo ($pageLang ?? 'en') === 'zh' ? 'Catch柔術' : 'Catch Jiu Jitsu'; ?></p>
            <p class="text-slate-500 mb-6 text-sm">3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City, 801</p>
            <div class="flex justify-center space-x-6">
                <a href="https://www.facebook.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:text-violet-400 transition" aria-label="Facebook">
                    <img src="facebook.png" alt="" class="w-8 h-8">
                </a>
                <a href="https://www.instagram.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:text-violet-400 transition" aria-label="Instagram">
                    <img src="instagram.png" alt="" class="w-8 h-8">
                </a>
                <a href="https://line.me/R/ti/p/@catchjiujitsu" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:text-violet-400 transition" aria-label="Line">
                    <img src="line.png" alt="" class="w-8 h-8">
                </a>
            </div>
            <div class="mt-8 pt-8 border-t border-white/10 text-sm text-slate-600">
                <p>&copy; <?php echo (int) date('Y'); ?> Catch Jiu Jitsu.</p>
                <p class="mt-2"><a href="./" class="text-violet-400/90 underline hover:text-violet-300 transition-colors"><?php echo ($pageLang ?? 'en') === 'zh' ? '返回首頁' : 'Back to homepage'; ?></a></p>
            </div>
        </div>
    </footer>
