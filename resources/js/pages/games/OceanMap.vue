<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

interface Props {
    gameId: string;
    mission: any;
    startingBoards: any[];
    playerColor: string;
}

const props = defineProps<Props>();

// 5x5 grid representing the ocean board play area
const gridSize = 5;
const zones = ref<Array<Array<{ id: string; depth: number; board: any | null }>>>([]);

// Initialize the 5x5 grid with empty zones
for (let row = 0; row < gridSize; row++) {
    zones.value[row] = [];
    for (let col = 0; col < gridSize; col++) {
        zones.value[row][col] = {
            id: `zone-${row}-${col}`,
            depth: row + 1, // Row 0 = depth 1, Row 4 = depth 5
            board: null,
        };
    }
}

// Convert column letter to index (A=0, B=1, C=2, D=3, E=4)
const columnToIndex = (column: string): number => {
    return column.charCodeAt(0) - 'A'.charCodeAt(0);
};

// Place the starting boards from the mission setup
const placeStartingBoards = () => {
    props.startingBoards.forEach((boardConfig) => {
        const { board, position } = boardConfig;
        const rowIndex = position.zone - 1; // Zone 1 = row 0
        const colIndex = columnToIndex(position.column);
        
        if (rowIndex >= 0 && rowIndex < gridSize && colIndex >= 0 && colIndex < gridSize) {
            zones.value[rowIndex][colIndex].board = {
                id: board.id,
                name: board.name,
                image_path: board.image_path,
                zone: board.zone
            };
        }
    });
};

// Initialize the starting boards
placeStartingBoards();

// Hover state for zones
const hoveredZone = ref<string | null>(null);

// Modal state for board inspection
const selectedBoard = ref<any | null>(null);
const showModal = ref(false);

// Handle zone hover
const onZoneHover = (zoneId: string) => {
    hoveredZone.value = zoneId;
};

const onZoneLeave = () => {
    hoveredZone.value = null;
};

// Get zone class for styling
const getZoneClass = (zoneId: string, depth: number) => {
    const baseClasses = 'zone-slot';
    const hoverClass = hoveredZone.value === zoneId ? 'zone-hovered' : '';
    const depthClass = `zone-depth-${depth}`;

    return `${baseClasses} ${depthClass} ${hoverClass}`.trim();
};

// Handle board click for modal
const onBoardClick = async (board: any) => {
    if (board) {
        selectedBoard.value = board;
        showModal.value = true;
    }
};

// Close modal
const closeModal = () => {
    showModal.value = false;
    selectedBoard.value = null;
};

// Computed properties for UI display
const missionTitle = computed(() => props.mission.name || 'Unknown Mission');
const missionDescription = computed(() => props.mission.description || '');
</script>

<template>
    <Head :title="`Ocean Map - ${missionTitle}`" />

    <div class="ocean-map-container">
        <!-- Mission Header -->
        <div class="mission-header">
            <h1 class="mission-title">{{ missionTitle }}</h1>
            <p class="mission-description">{{ missionDescription }}</p>
        </div>

        <div class="ocean-grid">
            <!-- Depth labels on the left -->
            <div class="depth-labels">
                <div v-for="depth in gridSize" :key="`depth-${depth}`" class="depth-label">
                    <div class="depth-indicator">
                        <template v-for="gear in depth" :key="`gear-${depth}-${gear}`">
                            <span class="gear-symbol">⚙️</span>
                        </template>
                    </div>
                    <span class="depth-text">Zone {{ depth }}</span>
                </div>
            </div>

            <!-- 5x5 Grid of ocean board slots -->
            <div class="grid-area">
                <div v-for="(row, rowIndex) in zones" :key="`row-${rowIndex}`" class="grid-row">
                    <div
                        v-for="(zone, colIndex) in row"
                        :key="zone.id"
                        :class="getZoneClass(zone.id, zone.depth)"
                        @mouseenter="onZoneHover(zone.id)"
                        @mouseleave="onZoneLeave"
                    >
                        <div class="zone-content">
                            <!-- Ocean Board Image -->
                            <div v-if="zone.board" class="ocean-board" @click="onBoardClick(zone.board)">
                                <img :src="zone.board.image_path" :alt="zone.board.name" class="board-image" />
                                <div class="board-overlay">
                                    <span class="board-name">{{ zone.board.name }}</span>
                                </div>
                            </div>

                            <!-- Empty Zone Placeholder -->
                            <div v-else class="zone-placeholder">
                                <div class="zone-indicator">
                                    <span class="zone-coords">{{ String.fromCharCode(65 + colIndex) }}{{ rowIndex + 1 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ocean Board Modal -->
        <div v-if="showModal" class="modal-overlay" @click="closeModal">
            <div class="modal-content" @click.stop>
                <button @click="closeModal" class="modal-close">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
                <div class="modal-body">
                    <div class="board-container" v-if="selectedBoard">
                        <img :src="selectedBoard.image_path" :alt="selectedBoard.name" class="modal-image" />
                        <div class="board-info">
                            <h3 class="board-modal-title">{{ selectedBoard.name }}</h3>
                            <p class="board-zone">Zone {{ selectedBoard.zone }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ocean-map-container {
    min-height: 100vh;
    background: radial-gradient(ellipse at center, #1a2332 0%, #0f1419 70%);
    padding: 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.mission-header {
    text-align: center;
    margin-bottom: 2rem;
    max-width: 800px;
}

.mission-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #e2e8f0;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.8);
    margin-bottom: 1rem;
    font-family: 'Bronzetti', serif;
}

.mission-description {
    font-size: 1.125rem;
    color: #94a3b8;
    line-height: 1.6;
    margin: 0;
}

.ocean-grid {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
}

.depth-labels {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 1rem;
}

.depth-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #e2e8f0;
    font-weight: 600;
    height: 100px; /* Match zone slot height */
}

.depth-indicator {
    display: flex;
    gap: 0.25rem;
    align-items: center;
}

.gear-symbol {
    font-size: 1.2rem;
    filter: drop-shadow(0 0 3px rgba(255, 255, 255, 0.3));
}

.depth-text {
    font-size: 0.875rem;
    color: #94a3b8;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
}

.grid-area {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 1rem;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0.75rem;
    border: 2px solid rgba(255, 255, 255, 0.1);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.1),
        0 10px 25px rgba(0, 0, 0, 0.3);
}

.grid-row {
    display: flex;
    gap: 0.5rem;
}

.zone-slot {
    width: 150px;
    height: 100px;
    border: 2px dashed rgba(255, 255, 255, 0.3);
    border-radius: 0.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

/* Ocean depth gradient styling - light blue to dark blue */
.zone-depth-1 {
    border-color: rgba(135, 206, 235, 0.4); /* Light sky blue */
    background: linear-gradient(135deg, #87ceeb 0%, #4682b4 100%), radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
}

.zone-depth-2 {
    border-color: rgba(70, 130, 180, 0.4); /* Steel blue */
    background: linear-gradient(135deg, #4682b4 0%, #2e86ab 100%), radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
}

.zone-depth-3 {
    border-color: rgba(46, 134, 171, 0.4); /* Medium blue */
    background: linear-gradient(135deg, #2e86ab 0%, #1a5f7a 100%), radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
}

.zone-depth-4 {
    border-color: rgba(26, 95, 122, 0.4); /* Dark blue */
    background: linear-gradient(135deg, #1a5f7a 0%, #0f3e5a 100%), radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.06) 0%, transparent 50%);
}

.zone-depth-5 {
    border-color: rgba(15, 62, 90, 0.4); /* Deep navy */
    background: linear-gradient(135deg, #0f3e5a 0%, #0a2b3c 100%), radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.04) 0%, transparent 50%);
}

.zone-hovered {
    border-style: solid;
    border-width: 3px;
    transform: scale(1.03);
    box-shadow:
        0 0 20px rgba(135, 206, 235, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.zone-content {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.zone-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    opacity: 0.6;
    transition: opacity 0.3s ease;
}

.zone-slot:hover .zone-placeholder {
    opacity: 1;
}

.zone-indicator {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}

.zone-coords {
    font-size: 0.75rem;
    color: rgba(255, 255, 255, 0.6);
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    font-weight: 500;
}

/* Ocean Board Styling */
.ocean-board {
    width: 100%;
    height: 100%;
    position: relative;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow:
        0 4px 8px rgba(0, 0, 0, 0.3),
        0 0 0 2px rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
    cursor: pointer;
}

.board-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.board-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.4) 50%, transparent 100%);
    padding: 0.5rem;
    transform: translateY(100%);
    transition: transform 0.3s ease;
}

.zone-slot:hover .board-overlay {
    transform: translateY(0);
}

.board-name {
    color: white;
    font-size: 0.75rem;
    font-weight: 600;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
    line-height: 1.2;
}

.zone-slot:has(.ocean-board) {
    border: 2px solid rgba(255, 255, 255, 0.2);
    background: transparent;
}

.zone-slot:has(.ocean-board):hover {
    transform: scale(1.05);
    box-shadow:
        0 8px 25px rgba(0, 0, 0, 0.4),
        0 0 0 3px rgba(255, 255, 255, 0.3);
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 2rem;
}

.modal-content {
    background: #1a2332;
    border-radius: 1rem;
    border: 2px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
    max-width: 90vw;
    max-height: 90vh;
    overflow: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
}

.modal-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: rgba(0, 0, 0, 0.7);
    border: none;
    color: #94a3b8;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1001;
    backdrop-filter: blur(4px);
}

.modal-close:hover {
    color: #e2e8f0;
    background: rgba(255, 255, 255, 0.1);
}

.modal-body {
    padding: 1rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: auto;
    flex: 1;
}

.board-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}

.modal-image {
    max-width: 100%;
    max-height: 70vh;
    object-fit: contain;
    border-radius: 0.5rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.board-info {
    text-align: center;
    color: #e2e8f0;
}

.board-modal-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0 0 0.5rem 0;
}

.board-zone {
    color: #94a3b8;
    margin: 0;
    font-size: 1rem;
}
</style>