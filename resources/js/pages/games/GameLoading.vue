<template>
    <Head title="Loading Game - Deep Sea Explorer" />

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

                <!-- Layer 3: Loading Content -->
                <div class="col-start-1 row-start-1 w-full h-full flex items-center justify-center">
                    <div class="text-center">
                        <div class="mb-8">
                            <div class="animate-spin rounded-full h-16 w-16 border-4 border-blue-400 border-t-transparent mx-auto mb-6"></div>
                        </div>
                        <h1 
                            class="text-3xl font-bronzetti mb-4 tracking-wide"
                            :style="{ color: 'oklch(0.87 0.18 94.24)' }"
                        >
                            {{ loadingMessage }}
                        </h1>
                        <div class="text-blue-200/80 text-lg mb-6">
                            Initializing your deep sea expedition...
                        </div>
                        <div class="text-sm text-blue-300/60">
                            Mission: {{ missionTitle }} | Team: {{ teamName }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import axios from 'axios';
import route from 'ziggy-js';

// Props from the route
interface Props {
    gameId: string;
    mission: string;
    playerColor: string;
}

const props = defineProps<Props>();

// Loading state
const loadingMessage = ref('Preparing your expedition...');

// Game info display
const missionTitle = ref('Mission 1: The Call of the Ocean');
const teamNames = {
    purple: 'OCTOPUS INC',
    red: 'REEF RANGERS', 
    white: 'CLEANWATER',
    yellow: 'SAND SHARKS'
};
const teamName = ref(teamNames[props.playerColor as keyof typeof teamNames] || 'Unknown Team');

// Initialize the game by firing the required events in sequence
const initializeGame = async () => {
    try {
        loadingMessage.value = 'Creating game session...';
        await new Promise(resolve => setTimeout(resolve, 1000));

        // Fire PlayerJoined event
        loadingMessage.value = 'Joining expedition team...';
        await axios.post(`/api/games/${props.gameId}/join`, {
            player_color: props.playerColor
        });
        
        await new Promise(resolve => setTimeout(resolve, 1000));

        // Fire GameStarted event
        loadingMessage.value = 'Beginning descent...';
        await axios.post(`/api/games/${props.gameId}/start`);
        
        await new Promise(resolve => setTimeout(resolve, 1500));

        loadingMessage.value = 'Descent complete!';
        await new Promise(resolve => setTimeout(resolve, 500));

        // Navigate to the explore page with the game data
        router.visit(route('games.explore', props.gameId));

    } catch (error) {
        console.error('Failed to initialize game:', error);
        loadingMessage.value = 'Failed to initialize game. Please try again.';
        
        // Show error for a moment, then redirect back
        setTimeout(() => {
            router.visit('/dashboard');
        }, 3000);
    }
};

onMounted(async () => {
    await initializeGame();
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