<?php
/**
 * Template Name: WHO - Home
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header('blue'); ?>

    <!-- Main Content Area -->
    <main class="relative min-h-screen">
        <!-- Scroll Height Spacer (creates scroll room) -->
        <div class="h-[200vh]"></div>
        
        <!-- Fixed Content Container -->
        <div class="fixed inset-0 flex top-20 bottom-20 left-0 right-0 px-6 md:px-12 lg:px-20">
            
            <!-- Left Side - Horizontal Scrolling Content -->
            <div class="w-full lg:w-[55%] xl:w-[60%] overflow-hidden relative">
                <div class="h-full horizontal-scroll-container" :style="{ transform: `translateX(-${currentSection * 100}%)` }">
                    
                    <!-- Section 1: WHO IS WHO? -->
                    <section class="relative flex items-center h-full px-6 py-8 section-panel">
                        <div class="flex items-start gap-8">
                            <div class="max-w-md space-y-4">
                                <h1 class="text-4xl font-bold tracking-wide  lg:text-5xl">
                                    <span class="text-white">WHO IS </span>
                                    <span class="text-4xl md:text-5xl text-brand-cyan font-grinchmas">WHO?</span>
                                </h1>
                                <p class="text-base text-white md:text-lg font-semibold">
                                    WHO is me and WHO is you, soft and bright in shades of blue.
                                    Not a name and not a face, just a spark that shifts in place.
                                    Here or there, in every view, WHO becomes the story's clue.
                                </p>
                                <p class="text-base leading-5 text-white/80 md:text-lg">
                                    You can create warm, personalized adventures where your little one becomes the hero, guided by stories crafted with AI-powered creativity, emotional depth, and gentle educational value.
                                </p>
                                <!-- CTA Button -->
                                <div class="pt-2">
                                    <button class="px-9 py-3 text-lg font-bold tracking-wide rounded-full btn-glow bg-brand-cyan md:text-2xl md:px-12 font-grinchmas text-white">
                                        Create Your Story
                                    </button>
                                </div>
                            </div>
                        
                            <div class="space-y-5 max-w-md pt-4">
                                <h2 class="text-xl font-semibold tracking-wide  text-brand-cyan md:text-2xl">
                                    HOW IT WORKS
                                </h2>
                                
                                <div class="space-y-4">
                                    <!-- Step 1 -->
                                    <div class="flex items-start gap-4">
                                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 border rounded-lg md:w-14 md:h-14 bg-brand-cyan/20 border-brand-cyan border-cyan/30">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-who.svg" alt="" class="w-6 h-6 md:w-10 md:h-10">
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold text-white ">Add your child</h3>
                                            <p class="text-sm text-white/70 md:text-base">Age • Interests • Family</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Step 2 -->
                                    <div class="flex items-start gap-4">
                                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 border rounded-lg md:w-14 md:h-14 bg-brand-cyan/20 border-brand-cyan border-cyan/30">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-heart.png" alt="" class="w-6 h-6 md:w-10 md:h-10">
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold text-white ">Choose the moral</h3>
                                            <p class="text-sm text-white/70 md:text-base">Courage • Kindness • Emotions • Focus • Resilience</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Step 3 -->
                                    <div class="flex items-start gap-4">
                                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 border rounded-lg md:w-14 md:h-14 bg-brand-cyan/20 border-brand-cyan border-cyan/30">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-book.png" alt="" class="w-6 h-6 md:w-10 md:h-10">
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold text-white ">Get your story</h3>
                                            <p class="text-sm text-white/70 md:text-base leading-5">Your child becomes the main character in a warm, personalized tale.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Section 1 Decorations - Mushrooms & Fireflies -->
                        <div class="absolute inset-0 pointer-events-none section-decorations" :class="{ 'active': currentSection === 0 }">
                            <!-- Mushrooms -->
                            <div class="mushroom-glow absolute bottom-16 right-[5%] lg:right-[10%]">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/mushrooms.png" alt="" class="w-32 md:w-40 lg:w-48">
                            </div>
                            
                            <!-- Fireflies -->
                            <div class="firefly absolute bottom-28 right-[8%] w-2 h-2 bg-brand-cyan rounded-full" style="animation-delay: 0s;"></div>
                            <div class="firefly absolute bottom-36 right-[12%] w-1.5 h-1.5 bg-brand-cyan-light rounded-full" style="animation-delay: 0.5s;"></div>
                            <div class="firefly absolute bottom-24 right-[15%] w-1 h-1 bg-brand-cyan rounded-full" style="animation-delay: 1s;"></div>
                            <div class="firefly absolute bottom-44 right-[6%] w-1.5 h-1.5 bg-brand-cyan rounded-full" style="animation-delay: 1.5s;"></div>
                            <div class="firefly absolute bottom-32 right-[18%] w-1 h-1 bg-brand-cyan-light rounded-full" style="animation-delay: 2s;"></div>
                        </div>
                    </section>
                    
                    <!-- Section 2: WHY STORIES MATTER? -->
                    <section class="relative flex items-center h-full px-6 py-8 section-panel">
                        <div class="max-w-2xl space-y-6 md:space-y-8">
                            <!-- Heading -->
                            <h2 class="text-4xl font-bold tracking-wide lg:text-5xl">
                                <span class="text-white">WHY STORIES </span>
                                <span class="text-5xl text-brand-cyan lg:text-5xl font-grinchmas">MATTER?</span>
                            </h2>
                            
                            <!-- Description -->
                            <div class="max-w-xl space-y-4">
                                <p class="text-base leading-relaxed text-white font-semibold md:text-lg">
                                    Stories help children understand big ideas and big feelings in simple, playful ways.
                                    They make emotions easier to recognise, routines easier to accept, and learning feel natural.
                                </p>
                            </div>
                            
                            <!-- Benefits List -->
                            <div class="space-y-4">
                                <p class="text-base font-semibold text-white md:text-lg">
                                    Stories also support the moments that matter most to parents and teachers:
                                </p>
                                
                                <ul class="space-y-3">
                                    <li class="flex items-start gap-3">
                                        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-7 h-7 flex-shrink-0">
                                        <p class="text-white/90 leading-7">
                                            <span class="font-semibold">Helps with transitions</span>
                                            <span class="text-white/70"> (new school, new sibling)</span>
                                        </p>
                                    </li>
                                    <li class="flex items-start gap-3">
                                        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-7 h-7 flex-shrink-0">
                                        <p class="text-white/90 leading-7">
                                            <span class="font-semibold">Helps with emotions</span>
                                            <span class="text-white/70"> (fear, frustration, bedtime)</span>
                                        </p>
                                    </li>
                                    <li class="flex items-start gap-3">
                                        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/icon-star.png" alt="" class="w-7 h-7 flex-shrink-0">
                                        <p class="text-white/90 leading-7">
                                            <span class="font-semibold">Helps with social skills</span>
                                            <span class="text-white/70"> (sharing, friendship)</span>
                                        </p>
                                    </li>
                                </ul>
                            </div>
                            
                            <!-- Closing paragraph -->
                            <p class="max-w-xl text-base text-white/80 md:text-lg">
                                When stories match a child's interests, attention grows — and so does engagement.
                            </p>
                            
                            <!-- CTA Button -->
                            <div class="pt-2">
                                <button class="px-9 py-3 text-lg font-bold tracking-wide rounded-full btn-glow bg-brand-cyan md:text-2xl md:px-12 font-grinchmas text-white">
                                    Create Your Story
                                </button>
                            </div>
                        </div>
                        
                        <!-- Section 2 Decorations - Floating Leaves -->
                        <div class="absolute inset-0 pointer-events-none section-decorations" :class="{ 'active': currentSection === 1 }">
                            <div class="leaf-float absolute top-1/4 right-[8%]" style="animation-delay: 0s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/leaf-1.png" alt="" class="w-14 md:w-18 opacity-70">
                            </div>
                            <div class="leaf-float absolute bottom-1/3 right-[15%]" style="animation-delay: 1s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/leaf-2.png" alt="" class="w-8 opacity-50 md:w-10">
                            </div>
                            <div class="leaf-float absolute top-1/2 right-[5%]" style="animation-delay: 2s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/leaf-1.png" alt="" class="w-6 rotate-45 md:w-8 opacity-40">
                            </div>
                            <div class="leaf-float absolute top-[35%] right-[12%]" style="animation-delay: 0.5s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/leaf-3.png" alt="" class="w-10 md:w-12 opacity-60 -rotate-12">
                            </div>
                        </div>
                    </section>
                    
                    <!-- Section 3: LOG IN / SIGN UP -->
                    <section class="relative flex items-center h-full px-6 py-8 section-panel" x-data="{ showPassword: false }">
                        <div class="space-y-6 md:space-y-8">
                            <!-- Heading -->
                            <h2 class="text-4xl font-bold tracking-wide md:text-5xl">
                                <span class="text-white">LOG IN / </span>
                                <span class="text-brand-cyan">SIGN UP</span>
                            </h2>
                            
                            <!-- Subtitle -->
                            <p class="text-base text-white/90 md:text-lg">
                                Save your stories and keep <span class="font-semibold text-brand-cyan font-grinchmas">WHO</span> close to your child's world.
                            </p>
                            
                            <!-- Login Form -->
                            <div class="space-y-5">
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
                                            placeholder="Password"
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
                                </div>
                                
                                <!-- Forgot Password -->
                                <a href="#" class="inline-block text-sm transition-colors text-white/70 hover:text-brand-cyan">
                                    Forgot Password?
                                </a>
                                
                                <!-- Sign In Button -->
                                <div>
                                    <button class="px-9 py-3 text-lg font-bold tracking-wide rounded-full btn-glow bg-brand-cyan md:text-2xl md:px-12 font-grinchmas text-white">
                                        Create Your Story
                                    </button>
                                </div>
                                
                                <!-- Register Link -->
                                <p class="text-white/70">
                                    Don't have an account yet? 
                                    <a href="#" class="transition-colors text-brand-cyan hover:text-brand-cyan-light">Register for free</a>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Section 3 Decorations - Mushrooms, Chevrons & Fireflies -->
                        <div class="absolute inset-0 pointer-events-none section-decorations" :class="{ 'active': currentSection === 2 }">
                            <!-- Mushrooms -->
                            <div class="mushroom-glow absolute bottom-20 right-[8%]">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/shrooms.png" alt="" class="w-28 md:w-36 lg:w-44">
                            </div>
                            
                            <!-- Falling Chevrons -->
                            <svg class="chevron-fall absolute top-1/4 right-[12%] w-6 h-6 text-brand-cyan/40" style="animation-delay: 0s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            <svg class="chevron-fall absolute top-1/3 right-[8%] w-5 h-5 text-brand-cyan/30" style="animation-delay: 0.5s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            <svg class="chevron-fall absolute top-[40%] right-[15%] w-6 h-6 text-brand-cyan/40" style="animation-delay: 1s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            <svg class="chevron-fall absolute top-1/2 right-[10%] w-4 h-4 text-brand-cyan/25" style="animation-delay: 1.5s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            <svg class="chevron-fall absolute top-[55%] right-[5%] w-5 h-5 text-brand-cyan/35" style="animation-delay: 2s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            
                            <!-- Fireflies -->
                            <div class="firefly absolute bottom-32 right-[12%] w-2 h-2 bg-brand-cyan rounded-full" style="animation-delay: 0.3s;"></div>
                            <div class="firefly absolute bottom-40 right-[8%] w-1.5 h-1.5 bg-brand-cyan-light rounded-full" style="animation-delay: 0.8s;"></div>
                            <div class="firefly absolute bottom-28 right-[5%] w-1 h-1 bg-brand-cyan rounded-full" style="animation-delay: 1.3s;"></div>
                        </div>
                    </section>
                    
                    <!-- Section 4: CHOOSE YOUR PLAN -->
                    <section class="relative flex items-center h-full px-6 py-8 section-panel">
                        <div class="max-w-[80%] space-y-6">
                            <!-- Heading -->
                            <h2 class="text-3xl font-bold tracking-wide md:text-4xl lg:text-5xl">
                                <span class="text-white">CHOOSE YOUR </span>
                                <span class="text-brand-cyan">PLAN</span>
                            </h2>
                            
                            <!-- Pricing Cards -->
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 md:gap-5 items-center">

                                <div class="flex flex-col items-center group">
                                    <div class="mb-2 text-center">
                                        <span class="text-2xl font-bold tracking-wide font-grinchmas text-brand-cyan">WHO</span>
                                        <h3 class="text-lg font-semibold tracking-wide text-white">BEGIN</h3>
                                    </div>

                                    <div class="flex flex-col items-center p-4 text-center transition-colors border bg-brand-cyan/20 backdrop-blur-sm border-brand-cyan/70 rounded-2xl md:p-5 hover:border-brand-cyan group-hover:bg-brand-cyan/80">                                    
                                        <div class="mb-3">
                                            <span class="text-2xl font-bold text-white">free</span>
                                        </div>
                                        
                                        <div class="flex items-center justify-center h-20 mb-3 group-hover:h-28 transition-all ease-in-out duration-300">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/who-begin.png" alt="" class="w-14 md:w-16 opacity-80 group-hover:opacity-100 group-hover:scale-110 group-hover:w-24 transition-all ease-in-out duration-300">
                                        </div>
                                        
                                        <div class="mb-4 space-y-1 text-sm text-white">
                                            <p class="font-semibold">5 stories / month</p>
                                            <p class="text-center text-white/80">personalized with your child's name and interests</p>
                                        </div>
                                        
                                        <button class="px-6 py-3 mt-auto text-sm font-bold tracking-wide rounded-full bg-brand-cyan group-hover:shadow-lg group-hover:shadow-cyan/30 font-grinchmas text-white group-hover:text-brand-cyan group-hover:bg-white transition-all ease-in-out duration-300">
                                            begin with who
                                        </button>
                                    </div>
                                </div>                                
                                
                                <div class="flex flex-col items-center group">
                                    <div class="mb-2 text-center">
                                        <span class="text-2xl font-bold tracking-wide font-grinchmas text-brand-cyan">WHO</span>
                                        <h3 class="text-lg font-semibold tracking-wide text-white">ADVENTURE</h3>
                                    </div>
                                    <div class="flex flex-col items-center p-4 text-center transition-colors border bg-brand-cyan/20 backdrop-blur-sm border-brand-cyan/70 rounded-2xl md:p-5 hover:border-brand-cyan group-hover:bg-brand-cyan/80">                                        
                                        <div class="mb-3">
                                            <span class="text-3xl font-bold text-white ">6<sup>€</sup></span>
                                            <span class="block text-sm text-white/60">month</span>
                                        </div>
                                        
                                        <div class="relative flex items-center justify-center h-32 mb-3 group-hover:h-36 transition-all ease-in-out duration-300">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/who-adventure.png" alt="" class="w-32 transition-transform md:w-32 group-hover:scale-105">
                                        </div>
                                        
                                        <div class="mb-4 space-y-1 text-sm">
                                            <p class="font-semibold text-white">30 stories / month</p>
                                            <p class="text-white/80">personalized with your child's name and interests</p>
                                        </div>
                                        
                                        <button class="px-6 py-3 mt-auto text-sm font-bold tracking-wide rounded-full bg-brand-cyan group-hover:shadow-lg group-hover:shadow-cyan/30 font-grinchmas text-white group-hover:text-brand-cyan group-hover:bg-white transition-all ease-in-out duration-300">
                                            start the adventure
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="flex flex-col items-center group">
                                    <div class="mb-2 text-center">
                                        <span class="text-2xl font-bold tracking-wide font-grinchmas text-brand-cyan">WHO</span>
                                        <h3 class="text-lg font-semibold tracking-wide text-white">UNIVERSE</h3>
                                    </div>
                                    <div class="flex flex-col items-center p-4 text-center transition-colors border bg-brand-cyan/20 backdrop-blur-sm border-brand-cyan/70 rounded-2xl md:p-5 hover:border-brand-cyan group-hover:bg-brand-cyan/80">
                                        
                                        <div class="mb-3">
                                            <span class="text-3xl font-bold text-white">10<sup>€</sup></span>
                                            <span class="block text-sm text-white/60">month</span>
                                        </div>
                                        
                                        <div class="flex items-center justify-center h-20 mb-3 group-hover:h-28 transition-all ease-in-out duration-300">
                                            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/who-universe.png" alt="" class="w-14 md:w-16 opacity-80 group-hover:opacity-100 group-hover:scale-110 group-hover:w-24 transition-all ease-in-out duration-300">
                                        </div>
                                        
                                        <div class="mb-4 space-y-1 text-xs">
                                            <p class="font-semibold text-white text-sm">30 stories / month</p>
                                            <p class="text-white/80">personalized with your child's name and interests</p>
                                            <p class="text-white/80">cover image for every story</p>
                                            <p class="text-white/80">print-ready book (extra)</p>
                                        </div>
                                        
                                        <button class="px-6 py-3 mt-auto text-sm font-bold tracking-wide rounded-full bg-brand-cyan group-hover:shadow-lg group-hover:shadow-cyan/30 font-grinchmas text-white group-hover:text-brand-cyan group-hover:bg-white transition-all ease-in-out duration-300">
                                            explore the universe
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Section 4 Decorations - Butterflies -->
                        <div class="absolute inset-0 pointer-events-none section-decorations" :class="{ 'active': currentSection === 3 }">
                            <div class="butterfly-float absolute top-24 right-[10%]" style="animation-delay: 0s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/butterfly-1.png" alt="" class="w-12 md:w-16 opacity-70">
                            </div>
                            <div class="butterfly-float absolute top-1/2 right-[5%]" style="animation-delay: 1.5s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/butterfly-2.png" alt="" class="w-8 md:w-10 opacity-60">
                            </div>
                            <div class="butterfly-float absolute bottom-1/3 right-[12%]" style="animation-delay: 3s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/butterfly-3.png" alt="" class="w-6 opacity-50 md:w-8">
                            </div>
                            <div class="butterfly-float absolute top-[40%] right-[15%]" style="animation-delay: 2s;">
                                <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/butterfly-2.png" alt="" class="w-10 md:w-12 opacity-55">
                            </div>
                        </div>
                    </section>
                    
                </div>
                
                <!-- Static Progress Indicator (inside left container, always visible) -->
                <div class="absolute z-20 flex items-center gap-3 bottom-4 left-6 md:left-12 lg:left-16">
                    <div class="progress-pill" :class="{ 'active': currentSection === 0 }"></div>
                    <div class="progress-pill" :class="{ 'active': currentSection === 1 }"></div>
                    <div class="progress-pill" :class="{ 'active': currentSection === 2 }"></div>
                    <div class="progress-pill" :class="{ 'active': currentSection === 3 }"></div>
                </div>
            </div>
            
            <!-- Right Side - Fixed Character & Title -->
            <div class="hidden lg:flex lg:w-[45%] xl:w-[40%] flex-col items-center justify-center relative pr-8">
                <!-- Story Title -->
                <div class="relative text-center">
                    <h2 class="text-3xl font-bold tracking-wider text-white font-grinchmas md:text-4xl lg:text-5xl">
                        THE STORY OF
                        <span class="block mt-2 text-6xl font-bold tracking-wider md:text-7xl lg:text-8xl text-brand-cyan">
                            WHO
                        </span>
                    </h2>
                </div>
                
                <!-- Character -->
                <div class="mt-4">
                    <img 
                        src="<?php echo get_template_directory_uri(); ?>/resources/images/home/who-home.png" 
                        alt="WHO Character" 
                        class="w-full lg:max-w-[480px]"
                    >
                </div>
            </div>
            
        </div>
    </main>

<?php get_footer('blue'); ?>