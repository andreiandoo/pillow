<?php
?>
<!-- ============================================
     SECTION: LOG IN / SIGN UP
     ============================================ -->
<section class="relative z-10 px-6 md:px-12 lg:px-20 py-8 md:py-12 lg:py-16 min-h-screen flex items-center" x-data="{ showPassword: false }">
    <div class="max-w-7xl mx-auto w-full">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-8 items-center">
            
            <!-- Left Content - Login Form -->
            <div class="space-y-6 md:space-y-8">
                <!-- Main Heading -->
                <h2 class="font-fredoka text-4xl md:text-5xl lg:text-6xl font-bold tracking-wide">
                    <span class="text-white">LOG IN / </span>
                    <span class="text-cyan">SIGN UP</span>
                </h2>
                
                <!-- Subtitle -->
                <p class="text-white/90 text-base md:text-lg max-w-md">
                    Save your stories and keep <span class="text-cyan font-fredoka font-semibold">WHO</span> close to your child's world.
                </p>
                
                <!-- Login Form -->
                <div class="space-y-5 max-w-md">
                    <!-- Email Field -->
                    <div class="space-y-2">
                        <label for="email" class="block text-white text-sm md:text-base font-medium">
                            Email:
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            placeholder="username@gmail.com"
                            class="w-full px-4 py-3 bg-white/10 border border-cyan/30 rounded-lg text-white placeholder-white/50 focus:outline-none focus:border-cyan focus:ring-1 focus:ring-cyan transition-colors"
                        >
                    </div>
                    
                    <!-- Password Field -->
                    <div class="space-y-2">
                        <label for="password" class="block text-white text-sm md:text-base font-medium">
                            Password:
                        </label>
                        <div class="relative">
                            <input 
                                :type="showPassword ? 'text' : 'password'" 
                                id="password" 
                                placeholder="Password"
                                class="w-full px-4 py-3 bg-white/10 border border-cyan/30 rounded-lg text-white placeholder-white/50 focus:outline-none focus:border-cyan focus:ring-1 focus:ring-cyan transition-colors pr-12"
                            >
                            <button 
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-white/50 hover:text-white transition-colors"
                            >
                                <!-- Eye Icon - Hidden -->
                                <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                                <!-- Eye Icon - Visible -->
                                <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Forgot Password -->
                    <div>
                        <a href="#" class="text-white/70 hover:text-cyan text-sm transition-colors">
                            Forgot Password?
                        </a>
                    </div>
                    
                    <!-- Sign In Button -->
                    <button class="btn-glow bg-gradient-to-r from-cyan to-cyan-light text-deep-blue font-fredoka font-bold text-lg px-10 py-3 rounded-full tracking-wide">
                        Sign in
                    </button>
                    
                    <!-- Register Link -->
                    <p class="text-white/70 text-sm">
                        Don't have an account yet? 
                        <a href="#" class="text-cyan hover:text-cyan-light transition-colors">Register for free</a>
                    </p>
                </div>
                
                <!-- Progress Indicator -->
                <div class="flex items-center gap-2 pt-4">
                    <div class="w-8 md:w-10 h-1 bg-white/30 rounded-full"></div>
                    <div class="w-16 md:w-20 h-1.5 bg-cyan rounded-full progress-pulse"></div>
                    <div class="w-8 md:w-10 h-1 bg-white/30 rounded-full"></div>
                </div>
            </div>
            
            <!-- Right Content - Character & Title -->
            <div class="relative flex flex-col items-center lg:items-end justify-center min-h-[400px] md:min-h-[500px] lg:min-h-[600px]">
                <!-- Floating Chevrons/Arrows -->
                <svg class="absolute top-1/4 left-1/3 w-6 h-6 text-cyan/40 animate-bounce" style="animation-delay: 0s; animation-duration: 2s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
                <svg class="absolute top-1/3 left-1/4 w-5 h-5 text-cyan/30 animate-bounce" style="animation-delay: 0.3s; animation-duration: 2.5s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
                <svg class="absolute top-[40%] right-1/3 w-6 h-6 text-cyan/40 animate-bounce" style="animation-delay: 0.6s; animation-duration: 2.2s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
                <svg class="absolute bottom-1/3 left-[40%] w-5 h-5 text-cyan/30 animate-bounce" style="animation-delay: 0.9s; animation-duration: 2.8s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
                <svg class="absolute top-1/2 right-1/4 w-4 h-4 text-cyan/25 animate-bounce" style="animation-delay: 1.2s; animation-duration: 3s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
                
                <!-- Story Title -->
                <div class="text-center lg:text-right mb-4 lg:mb-0 lg:absolute lg:top-0 lg:right-0">
                    <h2 class="font-fredoka text-3xl md:text-4xl lg:text-5xl font-bold tracking-wider text-white">
                        THE STORY OF
                    </h2>
                    <h2 class="font-fredoka text-6xl md:text-7xl lg:text-8xl font-bold tracking-wider text-cyan mt-2">
                        WHO
                    </h2>
                </div>
                
                <!-- Character -->
                <div class="relative character-float mt-8 lg:mt-0">
                    <img 
                        src="images/character-who.png" 
                        alt="WHO Character" 
                        class="w-64 md:w-80 lg:w-96 xl:w-[450px] drop-shadow-2xl"
                    >
                </div>
                
                <!-- Mushrooms -->
                <div class="absolute bottom-10 left-1/4 lg:left-auto lg:right-1/2 mushroom-glow">
                    <img 
                        src="images/mushrooms.png" 
                        alt="" 
                        class="w-28 md:w-36 lg:w-44"
                    >
                </div>
            </div>
        </div>
    </div>
</section>