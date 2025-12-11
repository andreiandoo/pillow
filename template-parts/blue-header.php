<?php
$user_id   = get_current_user_id();  
?>

<!-- Header (Fixed) -->
<header class="fixed top-0 left-0 right-0 z-50 px-6 md:px-12 lg:px-20 py-6">
    <nav class="flex items-center justify-between" x-data="{ mobileMenuOpen: false }">
        <!-- Logo -->
        <a href="#" class="flex items-center gap-2">
            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-who.svg" alt="WHO" class="w-8 h-8 md:w-10 md:h-10">
            <span class="font-grinchmas text-lg md:text-xl tracking-wide">
                <span class="text-white">THE </span>
                <span class="text-brand-cyan">STORY </span>
                <span class="text-white">OF </span>
                <span class="text-brand-cyan">WHO</span>
            </span>
        </a>
        
        <!-- Desktop Navigation -->
        <div class="hidden md:flex items-center gap-6">
            <a href="#" class="text-white hover:text-cyan transition-colors font-medium tracking-wide">LOG IN</a>
            <button class="flex flex-col gap-1.5 p-2 hover:bg-white/10 rounded-lg transition-colors">
                <span class="w-6 h-0.5 bg-white"></span>
                <span class="w-6 h-0.5 bg-white"></span>
                <span class="w-4 h-0.5 bg-white"></span>
            </button>
        </div>
        
        <!-- Mobile Menu Button -->
        <button 
            class="md:hidden p-2 hover:bg-white/10 rounded-lg transition-colors"
            @click="mobileMenuOpen = !mobileMenuOpen"
        >
            <div class="flex flex-col gap-1.5">
                <span class="w-6 h-0.5 bg-white transition-transform" :class="mobileMenuOpen ? 'rotate-45 translate-y-2' : ''"></span>
                <span class="w-6 h-0.5 bg-white transition-opacity" :class="mobileMenuOpen ? 'opacity-0' : ''"></span>
                <span class="w-4 h-0.5 bg-white transition-transform" :class="mobileMenuOpen ? '-rotate-45 -translate-y-2 w-6' : ''"></span>
            </div>
        </button>
        
        <!-- Mobile Menu -->
        <div 
            class="md:hidden absolute top-full left-0 right-0 bg-deep-blue/95 backdrop-blur-lg border-t border-white/10 overflow-hidden transition-all duration-300"
            :class="mobileMenuOpen ? 'max-h-48 opacity-100' : 'max-h-0 opacity-0'"
        >
            <div class="px-6 py-4 space-y-4">
                <a href="#" class="block text-white hover:text-cyan transition-colors font-medium">LOG IN</a>
                <a href="#" class="block text-white hover:text-cyan transition-colors font-medium">ABOUT</a>
                <a href="#" class="block text-white hover:text-cyan transition-colors font-medium">CONTACT</a>
            </div>
        </div>
    </nav>
</header>