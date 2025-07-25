<script setup lang="ts">
import { computed, ref } from 'vue';

// Props
interface Props {
    hexes: Record<string, any>;
    playerMarkers: Record<string, any[]>;
    reachableHexes: Array<{ q: number; r: number }>;
    hexSize: number;
    centerX: number;
    centerY: number;
}

const props = withDefaults(defineProps<Props>(), {
    hexSize: 30,
    centerX: 400,
    centerY: 300,
});

// Emits
const emit = defineEmits<{
    hexClick: [hex: { q: number; r: number }];
    hexHover: [hex: { q: number; r: number } | null];
}>();

// State
const hoveredHex = ref<string | null>(null);

// Computed
const viewBox = computed(() => {
    const margin = props.hexSize * 4;
    const width = props.centerX * 2 + margin;
    const height = props.centerY * 2 + margin;
    return `0 0 ${width} ${height}`;
});

// Hex coordinate conversion utilities - using pointy-topped hexagons
const hexToPixel = (hex: { q: number; r: number }) => {
    // Pointy-topped hexagons (rotated 30 degrees from flat-topped)
    const x = props.hexSize * (Math.sqrt(3) * hex.q + (Math.sqrt(3) / 2) * hex.r);
    const y = props.hexSize * ((3 / 2) * hex.r);

    return {
        x: x + props.centerX,
        y: y + props.centerY,
    };
};

const generateHexPath = (center: { x: number; y: number }) => {
    const points = [];

    // Generate pointy-topped hexagon (start from top point)
    for (let i = 0; i < 6; i++) {
        const angle = (Math.PI / 3) * i - Math.PI / 2; // Start from top (-90 degrees)
        const x = center.x + props.hexSize * Math.cos(angle);
        const y = center.y + props.hexSize * Math.sin(angle);
        points.push(`${x},${y}`);
    }

    return `M ${points.join(' L ')} Z`;
};

// Hex styling
const getHexColor = (hexData: any) => {
    const colorMap = {
        blue: '#3b82f6',
        green: '#10b981',
        gold: '#f59e0b',
        red: '#ef4444',
    };

    return colorMap[hexData.color as keyof typeof colorMap] || '#6b7280';
};

const getHexStroke = (hexKey: string, hexData: any) => {
    if (hoveredHex.value === hexKey) {
        return '#fbbf24';
    }

    if (isHexReachable(hexKey)) {
        return '#10b981';
    }

    return '#374151';
};

const getHexStrokeWidth = (hexKey: string) => {
    if (hoveredHex.value === hexKey) {
        return 3;
    }

    if (isHexReachable(hexKey)) {
        return 2;
    }

    return 1;
};

const isHexReachable = (hexKey: string) => {
    const [q, r] = hexKey.split(',').map(Number);
    return props.reachableHexes.some((hex) => hex.q === q && hex.r === r);
};

// Event handlers
const handleHexClick = (hexKey: string) => {
    const [q, r] = hexKey.split(',').map(Number);
    emit('hexClick', { q, r });
};

const handleHexMouseEnter = (hexKey: string) => {
    hoveredHex.value = hexKey;
    const [q, r] = hexKey.split(',').map(Number);
    emit('hexHover', { q, r });
};

const handleHexMouseLeave = () => {
    hoveredHex.value = null;
    emit('hexHover', null);
};

// Marker positioning
const getMarkerPosition = (hexKey: string, markerIndex: number, totalMarkers: number) => {
    const [q, r] = hexKey.split(',').map(Number);
    const center = hexToPixel({ q, r });

    if (totalMarkers === 1) {
        return center;
    }

    // Distribute markers around the hex center
    const angle = (2 * Math.PI * markerIndex) / totalMarkers;
    const radius = props.hexSize * 0.4;

    return {
        x: center.x + radius * Math.cos(angle),
        y: center.y + radius * Math.sin(angle),
    };
};

const getPlayerColor = (playerColor: string) => {
    const colorMap = {
        red: '#ef4444',
        blue: '#3b82f6',
        yellow: '#eab308',
        purple: '#a855f7',
    };

    return colorMap[playerColor as keyof typeof colorMap] || '#6b7280';
};
</script>

<template>
    <div class="hex-grid-container">
        <svg :viewBox="viewBox" class="hex-grid">
            <!-- Hex tiles -->
            <g v-for="(hexData, hexKey) in hexes" :key="hexKey" class="hex-tile">
                <path
                    :d="generateHexPath(hexToPixel({ q: parseInt(hexKey.split(',')[0]), r: parseInt(hexKey.split(',')[1]) }))"
                    :fill="getHexColor(hexData)"
                    :stroke="getHexStroke(hexKey, hexData)"
                    :stroke-width="getHexStrokeWidth(hexKey)"
                    class="hex-shape"
                    @click="handleHexClick(hexKey)"
                    @mouseenter="handleHexMouseEnter(hexKey)"
                    @mouseleave="handleHexMouseLeave"
                />

                <!-- Hex labels (points) -->
                <text
                    :x="hexToPixel({ q: parseInt(hexKey.split(',')[0]), r: parseInt(hexKey.split(',')[1]) }).x"
                    :y="hexToPixel({ q: parseInt(hexKey.split(',')[0]), r: parseInt(hexKey.split(',')[1]) }).y"
                    class="hex-label"
                    text-anchor="middle"
                    dominant-baseline="middle"
                >
                    {{ hexData.points }}
                </text>

                <!-- Entry point indicators -->
                <circle
                    v-if="hexData.is_entry_point"
                    :cx="hexToPixel({ q: parseInt(hexKey.split(',')[0]), r: parseInt(hexKey.split(',')[1]) }).x"
                    :cy="hexToPixel({ q: parseInt(hexKey.split(',')[0]), r: parseInt(hexKey.split(',')[1]) }).y - hexSize * 0.6"
                    :r="4"
                    fill="#fbbf24"
                    stroke="#f59e0b"
                    stroke-width="1"
                />
            </g>

            <!-- Player markers -->
            <g v-for="(markers, hexKey) in playerMarkers" :key="`markers-${hexKey}`" class="hex-markers">
                <circle
                    v-for="(marker, markerIndex) in markers"
                    :key="`marker-${hexKey}-${markerIndex}`"
                    :cx="getMarkerPosition(hexKey, markerIndex, markers.length).x"
                    :cy="getMarkerPosition(hexKey, markerIndex, markers.length).y"
                    :r="6"
                    :fill="getPlayerColor(marker.player_color)"
                    :stroke="getPlayerColor(marker.player_color)"
                    stroke-width="2"
                    class="impact-marker"
                />
            </g>

            <!-- Reachable hex highlights -->
            <g v-for="hex in reachableHexes" :key="`reachable-${hex.q}-${hex.r}`" class="reachable-highlight">
                <path
                    :d="generateHexPath(hexToPixel(hex))"
                    fill="none"
                    stroke="#10b981"
                    stroke-width="2"
                    stroke-dasharray="4,4"
                    class="reachable-indicator"
                />
            </g>
        </svg>

        <!-- Legend -->
        <div class="hex-legend">
            <div class="legend-item">
                <div class="legend-color" style="background-color: #3b82f6"></div>
                <span>Basic (1 pt)</span>
            </div>
            <div class="legend-item">
                <div class="legend-color" style="background-color: #10b981"></div>
                <span>Reward (2 pts)</span>
            </div>
            <div class="legend-item">
                <div class="legend-color" style="background-color: #f59e0b"></div>
                <span>Special (4 pts)</span>
            </div>
            <div class="legend-item">
                <div class="legend-symbol">⭐</div>
                <span>Entry Point</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.hex-grid-container {
    position: relative;
    width: 100%;
    height: 100%;
}

.hex-grid {
    width: 100%;
    height: 100%;
    max-width: 800px;
    max-height: 600px;
}

.hex-shape {
    cursor: pointer;
    transition: all 0.2s ease;
}

.hex-shape:hover {
    filter: brightness(1.1);
}

.hex-label {
    font-size: 12px;
    font-weight: bold;
    fill: white;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
    pointer-events: none;
}

.impact-marker {
    cursor: default;
    filter: drop-shadow(1px 1px 2px rgba(0, 0, 0, 0.3));
}

.reachable-indicator {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.6;
    }
}

.hex-legend {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0, 0, 0, 0.8);
    padding: 10px;
    border-radius: 8px;
    color: white;
    font-size: 12px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.legend-color {
    width: 16px;
    height: 16px;
    border-radius: 3px;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.legend-symbol {
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
}
</style>
