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

                <!-- Layer 3: Game Interface -->
                <div class="col-start-1 row-start-1 w-full h-full flex flex-col">
                    <!-- Navigation Header -->
                    <nav class="bg-black/20 backdrop-blur-sm border-b border-white/10 p-4">
                        <div class="flex justify-center items-center gap-6 max-w-7xl mx-auto">
                            <template v-for="item in navigationItems" :key="item.id">
                                <button
                                    @click="navigateTo(item.id)"
                                    class="group flex flex-col items-center p-3 rounded-lg transition-all duration-300 hover:bg-white/10 hover:scale-105"
                                    :class="{
                                        'bg-white/20 border border-blue-400/50': currentView === item.id,
                                        'hover:bg-white/10': currentView !== item.id
                                    }"
                                    :title="item.description"
                                >
                                    <!-- Navigation Image -->
                                    <div class="w-16 h-16 mb-2 rounded-lg overflow-hidden border border-white/20 shadow-lg">
                                        <img 
                                            :src="item.image"
                                            :alt="item.label"
                                            class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110"
                                        >
                                    </div>
                                    
                                    <!-- Navigation Label -->
                                    <span 
                                        class="text-sm font-bronzetti tracking-wide transition-colors duration-300"
                                        :style="{ color: 'oklch(0.87 0.18 94.24)' }"
                                    >
                                        {{ item.label }}
                                    </span>
                                    
                                    <!-- Active Indicator -->
                                    <div 
                                        v-if="currentView === item.id"
                                        class="w-1 h-1 mt-1 bg-blue-400 rounded-full"
                                    ></div>
                                </button>
                            </template>
                        </div>
                    </nav>

                    <!-- Main Content Area -->
                    <div class="flex-1 relative">
                        <!-- Current View Content -->
                        <div class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center">
                                <div class="mb-4">
                                    <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-blue-500/20 backdrop-blur-sm flex items-center justify-center">
                                        <svg class="w-10 h-10 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 7.172V5L8 4z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <h2 
                                    class="text-2xl font-bronzetti mb-2 tracking-wide"
                                    :style="{ color: 'oklch(0.87 0.18 94.24)' }"
                                >
                                    {{ navigationItems.find(item => item.id === currentView)?.label || 'Ocean Map' }}
                                </h2>
                                <p class="text-blue-200/80 text-lg mb-4">
                                    {{ navigationItems.find(item => item.id === currentView)?.description || 'Explore the depths' }}
                                </p>
                                <div class="text-sm text-blue-300/60">
                                    Phase: {{ gamePhase }} | Stage: {{ gameStage }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
    gameData?: any;
    playerData?: any;  
    missionData?: any;
    mission: string;
    playerColor: string;
}

const props = defineProps<Props>();

// Console log the data to examine public vs private properties
if (props.gameData) {
    console.log('=== GAME DATA RECEIVED ===');
    console.log('Public Game Data:', {
        id: props.gameData.id,
        mission: props.gameData.mission,
        status: props.gameData.status,
        phase: props.gameData.phase,
        round: props.gameData.round,
        started_at: props.gameData.started_at
    });
    console.log('Private Game State (should not be sent in production):', props.gameData.private_game_state);
    
    console.log('=== PLAYER DATA RECEIVED ===');
    console.log('Public Player Data:', {
        id: props.playerData.id,
        user_id: props.playerData.user_id,
        color: props.playerData.color,
        turn_order: props.playerData.turn_order,
        is_active: props.playerData.is_active,
        resources: props.playerData.resources
    });
    console.log('Private Player Data (should not be sent in production):', props.playerData.private_player_data);
    
    console.log('=== MISSION DATA RECEIVED ===');
    console.log('Mission Data:', props.missionData);
}

// Component state
const gameCanvasContainer = ref(null);
const isInitializing = ref(true);
const initializationMessage = ref('Preparing your expedition...');

// Game state
const currentView = ref('ocean-board'); // Default view
const gamePhase = ref('exploration'); // Current game phase
const gameStage = ref('player-turn'); // Current game stage

// Navigation items with their images and labels
const navigationItems = ref([
    {
        id: 'player-board',
        label: 'Your Board',
        image: `/images/player/${props.playerColor}/player-board-${props.playerColor}.jpg`,
        description: 'View your player board and track cubes'
    },
    {
        id: 'specialists',
        label: 'Specialists',
        image: '/images/specialists/1-acoustics-engineer.jpg',
        description: 'Manage your specialist cards'
    },
    {
        id: 'specialist-tray',
        label: 'Specialist Tray',
        image: '/images/specialists/15-mentor.jpg',
        description: 'Available specialists for recruitment'
    },
    {
        id: 'mission-board',
        label: 'Mission Board',
        image: '/images/missions/mission-1.jpg',
        description: 'Track mission progress and impact tokens'
    },
    {
        id: 'journals',
        label: 'Journals',
        image: '/images/journals/journal-back.jpg',
        description: 'Available journal cards and deck'
    },
    {
        id: 'ocean-board',
        label: 'Ocean Map',
        image: '/images/ocean-boards/zone-1.jpg',
        description: 'Explore the ocean board grid'
    },
    {
        id: 'other-players',
        label: 'Other Players',
        image: '/images/player/red/player-board-red.jpg',
        description: 'View other players\' boards'
    }
]);

// Handle navigation clicks
const navigateTo = (viewId) => {
    currentView.value = viewId;
    console.log(`Navigating to: ${viewId}`);
};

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


onMounted(async () => {
    // Start game initialization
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
