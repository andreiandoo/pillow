<?php
/**
 * Template Name: WHO - Register
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header('blue'); ?>

    <!-- Main Content -->
    <main class="relative min-h-screen pt-24 pb-20" x-data="{ showPassword: false, showConfirmPassword: false, agreeTerms: false }">
        <div class="fixed inset-0 flex px-6 top-20 bottom-16 md:px-12 lg:px-20">
            
            <!-- Left Side - Registration Form -->
            <div class="w-full lg:w-[55%] xl:w-[60%] flex items-center relative">
                <div class="w-full max-w-lg space-y-6 md:space-y-7">
                    <!-- Heading -->
                    <div>
                        <h1 class="text-4xl font-bold tracking-wide font-fredoka md:text-5xl lg:text-6xl">
                            <span class="text-white">CREATE </span>
                            <span class="text-cyan font-seuss">ACCOUNT</span>
                        </h1>
                        <p class="mt-3 text-base text-white/90 md:text-lg">
                            Join <span class="font-semibold text-cyan font-seuss">WHO</span> and start creating magical stories for your child.
                        </p>
                    </div>
                    
                    <!-- Registration Form -->
                    <div class="space-y-4">
                        <!-- Name Fields Row -->
                        <div class="grid grid-cols-2 gap-4">
                            <!-- First Name -->
                            <div class="space-y-2">
                                <label for="firstName" class="block text-sm font-medium text-white md:text-base">
                                    First Name:
                                </label>
                                <input 
                                    type="text" 
                                    id="firstName" 
                                    placeholder="John"
                                    class="w-full px-4 py-3 text-white transition-colors border rounded-lg bg-white/10 border-cyan/30 placeholder-white/50 focus:border-cyan focus:ring-1 focus:ring-cyan"
                                >
                            </div>
                            
                            <!-- Last Name -->
                            <div class="space-y-2">
                                <label for="lastName" class="block text-sm font-medium text-white md:text-base">
                                    Last Name:
                                </label>
                                <input 
                                    type="text" 
                                    id="lastName" 
                                    placeholder="Doe"
                                    class="w-full px-4 py-3 text-white transition-colors border rounded-lg bg-white/10 border-cyan/30 placeholder-white/50 focus:border-cyan focus:ring-1 focus:ring-cyan"
                                >
                            </div>
                        </div>
                        
                        <!-- Email Field -->
                        <div class="space-y-2">
                            <label for="email" class="block text-sm font-medium text-white md:text-base">
                                Email:
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                placeholder="username@gmail.com"
                                class="w-full px-4 py-3 text-white transition-colors border rounded-lg bg-white/10 border-cyan/30 placeholder-white/50 focus:border-cyan focus:ring-1 focus:ring-cyan"
                            >
                        </div>
                        
                        <!-- Password Field -->
                        <div class="space-y-2">
                            <label for="password" class="block text-sm font-medium text-white md:text-base">
                                Password:
                            </label>
                            <div class="relative">
                                <input 
                                    :type="showPassword ? 'text' : 'password'" 
                                    id="password" 
                                    placeholder="Create a password"
                                    class="w-full px-4 py-3 pr-12 text-white transition-colors border rounded-lg bg-white/10 border-cyan/30 placeholder-white/50 focus:border-cyan focus:ring-1 focus:ring-cyan"
                                >
                                <button 
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute transition-colors -translate-y-1/2 right-3 top-1/2 text-white/50 hover:text-white"
                                >
                                    <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                    <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <p class="text-xs text-white/50">Must be at least 8 characters</p>
                        </div>
                        
                        <!-- Confirm Password Field -->
                        <div class="space-y-2">
                            <label for="confirmPassword" class="block text-sm font-medium text-white md:text-base">
                                Confirm Password:
                            </label>
                            <div class="relative">
                                <input 
                                    :type="showConfirmPassword ? 'text' : 'password'" 
                                    id="confirmPassword" 
                                    placeholder="Confirm your password"
                                    class="w-full px-4 py-3 pr-12 text-white transition-colors border rounded-lg bg-white/10 border-cyan/30 placeholder-white/50 focus:border-cyan focus:ring-1 focus:ring-cyan"
                                >
                                <button 
                                    type="button"
                                    @click="showConfirmPassword = !showConfirmPassword"
                                    class="absolute transition-colors -translate-y-1/2 right-3 top-1/2 text-white/50 hover:text-white"
                                >
                                    <svg x-show="!showConfirmPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                    <svg x-show="showConfirmPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Terms Checkbox -->
                        <div class="flex items-start gap-3 pt-1">
                            <input 
                                type="checkbox" 
                                id="terms" 
                                class="custom-checkbox mt-0.5"
                                x-model="agreeTerms"
                            >
                            <label for="terms" class="text-sm leading-snug cursor-pointer text-white/70">
                                I agree to the <a href="#" class="transition-colors text-cyan hover:text-cyan-light">Terms of Service</a> and <a href="#" class="transition-colors text-cyan hover:text-cyan-light">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <!-- Register Button -->
                        <div class="pt-2">
                            <button 
                                class="px-10 py-3 text-lg font-bold tracking-wide rounded-full btn-glow bg-gradient-to-r from-cyan to-cyan-light text-deep-blue font-fredoka disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-none"
                                :disabled="!agreeTerms"
                            >
                                Create Account
                            </button>
                        </div>
                        
                        <!-- Login Link -->
                        <p class="text-sm text-white/70">
                            Already have an account? 
                            <a href="login.html" class="transition-colors text-cyan hover:text-cyan-light">Sign in</a>
                        </p>
                    </div>
                    
                    <!-- Progress Indicator -->
                    <div class="flex items-center gap-3 pt-2">
                        <div class="progress-pill active"></div>
                        <div class="progress-pill"></div>
                        <div class="progress-pill"></div>
                    </div>
                </div>
                
                <!-- Decorations - Mushrooms & Fireflies -->
                <div class="absolute bottom-16 right-[5%] lg:right-[10%] mushroom-glow hidden md:block">
                    <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/mushrooms.png" alt="" class="w-28 md:w-36 lg:w-44">
                </div>
                
                <!-- Fireflies -->
                <div class="firefly absolute bottom-28 right-[8%] w-2 h-2 bg-cyan rounded-full hidden md:block" style="animation-delay: 0s;"></div>
                <div class="firefly absolute bottom-36 right-[12%] w-1.5 h-1.5 bg-cyan-light rounded-full hidden md:block" style="animation-delay: 0.5s;"></div>
                <div class="firefly absolute bottom-24 right-[15%] w-1 h-1 bg-cyan rounded-full hidden md:block" style="animation-delay: 1s;"></div>
                <div class="firefly absolute bottom-44 right-[6%] w-1.5 h-1.5 bg-cyan rounded-full hidden md:block" style="animation-delay: 1.5s;"></div>
                
                <!-- Floating Stars -->
                <div class="float-star absolute top-20 right-[20%] hidden md:block" style="animation-delay: 0s;">
                    <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-4 h-4 opacity-60">
                </div>
                <div class="float-star absolute top-32 right-[12%] hidden md:block" style="animation-delay: 1s;">
                    <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-3 h-3 opacity-40">
                </div>
                <div class="float-star absolute top-48 right-[18%] hidden md:block" style="animation-delay: 2s;">
                    <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-5 h-5 opacity-50">
                </div>
            </div>
            
            <!-- Right Side - Fixed Character & Title -->
            <div class="hidden lg:flex lg:w-[45%] xl:w-[40%] flex-col items-center justify-center relative pr-8">
                <!-- Story Title -->
                <div class="absolute text-center lg:text-right top-8 right-8 xl:right-16">
                    <h2 class="text-3xl font-bold tracking-wider text-white font-fredoka md:text-4xl lg:text-5xl">
                        THE STORY OF
                    </h2>
                    <h2 class="mt-2 text-6xl font-bold tracking-wider font-seuss md:text-7xl lg:text-8xl text-cyan">
                        WHO
                    </h2>
                </div>
                
                <!-- Character -->
                <div class="mt-16"> <!-- character-float -->
                    <img 
                        src="<?php echo get_template_directory_uri(); ?>/resources/images/home/home-who.png" 
                        alt="WHO Character" 
                        class="w-64 md:w-80 lg:w-96 xl:w-[900px] drop-shadow-2xl"
                    >
                </div>
            </div>
            
        </div>
    </main>

<?php get_footer('blue'); ?>