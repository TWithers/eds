<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HexGrid from '../../components/HexGrid.vue';

// Demo data - standalone without API calls
const selectedHex = ref<{ q: number; r: number } | null>(null);
const placedMarkers = ref<Record<string, any[]>>({});
const currentPlayerColor = ref('red');

// Mission 1 layout - 7 rows tall, mirrored horizontally
const hexes = {
    // Row 1: 7 hexes (leftmost hex is entry point)
    '-3,-3': { type: 'entry', is_entry_point: true, points: 1, color: 'blue', rewards: [] },
    '-2,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '-1,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '0,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '1,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '2,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '3,-3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },

    // Row 2: 2 hexes, gap of 4, then 1 hex
    '-3,-2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'reputation', quantity: 1 }] },
    '-2,-2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'inspiration', quantity: 1 }] },
    '3,-2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'coordination', quantity: 1 }] },

    // Row 3: 2 hexes, gap of 5, then 2 hexes - offset by -1 (leftmost hex is entry point)
    '-4,-1': { type: 'entry', is_entry_point: true, points: 1, color: 'blue', rewards: [] },
    '-3,-1': { type: 'standard', is_entry_point: false, points: 3, color: 'gold', rewards: [{ type: 'research', quantity: 2 }] },
    '2,-1': { type: 'standard', is_entry_point: false, points: 3, color: 'gold', rewards: [{ type: 'reputation', quantity: 2 }] },
    '3,-1': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'coordination', quantity: 1 }] },

    // Row 4: gap of 3, then 4 hexes (center row) - offset by -1
    '-1,0': {
        type: 'standard',
        is_entry_point: false,
        points: 4,
        color: 'gold',
        rewards: [
            { type: 'research', quantity: 2 },
            { type: 'reputation', quantity: 1 },
        ],
    },
    '0,0': {
        type: 'standard',
        is_entry_point: false,
        points: 4,
        color: 'gold',
        rewards: [
            { type: 'ingenuity', quantity: 2 },
            { type: 'coordination', quantity: 1 },
        ],
    },
    '1,0': { type: 'standard', is_entry_point: false, points: 3, color: 'gold', rewards: [{ type: 'inspiration', quantity: 2 }] },
    '2,0': {
        type: 'standard',
        is_entry_point: false,
        points: 3,
        color: 'gold',
        rewards: [
            { type: 'coordination', quantity: 1 },
            { type: 'ingenuity', quantity: 1 },
        ],
    },

    // Row 5: 2 hexes, gap of 5, then 2 hexes - offset by -2 (leftmost hex is entry point)
    '-5,1': { type: 'entry', is_entry_point: true, points: 1, color: 'blue', rewards: [] },
    '-4,1': { type: 'standard', is_entry_point: false, points: 3, color: 'gold', rewards: [{ type: 'reputation', quantity: 2 }] },
    '1,1': { type: 'standard', is_entry_point: false, points: 3, color: 'gold', rewards: [{ type: 'research', quantity: 2 }] },
    '2,1': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'ingenuity', quantity: 1 }] },

    // Row 6: 2 hexes, gap of 4, then 1 hex - offset by -2
    '-5,2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'coordination', quantity: 1 }] },
    '-4,2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'inspiration', quantity: 1 }] },
    '1,2': { type: 'standard', is_entry_point: false, points: 2, color: 'green', rewards: [{ type: 'reputation', quantity: 1 }] },

    // Row 7: 7 hexes - offset by -3 (leftmost hex is entry point)
    '-6,3': { type: 'entry', is_entry_point: true, points: 1, color: 'blue', rewards: [] },
    '-5,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '-4,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '-3,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '-2,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '-1,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
    '0,3': { type: 'standard', is_entry_point: false, points: 1, color: 'blue', rewards: [] },
};

// Calculate reachable hexes based on current markers
const reachableHexes = computed(() => {
    const playerMarkers = Object.keys(placedMarkers.value).filter((hexKey) =>
        placedMarkers.value[hexKey].some((marker) => marker.player_color === currentPlayerColor.value),
    );

    const reachable = [];

    // Always include available entry points (can start new paths anytime)
    Object.keys(hexes).forEach((hexKey) => {
        if (hexes[hexKey].is_entry_point && !playerMarkers.includes(hexKey)) {
            const [q, r] = hexKey.split(',').map(Number);
            reachable.push({ q, r });
        }
    });

    // If we have existing markers, also include hexes adjacent to them
    if (playerMarkers.length > 0) {
        const directions = [
            { q: 1, r: 0 },
            { q: 1, r: -1 },
            { q: 0, r: -1 },
            { q: -1, r: 0 },
            { q: -1, r: 1 },
            { q: 0, r: 1 },
        ];

        playerMarkers.forEach((hexKey) => {
            const [q, r] = hexKey.split(',').map(Number);

            directions.forEach((dir) => {
                const neighbor = { q: q + dir.q, r: r + dir.r };
                const neighborKey = `${neighbor.q},${neighbor.r}`;

                // Check if neighbor exists and isn't already occupied by this player
                if (hexes[neighborKey] && !playerMarkers.includes(neighborKey)) {
                    // Avoid duplicates (in case an adjacent hex is also an entry point)
                    const alreadyAdded = reachable.some((hex) => hex.q === neighbor.q && hex.r === neighbor.r);
                    if (!alreadyAdded) {
                        reachable.push(neighbor);
                    }
                }
            });
        });
    }

    return reachable;
});

// Handle hex clicks
const handleHexClick = (hex: { q: number; r: number }) => {
    selectedHex.value = hex;

    // Check if this hex is reachable
    const isReachable = reachableHexes.value.some((reachable) => reachable.q === hex.q && reachable.r === hex.r);

    if (isReachable) {
        placeMarker(hex);
    }
};

const placeMarker = (hex: { q: number; r: number }) => {
    const hexKey = `${hex.q},${hex.r}`;

    if (!placedMarkers.value[hexKey]) {
        placedMarkers.value[hexKey] = [];
    }

    placedMarkers.value[hexKey].push({
        player_color: currentPlayerColor.value,
        placement_round: 1,
    });

    selectedHex.value = null;
};

const getHexInfo = (hexKey: string) => {
    const hexData = hexes[hexKey];
    if (!hexData) return null;

    return {
        coordinates: hexKey,
        type: hexData.type,
        points: hexData.points,
        rewards: hexData.rewards || [],
        isEntryPoint: hexData.is_entry_point,
        markers: placedMarkers.value[hexKey] || [],
    };
};

const canPlaceMarker = computed(() => {
    if (!selectedHex.value) return false;

    return reachableHexes.value.some((hex) => hex.q === selectedHex.value!.q && hex.r === selectedHex.value!.r);
});

const changePlayerColor = () => {
    const colors = ['red', 'blue', 'yellow', 'purple'];
    const currentIndex = colors.indexOf(currentPlayerColor.value);
    currentPlayerColor.value = colors[(currentIndex + 1) % colors.length];
};

const clearBoard = () => {
    placedMarkers.value = {};
    selectedHex.value = null;
};

const totalScore = computed(() => {
    let score = 0;
    Object.keys(placedMarkers.value).forEach((hexKey) => {
        const hasPlayerMarker = placedMarkers.value[hexKey].some((marker) => marker.player_color === currentPlayerColor.value);
        if (hasPlayerMarker) {
            score += hexes[hexKey].points;
        }
    });
    return score;
});
</script>

<template>
    <Head title="Hex Grid Demo" />

    <div class="demo-container">
        <div class="demo-header">
            <h1>Hexagonal Impact Board Demo</h1>
            <p>Interactive demonstration of the hexagonal coordinate system</p>
        </div>

        <div class="demo-content">
            <div class="board-section">
                <div class="board-controls">
                    <button @click="changePlayerColor" class="color-btn" :style="{ backgroundColor: currentPlayerColor }">
                        Current Player: {{ currentPlayerColor }}
                    </button>
                    <button @click="clearBoard" class="clear-btn">Clear Board</button>
                    <div class="score">Score: {{ totalScore }}</div>
                </div>

                <div class="hex-grid-container">
                    <div class="mission-board-overlay">
                        <img
                            src="/images/mission-1.jpg"
                            alt="Mission 1 Board"
                            class="mission-background"
                            @load="console.log('Mission image loaded')"
                            @error="console.error('Mission image failed to load')"
                        />
                        <HexGrid
                            :hexes="hexes"
                            :player-markers="placedMarkers"
                            :reachable-hexes="reachableHexes"
                            :hex-size="50"
                            :center-x="10"
                            :center-y="10"
                            @hex-click="handleHexClick"
                            class="positioned-hex-grid"
                        />
                    </div>
                </div>
            </div>

            <div class="info-panel">
                <div class="hex-info">
                    <h3>Selected Hex</h3>
                    <div v-if="selectedHex" class="selected-hex-info">
                        <p><strong>Coordinates:</strong> ({{ selectedHex.q }}, {{ selectedHex.r }})</p>
                        <div v-if="getHexInfo(`${selectedHex.q},${selectedHex.r}`)">
                            <p><strong>Type:</strong> {{ getHexInfo(`${selectedHex.q},${selectedHex.r}`)?.type }}</p>
                            <p><strong>Points:</strong> {{ getHexInfo(`${selectedHex.q},${selectedHex.r}`)?.points }}</p>
                            <div v-if="getHexInfo(`${selectedHex.q},${selectedHex.r}`)?.rewards.length">
                                <p><strong>Rewards:</strong></p>
                                <ul>
                                    <li v-for="reward in getHexInfo(`${selectedHex.q},${selectedHex.r}`)?.rewards" :key="reward.type">
                                        {{ reward.type }}: {{ reward.quantity }}
                                    </li>
                                </ul>
                            </div>
                            <p v-if="getHexInfo(`${selectedHex.q},${selectedHex.r}`)?.isEntryPoint">
                                <strong>⭐ Entry Point</strong>
                            </p>
                        </div>

                        <div v-if="canPlaceMarker" class="placement-info">
                            <p class="can-place">✅ You can place a marker here!</p>
                        </div>
                        <div v-else class="placement-info">
                            <p class="cannot-place">❌ Cannot place marker here</p>
                            <p class="placement-hint">Place markers at entry points (⭐) first, then adjacent to your existing markers.</p>
                        </div>
                    </div>
                    <p v-else class="no-selection">Click on a hex to see its information.</p>
                </div>

                <div class="game-rules">
                    <h3>How to Play</h3>
                    <ol>
                        <li>Click on a hex with a star (⭐) to place your first marker</li>
                        <li>Subsequent markers must be placed adjacent to your existing markers</li>
                        <li>Different colored hexes give different points:</li>
                        <ul>
                            <li><span style="color: #3b82f6">Blue</span>: 1 point</li>
                            <li><span style="color: #10b981">Green</span>: 2 points + attribute rewards</li>
                            <li><span style="color: #f59e0b">Gold</span>: 4 points + special rewards</li>
                        </ul>
                        <li>Change player color to simulate multiple players</li>
                        <li>Clear the board to start over</li>
                    </ol>
                </div>

                <div class="coordinate-info">
                    <h3>Coordinate System</h3>
                    <p>This demo uses <strong>axial coordinates</strong> (q, r):</p>
                    <ul>
                        <li>Center hex is at (0, 0)</li>
                        <li>q increases going right</li>
                        <li>r increases going down-right</li>
                        <li>Distance between adjacent hexes is always 1</li>
                    </ul>
                    <p>The system automatically calculates adjacency and reachability using hexagonal mathematics.</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.demo-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
}

.demo-header {
    text-align: center;
    color: white;
    margin-bottom: 30px;
}

.demo-header h1 {
    font-size: 2.5rem;
    margin-bottom: 10px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.demo-header p {
    font-size: 1.2rem;
    opacity: 0.9;
}

.demo-content {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    gap: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.board-section {
    flex: 1;
    padding: 20px;
}

.board-controls {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
    padding: 15px;
    background: #f8fafc;
    border-radius: 8px;
}

.color-btn {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    color: white;
    font-weight: bold;
    cursor: pointer;
    transition: opacity 0.2s;
}

.color-btn:hover {
    opacity: 0.8;
}

.clear-btn {
    padding: 10px 20px;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.2s;
}

.clear-btn:hover {
    background: #dc2626;
}

.score {
    font-size: 18px;
    font-weight: bold;
    color: #1f2937;
    margin-left: auto;
}

.hex-grid-container {
    background: #f8fafc;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.mission-board-overlay {
    position: relative;
    width: 100%;
    height: 600px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #f0f0f0;
    border: 2px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
}

.mission-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    z-index: 1;
    opacity: 0.7;
}

.mission-board-overlay .hex-grid {
    position: relative;
    z-index: 2;
    width: 560px;
    height: 440px;
}

.positioned-hex-grid {
    position: absolute;
    top: 0;
    left: 0;
    transform: translate(80px, 200px);
    z-index: 2;
}

.info-panel {
    width: 350px;
    background: #f8fafc;
    padding: 20px;
    overflow-y: auto;
    max-height: 80vh;
}

.hex-info,
.game-rules,
.coordinate-info {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.hex-info h3,
.game-rules h3,
.coordinate-info h3 {
    margin: 0 0 15px 0;
    color: #1f2937;
    font-size: 1.25rem;
}

.selected-hex-info p {
    margin: 8px 0;
    color: #374151;
}

.selected-hex-info ul {
    margin: 8px 0;
    padding-left: 20px;
}

.placement-info {
    margin-top: 15px;
    padding: 10px;
    border-radius: 6px;
}

.can-place {
    color: #059669;
    font-weight: bold;
}

.cannot-place {
    color: #dc2626;
    font-weight: bold;
}

.placement-hint {
    color: #6b7280;
    font-size: 14px;
    margin-top: 5px;
}

.no-selection {
    color: #6b7280;
    font-style: italic;
}

.game-rules ol,
.game-rules ul {
    padding-left: 20px;
}

.game-rules li {
    margin-bottom: 8px;
    color: #374151;
}

.coordinate-info ul {
    padding-left: 20px;
}

.coordinate-info li {
    margin-bottom: 4px;
    color: #374151;
}
</style>
