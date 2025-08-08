<template>
    <Head title="Debug: Card Animations" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Card Animations
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Zone 1 Card Deck Animation</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                Click on the deck to flip a card over with scaling animation and sound effect.
                            </p>
                        </div>
                        
                        <div class="flex justify-center items-center min-h-[400px] bg-gray-50 dark:bg-gray-900 rounded-lg">
                            <div class="relative">
                                <!-- Card deck container -->
                                <div 
                                    class="card-deck relative cursor-pointer select-none"
                                    @click="flipCard"
                                >
                                    <!-- Multiple cards stacked to show depth -->
                                    <div 
                                        v-for="n in 3" 
                                        :key="n" 
                                        class="absolute card-shadow"
                                        :style="{ 
                                            transform: `translate(${(n-1) * 2}px, ${(n-1) * -2}px)`,
                                            zIndex: n === 3 ? 10 : n
                                        }"
                                    >
                                        <div class="w-72 h-48 bg-gray-300 rounded-lg border-2 border-gray-400"></div>
                                    </div>
                                    
                                    <!-- Main flippable card -->
                                    <div 
                                        class="card-container relative"
                                        :class="{ 
                                            'flipped': isFlipped,
                                            'animating': isAnimating,
                                            'scaling': isScaling
                                        }"
                                        style="z-index: 20;"
                                    >
                                        <div class="card-inner">
                                            <!-- Card back (zone-1 backing) -->
                                            <div class="card-face card-back">
                                                <img 
                                                    src="/images/zone-1.jpg" 
                                                    alt="Zone 1 Card Back"
                                                    class="w-72 h-48 object-cover rounded-lg border-2 border-gray-400 shadow-lg"
                                                />
                                            </div>
                                            
                                            <!-- Card front (random zone 1 card) -->
                                            <div class="card-face card-front">
                                                <img 
                                                    :src="currentCardImage" 
                                                    :alt="`Zone 1 Board ${currentCardNumber}`"
                                                    class="w-72 h-48 object-cover rounded-lg border-2 border-gray-400 shadow-lg"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Reset button -->
                                <button 
                                    @click="resetDeck" 
                                    class="mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-200 block mx-auto"
                                    :disabled="isAnimating"
                                >
                                    Reset Deck
                                </button>
                            </div>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Animation Features:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Card flip animation with 3D rotation</li>
                                <li>Scaling effect to simulate lifting the card</li>
                                <li>Sound effect during card flip (500-1000ms timing)</li>
                                <li>Random Zone 1 card revealed on each flip</li>
                                <li>Stacked deck appearance for depth</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { ref, onMounted } from 'vue';

const isFlipped = ref(false);
const isAnimating = ref(false);
const isScaling = ref(false);
const currentCardNumber = ref(1);
const currentCardImage = ref('');

// Zone 1 has 8 cards available
const ZONE_1_CARD_COUNT = 8;

// Audio for card flip sound
let cardFlipAudio = null;

const generateRandomCard = () => {
    currentCardNumber.value = Math.floor(Math.random() * ZONE_1_CARD_COUNT) + 1;
    currentCardImage.value = `/images/ocean-boards/zone-1/zone-1-board-${currentCardNumber.value}.jpg`;
};

const flipCard = async () => {
    if (isAnimating.value) return;
    
    // Generate new random card for this flip
    generateRandomCard();
    
    isAnimating.value = true;
    isScaling.value = true;
    
    // Play sound effect (disabled for now - will add proper card flip sound later)
    // if (cardFlipAudio) {
    //     cardFlipAudio.currentTime = 0;
    //     cardFlipAudio.play().catch(e => console.log('Audio play failed:', e));
    // }
    
    // Start flip animation after brief scaling
    setTimeout(() => {
        isFlipped.value = true;
    }, 100);
    
    // End scaling effect
    setTimeout(() => {
        isScaling.value = false;
    }, 200);
    
    // End animation
    setTimeout(() => {
        isAnimating.value = false;
    }, 800);
};

const resetDeck = () => {
    if (isAnimating.value) return;
    
    isFlipped.value = false;
    isScaling.value = false;
    generateRandomCard();
};

onMounted(() => {
    // Initialize with a random card
    generateRandomCard();
    
    // Audio will be set up later with proper card flip sound
    // cardFlipAudio = new Audio();
    // cardFlipAudio.src = "/path/to/card-flip-sound.mp3";
});
</script>

<style scoped>
.card-deck {
    perspective: 1000px;
}

.card-container {
    position: relative;
    width: 18rem; /* w-72 */
    height: 12rem; /* h-48 */
    transition: transform 0.2s ease-out;
}

.card-container.scaling {
    transform: scale(1.1);
}

.card-inner {
    position: relative;
    width: 100%;
    height: 100%;
    transition: transform 0.8s;
    transform-style: preserve-3d;
}

.card-container.flipped .card-inner {
    transform: rotateY(180deg);
}

.card-face {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    border-radius: 0.5rem;
}

.card-front {
    transform: rotateY(180deg);
}

.card-shadow {
    opacity: 0.8;
    filter: brightness(0.9);
}

.card-container.animating {
    pointer-events: none;
}

/* Hover effect for better UX */
.card-deck:hover .card-container:not(.animating) {
    transform: translateY(-2px);
}

.card-deck:hover .card-container.scaling {
    transform: scale(1.1) translateY(-2px);
}
</style>