<!-- GLOBAL PAGE LOADING SKELETON SCREEN & 3D MINI TENT PITCHING ANIMATION -->
<div 
    id="page-loading-skeleton" 
    class="fixed inset-0 z-50 bg-[var(--bg)]/95 backdrop-blur-md flex flex-col items-center justify-center p-4 transition-opacity duration-300 opacity-0 pointer-events-none select-none"
    aria-hidden="true"
>
    <div class="max-w-md w-full bg-white dark:bg-[#12261A] p-6 sm:p-8 rounded-3xl border-2 border-[var(--border)] shadow-2xl space-y-6 text-center transform scale-95 transition-transform duration-300" id="loading-card">
        
        <!-- 3D MINI TENT PITCHING SVG ANIMATION -->
        <div class="relative w-36 h-32 mx-auto flex items-center justify-center">
            
            <!-- Outdoor Grass Ground Base -->
            <div class="absolute bottom-1 w-32 h-2.5 rounded-full bg-[#C2DDCD] dark:bg-[#255238] opacity-75"></div>

            <svg class="w-32 h-28 overflow-visible" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Ropes / Guy lines -->
                <path class="anim-tent-rope" d="M12 85L45 28" stroke="#62A67F" stroke-width="2.5" stroke-linecap="round"/>
                <path class="anim-tent-rope" d="M108 85L75 28" stroke="#62A67F" stroke-width="2.5" stroke-linecap="round"/>

                <!-- Pegs -->
                <path class="anim-tent-peg" d="M10 88L14 82" stroke="#1B3D29" stroke-width="3" stroke-linecap="round"/>
                <path class="anim-tent-peg" d="M110 88L106 82" stroke="#1B3D29" stroke-width="3" stroke-linecap="round"/>

                <!-- Tent Canvas Structure (Pitching Motion) -->
                <g class="anim-tent-pitch">
                    <!-- Tent Main Frame Body (Outdoor Forest Green) -->
                    <polygon points="60,18 20,84 100,84" fill="#255238" stroke="#1B3D29" stroke-width="2" stroke-linejoin="round"/>
                    
                    <!-- Tent Facet / Shading Angle -->
                    <polygon points="60,18 60,84 100,84" fill="#1B3D29" opacity="0.45"/>

                    <!-- Tent Vestibule / Door Opening -->
                    <polygon points="60,34 38,84 82,84" fill="#12261A" stroke="#3E8A5E" stroke-width="1.5"/>
                    <polygon points="60,34 60,84 82,84" fill="#0A140E" opacity="0.6"/>

                    <!-- Top Cap / Rainfly Vent -->
                    <path d="M50 24C55 20 65 20 70 24L60 16Z" fill="#62A67F"/>
                </g>
            </svg>
        </div>

        <!-- Dynamic Loading Status Message -->
        <div class="space-y-1">
            <h4 class="font-extrabold text-sm sm:text-base text-[var(--text)] tracking-tight">Mendirikan Perlengkapan...</h4>
            <p class="text-xs text-[var(--text-muted)]">Menyiapkan data perlengkapan camping dan petualangan Anda.</p>
        </div>

        <!-- SKELETON SHIMMER PLACEHOLDER BARS -->
        <div class="space-y-2.5 pt-2">
            <div class="h-3 rounded-full skeleton-shimmer w-3/4 mx-auto"></div>
            <div class="h-2.5 rounded-full skeleton-shimmer w-1/2 mx-auto"></div>
        </div>
    </div>
</div>
