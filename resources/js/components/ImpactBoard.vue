<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import HexGrid from './HexGrid.vue';

// Props
interface Props {
    gameId: number;
    playerId: number;
    scenario: number;
}

const props = defineProps<Props>();

// State
const boardState = ref<any>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const selectedHex = ref<{ q: number; r: number } | null>(null);

// Computed
const hexes = computed(() => {
    return boardState.value?.board_data || {};
});

const playerMarkers = computed(() => {
    return boardState.value?.player_markers || {};
});

const reachableHexes = computed(() => {
    return boardState.value?.reachable_hexes || [];
});

const currentPlayer = computed(() => {
    return boardState.value?.current_player || null;
});

const canPlaceMarker = computed(() => {
    return selectedHex.value && reachableHexes.value.some((hex) => hex.q === selectedHex.value!.q && hex.r === selectedHex.value!.r);
});

// Methods
const loadBoardState = async () => {
    loading.value = true;
    error.value = null;

    try {
        const response = await fetch(`/api/games/${props.gameId}/impact-board`);

        if (!response.ok) {
            throw new Error('Failed to load impact board');
        }

        boardState.value = await response.json();
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'Unknown error';
        console.error('Error loading impact board:', err);
    } finally {
        loading.value = false;
    }
};

const handleHexClick = (hex: { q: number; r: number }) => {
    selectedHex.value = hex;

    if (canPlaceMarker.value) {
        placeImpactMarker(hex);
    }
};

const handleHexHover = (hex: { q: number; r: number } | null) => {
    // Could add hover effects here
};

const placeImpactMarker = async (hex: { q: number; r: number }) => {
    if (!canPlaceMarker.value) return;

    loading.value = true;
    error.value = null;

    try {
        const response = await fetch(`/api/games/${props.gameId}/impact-board/place-marker`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: JSON.stringify({
                player_id: props.playerId,
                hex: hex,
            }),
        });

        if (!response.ok) {
            const errorData = await response.json();
            throw new Error(errorData.error || 'Failed to place marker');
        }

        // Reload board state to show the new marker
        await loadBoardState();
        selectedHex.value = null;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'Unknown error';
        console.error('Error placing marker:', err);
    } finally {
        loading.value = false;
    }
};

const getHexInfo = (hexKey: string) => {
    const hexData = hexes.value[hexKey];
    if (!hexData) return null;

    return {
        coordinates: hexKey,
        type: hexData.type,
        points: hexData.points,
        rewards: hexData.rewards || [],
        isEntryPoint: hexData.is_entry_point,
        markers: playerMarkers.value[hexKey] || [],
    };
};

// Lifecycle
onMounted(() => {
    loadBoardState();
});
</script>

<template>
    <div class="impact-board-container">
        <div class="board-header">
            <h3 class="board-title">Impact Board</h3>
            <button @click="loadBoardState" :disabled="loading" class="refresh-btn">
                {{ loading ? 'Loading...' : 'Refresh' }}
            </button>
        </div>

        <div v-if="error" class="error-message">
            {{ error }}
        </div>

        <div v-if="loading && !boardState" class="loading-message">Loading impact board...</div>

        <div v-if="boardState" class="board-content">
            <div class="board-grid">
                <HexGrid
                    :hexes="hexes"
                    :player-markers="playerMarkers"
                    :reachable-hexes="reachableHexes"
                    :hex-size="30"
                    :center-x="400"
                    :center-y="300"
                    @hex-click="handleHexClick"
                    @hex-hover="handleHexHover"
                />
            </div>

            <div class="board-sidebar">
                <div class="hex-info">
                    <h4>Hex Information</h4>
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
                                <strong>Entry Point</strong>
                            </p>
                        </div>

                        <button v-if="canPlaceMarker" @click="placeImpactMarker(selectedHex)" :disabled="loading" class="place-marker-btn">
                            {{ loading ? 'Placing...' : 'Place Impact Marker' }}
                        </button>

                        <p v-else-if="selectedHex" class="placement-hint">
                            This hex is not reachable. You can only place markers at entry points or adjacent to your existing markers.
                        </p>
                    </div>
                    <p v-else class="no-selection">Click on a hex to view its information.</p>
                </div>

                <div class="game-info">
                    <h4>Game Information</h4>
                    <p><strong>Mission:</strong> {{ scenario }}</p>
                    <div v-if="currentPlayer">
                        <p><strong>Current Player:</strong> {{ currentPlayer.name }}</p>
                        <p><strong>Player Color:</strong> {{ currentPlayer.color }}</p>
                    </div>
                </div>

                <div class="instructions">
                    <h4>How to Play</h4>
                    <ul>
                        <li>Click on a highlighted hex to place an impact marker</li>
                        <li>First marker must be placed at an entry point (⭐)</li>
                        <li>Subsequent markers must be adjacent to your existing markers</li>
                        <li>Different hex colors provide different point values</li>
                        <li>Some hexes provide immediate rewards when occupied</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.impact-board-container {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #f8fafc;
    border-radius: 8px;
    padding: 16px;
}

.board-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.board-title {
    font-size: 1.5rem;
    font-weight: bold;
    color: #1f2937;
}

.refresh-btn {
    background: #3b82f6;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    transition: background-color 0.2s;
}

.refresh-btn:hover:not(:disabled) {
    background: #2563eb;
}

.refresh-btn:disabled {
    background: #9ca3af;
    cursor: not-allowed;
}

.error-message {
    background: #fee2e2;
    color: #dc2626;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 16px;
}

.loading-message {
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

.board-content {
    display: flex;
    flex: 1;
    gap: 24px;
}

.board-grid {
    flex: 1;
    min-height: 500px;
    background: white;
    border-radius: 8px;
    padding: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.board-sidebar {
    width: 300px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.hex-info,
.game-info,
.instructions {
    background: white;
    padding: 16px;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.hex-info h4,
.game-info h4,
.instructions h4 {
    margin: 0 0 12px 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: #1f2937;
}

.selected-hex-info p {
    margin: 8px 0;
    color: #374151;
}

.selected-hex-info ul {
    margin: 8px 0;
    padding-left: 16px;
}

.place-marker-btn {
    background: #10b981;
    color: white;
    border: none;
    padding: 10px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    width: 100%;
    margin-top: 12px;
    transition: background-color 0.2s;
}

.place-marker-btn:hover:not(:disabled) {
    background: #059669;
}

.place-marker-btn:disabled {
    background: #9ca3af;
    cursor: not-allowed;
}

.placement-hint {
    color: #6b7280;
    font-size: 14px;
    margin-top: 8px;
}

.no-selection {
    color: #6b7280;
    font-style: italic;
}

.instructions ul {
    margin: 8px 0;
    padding-left: 16px;
}

.instructions li {
    margin-bottom: 4px;
    color: #374151;
    font-size: 14px;
}
</style>
