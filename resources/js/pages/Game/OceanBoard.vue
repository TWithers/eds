<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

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

// Initialize all zone stacks
const initializeZoneStacks = async () => {
    const usedBoardNames = ['The Sea Star', 'Volcanic Island', 'Kelp Forest', 'The Looking Glass'];

    for (let zone = 1; zone <= 5; zone++) {
        try {
            const response = await fetch(`/ocean-boards-zone-${zone}.json`);
            const zoneData = await response.json();

            // Get boards not already placed
            const availableBoards = zoneData.boards.filter((board: any) => !usedBoardNames.includes(board.name));

            // Shuffle the available boards
            zoneStacks.value[zone] = shuffleArray([...availableBoards]);
        } catch (error) {
            console.error(`Error loading zone ${zone} stack:`, error);
            zoneStacks.value[zone] = [];
        }
    }
};

// Utility function to shuffle array
const shuffleArray = (array: any[]) => {
    const shuffled = [...array];
    for (let i = shuffled.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
};

// Initialize on component mount
initializeZoneStacks();

// Mission 1 starting setup - 4 boards as shown in mission-1.jpg
// B1 (Row 0, Col 1): Volcanic Island
// C1 (Row 0, Col 2): The Sea Star
// C2 (Row 1, Col 2): The Looking Glass
// D1 (Row 0, Col 3): Kelp Forest (random choice for ?)
zones.value[0][1].board = {
    id: 3,
    name: 'Volcanic Island',
    image_path: '/images/ocean-boards/zone-1/zone-1-board-3.jpg',
};

zones.value[0][2].board = {
    id: 1,
    name: 'The Sea Star',
    image_path: '/images/ocean-boards/zone-1/zone-1-board-1.jpg',
};

zones.value[1][2].board = {
    id: 1,
    name: 'The Looking Glass',
    image_path: '/images/ocean-boards/zone-2/zone-2-board-1.jpg',
};

zones.value[0][3].board = {
    id: 4,
    name: 'Kelp Forest',
    image_path: '/images/ocean-boards/zone-1/zone-1-board-4.jpg',
};

// Hover state for zones
const hoveredZone = ref<string | null>(null);

// Modal state for board inspection
const selectedBoard = ref<any | null>(null);
const showModal = ref(false);
const selectedBoardData = ref<any | null>(null);
const hoveredAction = ref<string | null>(null);

// Zone card stack state
const zoneStacks = ref<{ [key: number]: any[] }>({ 1: [], 2: [], 3: [], 4: [], 5: [] });
const drawnCards = ref<any[]>([]);
const selectedDrawnCard = ref<any | null>(null);
const showCardSelection = ref(false);
const placementMode = ref(false);
const pendingPlacement = ref<{ card: any; position: { row: number; col: number } } | null>(null);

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
        selectedBoardData.value = await getBoardData(board);
    }
};

// Get board data including coordinates
const getBoardData = async (board: any) => {
    try {
        let zoneData;
        if (board.image_path.includes('zone-1')) {
            const response = await fetch('/ocean-boards-zone-1.json');
            zoneData = await response.json();
        } else if (board.image_path.includes('zone-2')) {
            const response = await fetch('/ocean-boards-zone-2.json');
            zoneData = await response.json();
        }

        if (zoneData && zoneData.boards) {
            return zoneData.boards.find((b: any) => b.name === board.name);
        }
        return null;
    } catch (error) {
        console.error('Error loading board data:', error);
        return null;
    }
};

// Handle action area hover
const onActionHover = (actionId: string) => {
    hoveredAction.value = actionId;
};

const onActionLeave = () => {
    hoveredAction.value = null;
};

// Handle action click
const onActionClick = (feature: any, position?: number) => {
    console.log(`Action clicked: ${feature.type}`, feature, position);
    // Here you would implement the actual action logic
};

// Close modal
const closeModal = () => {
    showModal.value = false;
    selectedBoard.value = null;
};

// Zone stack interactions
const onStackClick = (zone: number) => {
    if (drawnCards.value.length < 2 && zoneStacks.value[zone].length > 0) {
        // Draw a card (face down initially)
        const drawnCard = zoneStacks.value[zone].pop();
        if (drawnCard) {
            drawnCards.value.push(drawnCard);
        }
    }
};

const confirmCardDraw = () => {
    if (drawnCards.value.length === 2) {
        showCardSelection.value = true;
    }
};

const selectCard = (card: any) => {
    selectedDrawnCard.value = card;
    showCardSelection.value = false;
    placementMode.value = true;
};

const onZoneClick = (row: number, col: number) => {
    if (placementMode.value && selectedDrawnCard.value && !zones.value[row][col].board) {
        // Check if placement is valid
        if (isValidPlacement(selectedDrawnCard.value, row, col)) {
            // Show preview placement
            pendingPlacement.value = {
                card: selectedDrawnCard.value,
                position: { row, col },
            };
        }
        // If invalid, do nothing (no feedback)
    }
};

// Check if card placement is valid
const isValidPlacement = (card: any, row: number, col: number) => {
    // Zone restriction: Zone 1 cards can only go in Zone 1 (row 0)
    const cardZone = getCardZone(card);
    const targetZone = row + 1; // row 0 = zone 1, row 1 = zone 2, etc.

    if (cardZone !== targetZone) {
        return false;
    }

    // Adjacency check: Must be adjacent to existing card
    return isAdjacentToExistingCard(row, col);
};

// Get the zone number from card data
const getCardZone = (card: any) => {
    if (card.image_path.includes('zone-1')) return 1;
    if (card.image_path.includes('zone-2')) return 2;
    if (card.image_path.includes('zone-3')) return 3;
    if (card.image_path.includes('zone-4')) return 4;
    if (card.image_path.includes('zone-5')) return 5;
    return 1; // Default to zone 1
};

// Check if position is adjacent to existing card
const isAdjacentToExistingCard = (row: number, col: number) => {
    const directions = [
        [-1, 0],
        [1, 0],
        [0, -1],
        [0, 1], // up, down, left, right
    ];

    for (const [dRow, dCol] of directions) {
        const newRow = row + dRow;
        const newCol = col + dCol;

        // Check bounds
        if (newRow >= 0 && newRow < gridSize && newCol >= 0 && newCol < gridSize) {
            // Check if there's a card at this adjacent position
            if (zones.value[newRow][newCol].board) {
                return true;
            }
        }
    }

    return false;
};

// Check if a zone slot is valid for placement
const isZoneValidForPlacement = (row: number, col: number) => {
    if (!placementMode.value || !selectedDrawnCard.value || zones.value[row][col].board) {
        return true; // Not in placement mode or slot occupied
    }

    return isValidPlacement(selectedDrawnCard.value, row, col);
};

const confirmPlacement = () => {
    if (pendingPlacement.value) {
        const { card, position } = pendingPlacement.value;

        // Place the card
        zones.value[position.row][position.col].board = {
            id: card.id,
            name: card.name,
            image_path: card.image_path,
        };

        // Return other card to bottom of its stack
        const otherCard = drawnCards.value.find((c) => c.id !== card.id);
        if (otherCard) {
            const cardZone = getCardZone(otherCard);
            zoneStacks.value[cardZone].unshift(otherCard); // Add to bottom
        }

        // Reset state
        drawnCards.value = [];
        selectedDrawnCard.value = null;
        placementMode.value = false;
        pendingPlacement.value = null;
    }
};

const cancelPlacement = () => {
    pendingPlacement.value = null;
};

const resetCardDraw = () => {
    // Return cards to their respective stacks
    drawnCards.value.forEach((card) => {
        const cardZone = getCardZone(card);
        zoneStacks.value[cardZone].push(card);
    });

    drawnCards.value = [];
    showCardSelection.value = false;
    placementMode.value = false;
    selectedDrawnCard.value = null;
    pendingPlacement.value = null;
};
</script>

<template>
    <Head title="Ocean Board" />

    <div class="ocean-board-container">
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
                        :class="[
                            getZoneClass(zone.id, zone.depth),
                            {
                                'placement-preview':
                                    pendingPlacement && pendingPlacement.position.row === rowIndex && pendingPlacement.position.col === colIndex,
                                'invalid-placement': placementMode && !zone.board && !isZoneValidForPlacement(rowIndex, colIndex),
                                'valid-placement': placementMode && !zone.board && isZoneValidForPlacement(rowIndex, colIndex),
                            },
                        ]"
                        @mouseenter="onZoneHover(zone.id)"
                        @mouseleave="onZoneLeave"
                        @click="onZoneClick(rowIndex, colIndex)"
                    >
                        <div class="zone-content" :class="{ 'has-preview': pendingPlacement }">
                            <!-- Ocean Board Image -->
                            <div v-if="zone.board" class="ocean-board" @click="onBoardClick(zone.board)">
                                <img :src="zone.board.image_path" :alt="zone.board.name" class="board-image" />
                                <div class="board-overlay">
                                    <span class="board-name">{{ zone.board.name }}</span>
                                </div>
                            </div>

                            <!-- Placement Preview -->
                            <div
                                v-else-if="
                                    pendingPlacement && pendingPlacement.position.row === rowIndex && pendingPlacement.position.col === colIndex
                                "
                                class="placement-card-preview"
                            >
                                <img :src="pendingPlacement.card.image_path" :alt="pendingPlacement.card.name" class="preview-image" />
                            </div>

                            <!-- Empty Zone Placeholder -->
                            <div v-else class="zone-placeholder">
                                <div class="zone-indicator">
                                    <span class="zone-coords">{{ rowIndex + 1 }},{{ colIndex + 1 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Zone Card Stacks -->
            <div class="zone-stack-container">
                <div
                    v-for="zone in 5"
                    :key="`zone-${zone}`"
                    class="zone-stack"
                    @click="onStackClick(zone)"
                    :class="{ 'stack-disabled': drawnCards.length >= 2 }"
                >
                    <div class="stack-background"></div>
                    <div class="stack-cards">
                        <div
                            v-for="(card, index) in Math.min(zoneStacks[zone].length, 3)"
                            :key="index"
                            class="stack-card"
                            :style="{
                                transform: `translateY(-${index * 3}px) translateX(-${index * 2}px)`,
                                zIndex: 10 - index,
                            }"
                        >
                            <img :src="`/images/zone-${zone}.jpg`" :alt="`Zone ${zone} Card Back`" class="card-back-image" />
                        </div>
                    </div>
                    <div class="stack-label">
                        <span class="stack-title">Zone {{ zone }}</span>
                        <span class="stack-count">{{ zoneStacks[zone].length }} cards</span>
                    </div>
                </div>
            </div>

            <!-- Drawn Cards Area -->
            <div class="drawn-cards-area" v-if="drawnCards.length > 0">
                <div class="drawn-cards">
                    <div class="drawn-card-stack">
                        <div
                            v-for="(card, index) in drawnCards"
                            :key="card.id"
                            class="drawn-card"
                            :style="{
                                transform: `translateX(${index * 20}px)`,
                                zIndex: index + 1,
                            }"
                        >
                            <img
                                :src="`/images/zone-${getCardZone(card)}.jpg`"
                                :alt="`Face Down Zone ${getCardZone(card)} Card`"
                                class="card-back-image"
                            />
                        </div>
                    </div>
                    <div class="draw-actions">
                        <button v-if="drawnCards.length === 2" @click="confirmCardDraw" class="btn btn-primary">Reveal Cards</button>
                        <button @click="resetCardDraw" class="btn btn-secondary">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Selection Modal -->
        <div v-if="showCardSelection" class="modal-overlay" @click="showCardSelection = false">
            <div class="modal-content card-selection-modal" @click.stop>
                <div class="modal-header">
                    <h2 class="modal-title">Choose a Card to Place</h2>
                </div>
                <div class="card-selection-body">
                    <div v-for="card in drawnCards" :key="card.id" class="selectable-card" @click="selectCard(card)">
                        <img :src="card.image_path" :alt="card.name" class="selection-card-image" />
                        <div class="card-name">{{ card.name }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Placement Confirmation Modal -->
        <div v-if="pendingPlacement" class="modal-overlay">
            <div class="modal-content placement-modal" @click.stop>
                <div class="modal-header">
                    <h2 class="modal-title">Confirm Placement</h2>
                </div>
                <div class="placement-body">
                    <img :src="pendingPlacement.card.image_path" :alt="pendingPlacement.card.name" class="placement-preview" />
                    <p>
                        Place <strong>{{ pendingPlacement.card.name }}</strong> at position {{ pendingPlacement.position.row + 1 }},{{
                            pendingPlacement.position.col + 1
                        }}?
                    </p>
                    <div class="placement-actions">
                        <button @click="confirmPlacement" class="btn btn-primary">Confirm</button>
                        <button @click="cancelPlacement" class="btn btn-secondary">Cancel</button>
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
                    <div class="board-container" v-if="selectedBoard && selectedBoardData">
                        <img :src="selectedBoard.image_path" :alt="selectedBoard.name" class="modal-image" />

                        <!-- Interactive Action Areas -->
                        <div class="action-overlays" v-if="selectedBoardData && selectedBoardData.features && selectedBoardData.dimensions">
                            <!-- Journal Sites -->
                            <div
                                v-for="feature in selectedBoardData.features.filter((f: any) => f.type === 'journal_site' && f.coordinates)"
                                :key="`journal-${feature.position}`"
                                class="action-area journal-action"
                                :class="{ 'action-hovered': hoveredAction === `journal-${feature.position}` }"
                                :style="{
                                    left: `${(feature.coordinates.x / selectedBoardData.dimensions.width) * 100}%`,
                                    top: `${(feature.coordinates.y / selectedBoardData.dimensions.height) * 100}%`,
                                    width: `${((feature.coordinates.radius * 2) / selectedBoardData.dimensions.width) * 100}%`,
                                    height: `${((feature.coordinates.radius * 2) / selectedBoardData.dimensions.height) * 100}%`,
                                }"
                                @mouseenter="onActionHover(`journal-${feature.position}`)"
                                @mouseleave="onActionLeave"
                                @click="onActionClick(feature)"
                                :title="`Journal Site ${feature.position} (${feature.field_symbol || 'Unknown'})`"
                            >
                                <div class="action-icon journal-icon">📖</div>
                            </div>

                            <!-- Conservation Sites -->
                            <div
                                v-for="feature in selectedBoardData.features.filter((f: any) => f.type === 'conservation_site' && f.coordinates)"
                                :key="`conservation-${feature.position}`"
                                class="action-area conservation-action"
                                :class="{ 'action-hovered': hoveredAction === `conservation-${feature.position}` }"
                                :style="{
                                    left: `${(feature.coordinates.x / selectedBoardData.dimensions.width) * 100}%`,
                                    top: `${(feature.coordinates.y / selectedBoardData.dimensions.height) * 100}%`,
                                    width: `${(((feature.coordinates.radius || 25) * 2) / selectedBoardData.dimensions.width) * 100}%`,
                                    height: `${(((feature.coordinates.radius || 25) * 2) / selectedBoardData.dimensions.height) * 100}%`,
                                }"
                                @mouseenter="onActionHover(`conservation-${feature.position}`)"
                                @mouseleave="onActionLeave"
                                @click="onActionClick(feature)"
                                :title="`Conservation Site ${feature.position} (Cost: ${feature.research_cost || 0})`"
                            >
                                <div class="action-icon conservation-icon">🐢</div>
                            </div>

                            <!-- Sonar Track Spaces -->
                            <template
                                v-for="feature in selectedBoardData.features.filter((f: any) => f.type === 'sonar_track' && f.coordinates)"
                                :key="`sonar-${feature.position}`"
                            >
                                <div
                                    v-for="space in feature.coordinates"
                                    :key="`sonar-${feature.position}-${space.space}`"
                                    class="action-area sonar-action"
                                    :class="{ 'action-hovered': hoveredAction === `sonar-${feature.position}-${space.space}` }"
                                    :style="{
                                        left: `${(space.x / selectedBoardData.dimensions.width) * 100}%`,
                                        top: `${(space.y / selectedBoardData.dimensions.height) * 100}%`,
                                        width: `${((space.radius * 2) / selectedBoardData.dimensions.width) * 100}%`,
                                        height: `${((space.radius * 2) / selectedBoardData.dimensions.height) * 100}%`,
                                    }"
                                    @mouseenter="onActionHover(`sonar-${feature.position}-${space.space}`)"
                                    @mouseleave="onActionLeave"
                                    @click="onActionClick(feature, space.space)"
                                    :title="`Sonar Track ${feature.position}, Space ${space.space}`"
                                >
                                    <div class="action-icon sonar-icon">📡</div>
                                </div>
                            </template>

                            <!-- Dive Sites -->
                            <div
                                v-for="feature in selectedBoardData.features.filter((f: any) => f.type === 'dive_site' && f.coordinates)"
                                :key="`dive-${feature.position}`"
                                class="action-area dive-action"
                                :class="{ 'action-hovered': hoveredAction === `dive-${feature.position}` }"
                                :style="{
                                    left: `${(feature.coordinates.x / selectedBoardData.dimensions.width) * 100}%`,
                                    top: `${(feature.coordinates.y / selectedBoardData.dimensions.height) * 100}%`,
                                    width: `${((feature.coordinates.radius * 2) / selectedBoardData.dimensions.width) * 100}%`,
                                    height: `${((feature.coordinates.radius * 2) / selectedBoardData.dimensions.height) * 100}%`,
                                }"
                                @mouseenter="onActionHover(`dive-${feature.position}`)"
                                @mouseleave="onActionLeave"
                                @click="onActionClick(feature)"
                                :title="`Dive Site ${feature.position} (${feature.dive_token_count || 0} tokens)`"
                            >
                                <div class="action-icon dive-icon">🤿</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ocean-board-container {
    min-height: 100vh;
    background: radial-gradient(ellipse at center, #1a2332 0%, #0f1419 70%);
    padding: 2rem;
    display: flex;
    justify-content: center;
    align-items: center;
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

.zone-depth-1.zone-hovered {
    border-color: rgba(135, 206, 235, 0.8);
    box-shadow:
        0 0 25px rgba(135, 206, 235, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.zone-depth-2.zone-hovered {
    border-color: rgba(70, 130, 180, 0.8);
    box-shadow:
        0 0 25px rgba(70, 130, 180, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.zone-depth-3.zone-hovered {
    border-color: rgba(46, 134, 171, 0.8);
    box-shadow:
        0 0 25px rgba(46, 134, 171, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.zone-depth-4.zone-hovered {
    border-color: rgba(26, 95, 122, 0.8);
    box-shadow:
        0 0 25px rgba(26, 95, 122, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.zone-depth-5.zone-hovered {
    border-color: rgba(15, 62, 90, 0.8);
    box-shadow:
        0 0 25px rgba(15, 62, 90, 0.5),
        inset 0 1px 0 rgba(255, 255, 255, 0.15);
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

/* Add subtle animation */
.zone-slot::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: left 0.5s ease;
}

.zone-slot:hover::before {
    left: 100%;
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
    align-items: center;
    justify-content: center;
    overflow: auto;
    flex: 1;
}

.modal-image {
    max-width: 100%;
    max-height: 85vh;
    object-fit: contain;
    border-radius: 0.5rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

/* Prevent body scroll when modal is open */
body:has(.modal-overlay) {
    overflow: hidden;
}

/* Interactive Action Areas */
.board-container {
    position: relative;
    display: inline-block;
}

.action-overlays {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.action-area {
    position: absolute;
    border-radius: 50%;
    cursor: pointer;
    pointer-events: auto;
    transition: all 0.3s ease;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
}

.action-area:hover,
.action-hovered {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1.1);
}

.action-icon {
    font-size: 1.2rem;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.8);
    filter: drop-shadow(0 0 4px rgba(255, 255, 255, 0.4));
}

/* Journal Sites */
.journal-action {
    background: radial-gradient(circle, rgba(255, 193, 7, 0.8) 0%, rgba(255, 193, 7, 0.3) 70%, transparent 100%);
    border: 2px solid rgba(255, 193, 7, 0.6);
    box-shadow:
        0 0 15px rgba(255, 193, 7, 0.4),
        inset 0 0 10px rgba(255, 255, 255, 0.2);
}

.journal-action:hover,
.journal-action.action-hovered {
    background: radial-gradient(circle, rgba(255, 193, 7, 0.9) 0%, rgba(255, 193, 7, 0.4) 70%, transparent 100%);
    border-color: rgba(255, 193, 7, 0.9);
    box-shadow:
        0 0 25px rgba(255, 193, 7, 0.6),
        inset 0 0 15px rgba(255, 255, 255, 0.3);
}

/* Conservation Sites */
.conservation-action {
    background: radial-gradient(circle, rgba(34, 197, 94, 0.8) 0%, rgba(34, 197, 94, 0.3) 70%, transparent 100%);
    border: 2px solid rgba(34, 197, 94, 0.6);
    box-shadow:
        0 0 15px rgba(34, 197, 94, 0.4),
        inset 0 0 10px rgba(255, 255, 255, 0.2);
}

.conservation-action:hover,
.conservation-action.action-hovered {
    background: radial-gradient(circle, rgba(34, 197, 94, 0.9) 0%, rgba(34, 197, 94, 0.4) 70%, transparent 100%);
    border-color: rgba(34, 197, 94, 0.9);
    box-shadow:
        0 0 25px rgba(34, 197, 94, 0.6),
        inset 0 0 15px rgba(255, 255, 255, 0.3);
}

/* Sonar Track Spaces */
.sonar-action {
    background: radial-gradient(circle, rgba(59, 130, 246, 0.8) 0%, rgba(59, 130, 246, 0.3) 70%, transparent 100%);
    border: 2px solid rgba(59, 130, 246, 0.6);
    box-shadow:
        0 0 15px rgba(59, 130, 246, 0.4),
        inset 0 0 10px rgba(255, 255, 255, 0.2);
}

.sonar-action:hover,
.sonar-action.action-hovered {
    background: radial-gradient(circle, rgba(59, 130, 246, 0.9) 0%, rgba(59, 130, 246, 0.4) 70%, transparent 100%);
    border-color: rgba(59, 130, 246, 0.9);
    box-shadow:
        0 0 25px rgba(59, 130, 246, 0.6),
        inset 0 0 15px rgba(255, 255, 255, 0.3);
}

/* Dive Sites */
.dive-action {
    background: radial-gradient(circle, rgba(20, 184, 166, 0.8) 0%, rgba(20, 184, 166, 0.3) 70%, transparent 100%);
    border: 2px solid rgba(20, 184, 166, 0.6);
    box-shadow:
        0 0 15px rgba(20, 184, 166, 0.4),
        inset 0 0 10px rgba(255, 255, 255, 0.2);
}

.dive-action:hover,
.dive-action.action-hovered {
    background: radial-gradient(circle, rgba(20, 184, 166, 0.9) 0%, rgba(20, 184, 166, 0.4) 70%, transparent 100%);
    border-color: rgba(20, 184, 166, 0.9);
    box-shadow:
        0 0 25px rgba(20, 184, 166, 0.6),
        inset 0 0 15px rgba(255, 255, 255, 0.3);
}

/* Show action areas on board hover */
.board-container:hover .action-area {
    opacity: 0.6;
}

.board-container:hover .action-area:hover,
.board-container:hover .action-area.action-hovered {
    opacity: 1;
}

/* Zone Stack Styles */
.zone-stack-container {
    position: fixed;
    top: 2rem;
    right: 2rem;
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.75rem;
    z-index: 100;
    max-width: 650px;
}

.zone-stack {
    position: relative;
    width: 120px;
    height: 80px; /* 3:2 aspect ratio - 120:80 */
    cursor: pointer;
    transition: transform 0.3s ease;
}

.zone-stack:hover:not(.stack-disabled) {
    transform: scale(1.05);
}

.zone-stack.stack-disabled {
    opacity: 0.5;
    cursor: not-allowed;
    filter: grayscale(50%);
}

.stack-background {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.3);
    border-radius: 0.75rem;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

.stack-cards {
    position: relative;
    width: 100%;
    height: 100%;
}

.stack-card {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
}

.card-back-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.stack-label {
    position: absolute;
    bottom: -1.5rem;
    left: 0;
    right: 0;
    text-align: center;
    color: #e2e8f0;
}

.stack-title {
    display: block;
    font-weight: 600;
    font-size: 0.875rem;
}

.stack-count {
    display: block;
    font-size: 0.75rem;
    color: #94a3b8;
}

/* Drawn Cards */
.drawn-cards-area {
    position: fixed;
    top: 8rem;
    right: 2rem;
    z-index: 90;
}

.drawn-cards {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    background: rgba(0, 0, 0, 0.4);
    padding: 1rem;
    border-radius: 1rem;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

.drawn-card-stack {
    position: relative;
    width: 120px;
    height: 80px; /* 3:2 aspect ratio - 120:80 */
}

.drawn-card {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
}

.draw-actions {
    display: flex;
    gap: 0.5rem;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    border: none;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-primary {
    background: #3b82f6;
    color: white;
}

.btn-primary:hover {
    background: #2563eb;
}

.btn-secondary {
    background: #6b7280;
    color: white;
}

.btn-secondary:hover {
    background: #4b5563;
}

/* Card Selection Modal */
.card-selection-modal {
    max-width: 800px;
}

.card-selection-body {
    display: flex;
    gap: 2rem;
    padding: 2rem;
    justify-content: center;
}

.selectable-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    cursor: pointer;
    padding: 1rem;
    border-radius: 1rem;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.selectable-card:hover {
    border-color: #3b82f6;
    background: rgba(59, 130, 246, 0.1);
    transform: scale(1.05);
}

.selection-card-image {
    width: 200px;
    height: auto;
    border-radius: 0.5rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.card-name {
    color: #e2e8f0;
    font-weight: 600;
    text-align: center;
}

/* Placement Modal */
.placement-modal {
    max-width: 400px;
}

.placement-body {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
    padding: 2rem;
    text-align: center;
}

.placement-preview {
    width: 150px;
    height: auto;
    border-radius: 0.5rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.placement-body p {
    color: #e2e8f0;
    margin: 0;
}

.placement-actions {
    display: flex;
    gap: 1rem;
}

/* Zone placement preview */
.zone-slot.placement-preview {
    border: 3px solid #3b82f6;
    background: rgba(59, 130, 246, 0.2);
}

.zone-content.has-preview {
    opacity: 0.7;
}

.placement-card-preview {
    width: 100%;
    height: 100%;
    position: relative;
    border-radius: 0.5rem;
    overflow: hidden;
    opacity: 0.8;
}

.preview-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

/* Placement validation styles */
.zone-slot.invalid-placement {
    cursor: not-allowed;
    opacity: 0.3;
    filter: grayscale(100%);
}

.zone-slot.valid-placement {
    cursor: pointer;
    border: 2px dashed rgba(34, 197, 94, 0.6);
    background: rgba(34, 197, 94, 0.1);
}

.zone-slot.valid-placement:hover {
    border-color: rgba(34, 197, 94, 0.8);
    background: rgba(34, 197, 94, 0.2);
    transform: scale(1.02);
}
</style>
