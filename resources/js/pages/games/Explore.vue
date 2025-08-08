<template>
    <Head title="Deep Sea Explorer" />

    <div class="relative min-h-screen overflow-hidden">
        <!-- Stacked Background Layers using CSS Grid -->
        <div class="absolute inset-0">
            <div class="grid w-full h-full">
                <!-- Layer 1: Background Gradient -->
                <div class="col-start-1 row-start-1"
                     style="background: radial-gradient(55.8% 55.49% at 50% 55.49%, #264d4c 0%, rgba(25, 48, 47, 0) 100%);"
                >
                </div>

                <!-- Layer 2: SVG Texture Overlay -->
                <svg class="col-start-1 row-start-1 w-full h-full">
                    <defs>
                        <filter id="gameTexture">
                            <feTurbulence
                                type="turbulence"
                                baseFrequency="0.9997"
                                numOctaves="1"
                                stitchTiles="stitch"
                                result="noise"
                            />
                            <feColorMatrix
                                type="matrix"
                                values="0 0 0 0 0
                                0 0 0 0 0
                                0 0 0 0 0
                                0 0 0 1 0"
                                result="coloredNoise"
                            />
                        </filter>
                    </defs>
                    <rect width="100%" height="100%" filter="url(#gameTexture)"></rect>
                </svg>

                <!-- Layer 3: Game Canvas -->
                <div
                    ref="gameCanvasContainer"
                    class="col-start-1 row-start-1 w-full h-full bg-none"
                ></div>
            </div>
        </div>

        <!-- Loading indicator while initializing game -->
        <div v-if="isInitializing" class="absolute inset-0 flex items-center justify-center z-50">
            <div class="text-center">
                <div class="mb-4">
                    <div class="animate-spin rounded-full h-12 w-12 border-4 border-blue-400 border-t-transparent mx-auto"></div>
                </div>
                <p class="text-white text-lg font-medium">{{ initializationMessage }}</p>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import axios from 'axios';

// Props from the route
interface Props {
    mission: string;
    playerColor: string;
}

const props = defineProps<Props>();

// Component state
const gameCanvasContainer = ref(null);
const isInitializing = ref(true);
const initializationMessage = ref('Preparing your expedition...');

// Initialize the game by firing the required events
const initializeGame = async () => {
    try {
        initializationMessage.value = 'Creating new game...';

        // Fire GameCreated event
        const gameResponse = await axios.post('/api/games', {
            mission: props.mission,
            player_color: props.playerColor,
            mode: 'solo'
        });

        const gameId = gameResponse.data.game_id;

        await new Promise(resolve => setTimeout(resolve, 500)); // Brief pause for UX

        initializationMessage.value = 'Joining expedition team...';

        // Fire PlayerJoined event
        await axios.post(`/api/games/${gameId}/join`, {
            player_color: props.playerColor
        });

        await new Promise(resolve => setTimeout(resolve, 500)); // Brief pause for UX

        initializationMessage.value = 'Beginning descent...';

        // Fire GameStarted event
        await axios.post(`/api/games/${gameId}/start`);

        await new Promise(resolve => setTimeout(resolve, 1000)); // Final pause

        // Game initialization complete
        isInitializing.value = false;

        console.log(`Game initialized successfully with mission: ${props.mission}, player color: ${props.playerColor}`);

    } catch (error) {
        console.error('Failed to initialize game:', error);
        initializationMessage.value = 'Failed to initialize game. Please try again.';

        // Show error for a moment, then allow retry
        setTimeout(() => {
            isInitializing.value = false;
        }, 2000);
    }
};

// Initialize Konva canvas (placeholder for now)
const initializeCanvas = () => {
    if (!gameCanvasContainer.value) return;

    // TODO: Initialize game canvas with Konva here
    // For now, just log that we're ready for canvas setup
    console.log('Canvas container ready for game initialization');
};

onMounted(async () => {
    // Start game initialization
    await initializeGame();

    // Initialize canvas after game events complete
    if (!isInitializing.value) {
        initializeCanvas();
    }
});
</script>

<style scoped>
/* Ensure the page takes full height */
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}
</style>
