<template>
    <Head title="Debug: Mission Impact Board" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Mission Impact Board (Konva.js)
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Mission Impact Board with Impact Tokens</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                Mission 1 board with impact tokens positioned at specific coordinates. Impact tokens use a 3-layer stacked system with enhanced shadows and gradual opacity.
                            </p>
                        </div>

                        <!-- Konva.js Canvas Container -->
                        <div class="flex justify-center items-center">
                            <div
                                ref="canvasContainer"
                                class="w-full h-[800px] bg-gradient-to-b from-green-50 to-green-100 dark:from-green-900 dark:to-green-800 rounded-lg shadow-inner border-2 border-green-200 dark:border-green-700"
                            ></div>
                        </div>

                        <div class="mt-4 flex justify-center gap-4">
                            <button
                                @click="resetBoard"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-200"
                                :disabled="isAnimating"
                            >
                                Reset Board
                            </button>

                            <button
                                @click="toggleHexVisualization"
                                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors duration-200"
                            >
                                {{ showHexes ? 'Hide' : 'Show' }} Hexes
                            </button>

                            <button
                                @click="toggleDebugInfo"
                                class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors duration-200"
                            >
                                {{ showDebugInfo ? 'Hide' : 'Show' }} Debug Info
                            </button>
                            
                            <div class="flex gap-2">
                                <button
                                    @click="() => handleZoom(true)"
                                    :disabled="zoomLevel >= maxZoom"
                                    class="px-3 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed text-white rounded-lg transition-colors duration-200"
                                    title="Zoom In"
                                >
                                    +
                                </button>
                                <button
                                    @click="() => handleZoom(false)"
                                    :disabled="zoomLevel <= minZoom"
                                    class="px-3 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed text-white rounded-lg transition-colors duration-200"
                                    title="Zoom Out"
                                >
                                    −
                                </button>
                                <button
                                    @click="resetZoom"
                                    class="px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors duration-200"
                                    title="Reset Zoom"
                                >
                                    1:1
                                </button>
                            </div>
                        </div>

                        <!-- Debug Information -->
                        <div v-if="showDebugInfo" class="mt-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">
                            <h4 class="font-medium mb-2">Debug Information</h4>
                            <div class="text-sm space-y-1">
                                <p>Mission board loaded: {{ boardLoaded ? 'Yes' : 'No' }}</p>
                                <p>Impact tokens placed: {{ impactTokensPlaced }}</p>
                                <p>Total hexes available: {{ Object.keys(IMPACT_BOARD_HEXES).length }}</p>
                                <p>Hexes with tokens: {{ Object.keys(placedTokensByHex).length }}</p>
                                <p>Infinite hex (2,3) clicks: {{ infiniteHexClickCount['2,3'] || 0 }}</p>
                                <p>Zoom level: {{ Math.round(zoomLevel * 100) }}% ({{ minZoom }}x - {{ maxZoom }}x)</p>
                                <p>Infinite area: {{ INFINITE_HEX_AREA.width }}x{{ INFINITE_HEX_AREA.height }} at ({{ INFINITE_HEX_AREA.x }}, {{ INFINITE_HEX_AREA.y }})</p>
                                <p>Hex visualization: {{ showHexes ? 'Visible' : 'Hidden' }}</p>
                                <p>Currently animating: {{ isAnimating ? 'Yes' : 'No' }}</p>
                                <p>Mouse position: {{ mousePos.x }}, {{ mousePos.y }}</p>
                            </div>
                        </div>

                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Mission Impact Board Features:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Mission 1 board centered on canvas</li>
                                <li>Complete hex map from Mission1.php ({{ Object.keys(IMPACT_BOARD_HEXES).length }} hexes)</li>
                                <li>Pathfinding: Only starting hexes (isStarter=true) clickable initially</li>
                                <li>Starting hex override: All starting hexes remain clickable at any time</li>
                                <li>After placement, adjacent hexes to ANY placed token become available</li>
                                <li>Infinite hex (2,3): Allows multiple placements in random positions</li>
                                <li>Infinite area: 674,1100 to 1042,1554 for unlimited token placement</li>
                                <li>Impact tokens (150px at full resolution) with proper scaling</li>
                                <li>3-layer stacked impact tokens with tighter 2.5px spacing</li>
                                <li>Top layer: Full opacity with prominent shadow (blur: 4px, opacity: 0.6)</li>
                                <li>Middle layer: 90% opacity with medium shadow (blur: 2px, opacity: 0.4)</li>
                                <li>Bottom layer: 85% opacity with minimal shadow (blur: 1px, opacity: 0.3)</li>
                                <li>No skewing - only rotation like 2D pieces component</li>
                                <li>Hex visualization: Red=available, Purple=infinite, Green=occupied, Gray=unavailable</li>
                                <li>Toggle hex visualization to see clickable areas and states</li>
                                <li>Zoom controls: Mouse wheel, pinch gestures, +/- buttons, and drag to pan (1x - 2x)</li>
                                <li>Console logging for hex placement debugging</li>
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
import { ref, onMounted, onUnmounted } from 'vue';
import Konva from 'konva';

// Component state
const canvasContainer = ref(null);
const showDebugInfo = ref(false);
const isAnimating = ref(false);
const boardLoaded = ref(false);
const impactTokensPlaced = ref(0);
const mousePos = ref({ x: 0, y: 0 });
const showHexes = ref(false);
const infiniteHexClickCount = ref({});
const zoomLevel = ref(1);
const maxZoom = ref(2);
const minZoom = ref(1);

// Konva objects
let stage, layer, hexLayer;
let missionBoardImage = null;
let impactTokens = [];
let hexClickAreas = [];
let placedTokensByHex = {};
let gameImages = {};

// Canvas dimensions
const CANVAS_WIDTH = 1200;
const CANVAS_HEIGHT = 800;

// Impact token constants
const IMPACT_TOKEN_SIZE = 150; // Full resolution size
const STACK_LAYERS = 3;
const LAYER_OFFSET = 2.5; // Reduced by 50% for tighter stacking

// Impact board hexes from Mission1.php - complete hex map
const IMPACT_BOARD_HEXES = {
    '0,0': { type: 'entry', points: 0, color: 'blue', rewards: ['reputation'], coordinates: { x: 293, y: 781 }, qr: { q: 0, r: 0 }, isStarter: true },
    '0,1': { type: 'standard', points: 0, color: 'blue', rewards: ['reputation'], coordinates: { x: 395, y: 962 }, qr: { q: 0, r: 1 } },
    '1,0': { type: 'standard', points: 0, color: 'blue', rewards: ['reputation'], coordinates: { x: 500, y: 781 }, qr: { q: 1, r: 0 } },
    '-1,2': { type: 'entry', points: 0, color: 'blue', rewards: ['reputation'], coordinates: { x: 293, y: 1146 }, qr: { q: -1, r: 2 }, isStarter: true },
    '0,2': { type: 'standard', points: 0, color: 'blue', rewards: ['inspiration'], coordinates: { x: 500, y: 1143 }, qr: { q: 0, r: 2 } },
    '1,1': { type: 'standard', points: 0, color: 'blue', rewards: ['inspiration'], coordinates: { x: 605, y: 962 }, qr: { q: 1, r: 1 } },
    '2,0': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 713, y: 778 }, qr: { q: 2, r: 0 } },
    '3,0': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 923, y: 778 }, qr: { q: 3, r: 0 } },
    '-2,4': { type: 'entry', points: 0, color: 'blue', rewards: ['coordination'], coordinates: { x: 290, y: 1507 }, qr: { q: -2, r: 4 }, isStarter: true },
    '-1,4': { type: 'standard', points: 0, color: 'blue', rewards: ['coordination'], coordinates: { x: 500, y: 1510 }, qr: { q: -1, r: 4 } },
    '1,3': { type: 'special', points: 2, color: 'blue', rewards: [], coordinates: { x: 847, y: 1329 }, qr: { q: 1, r: 3 }, isStarter: false },
    '4,0': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 1135, y: 778 }, qr: { q: 4, r: 0 } },
    '-2,5': { type: 'standard', points: 0, color: 'blue', rewards: ['ingenuity'], coordinates: { x: 395, y: 1691 }, qr: { q: -2, r: 5 } },
    '-1,5': { type: 'standard', points: 0, color: 'blue', rewards: ['coordination'], coordinates: { x: 608, y: 1691 }, qr: { q: -1, r: 5 } },
    '2,3': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1025, y: 1329 }, qr: { q: 2, r: 3 }, isInfinite: true },
    '5,0': { type: 'standard', points: 1, color: 'blue', rewards: ['disc'], coordinates: { x: 1342, y: 781 }, qr: { q: 5, r: 0 } },
    '-3,6': { type: 'entry', points: 0, color: 'blue', rewards: ['ingenuity'], coordinates: { x: 290, y: 1871 }, qr: { q: -3, r: 6 }, isStarter: true },
    '-2,6': { type: 'standard', points: 0, color: 'blue', rewards: ['ingenuity'], coordinates: { x: 500, y: 1874 }, qr: { q: -2, r: 6 } },
    '-1,6': { type: 'standard', points: 1, color: 'blue', rewards: ['disc'], coordinates: { x: 710, y: 1874 }, qr: { q: -1, r: 6 } },
    '0,6': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 920, y: 1874 }, qr: { q: 0, r: 6 } },
    '3,3': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 1237, y: 1326 }, qr: { q: 3, r: 3 } },
    '6,0': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1552, y: 778 }, qr: { q: 6, r: 0 } },
    '1,6': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 1130, y: 1874 }, qr: { q: 1, r: 6 } },
    '4,3': { type: 'standard', points: 1, color: 'blue', rewards: ['disc'], coordinates: { x: 1447, y: 1332 }, qr: { q: 4, r: 3 } },
    '5,2': { type: 'standard', points: 1, color: 'blue', rewards: ['reputation'], coordinates: { x: 1555, y: 1146 }, qr: { q: 5, r: 2 } },
    '6,1': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1657, y: 962 }, qr: { q: 6, r: 1 } },
    '2,6': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 1342, y: 1874 }, qr: { q: 2, r: 6 } },
    '4,4': { type: 'standard', points: 1, color: 'blue', rewards: ['research'], coordinates: { x: 1558, y: 1507 }, qr: { q: 4, r: 4 } },
    '5,3': { type: 'standard', points: 1, color: 'blue', rewards: ['disc'], coordinates: { x: 1657, y: 1329 }, qr: { q: 5, r: 3 } },
    '6,2': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1765, y: 1143 }, qr: { q: 6, r: 2 } },
    '3,6': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1552, y: 1874 }, qr: { q: 3, r: 6 } },
    '4,5': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1660, y: 1688 }, qr: { q: 4, r: 5 } },
    '5,4': { type: 'standard', points: 2, color: 'blue', rewards: [], coordinates: { x: 1765, y: 1510 }, qr: { q: 5, r: 4 } }
};

// Initial impact token positions for demonstration (subset of hexes)
const INITIAL_IMPACT_TOKEN_POSITIONS = [
    { x: 293, y: 781 },
    { x: 395, y: 962 },
    { x: 500, y: 781 }
];

// Player colors for testing different impact tokens
const PLAYER_COLORS = ['purple', 'red', 'white', 'yellow'];

// Infinite placement area (from Mission1.php)
const INFINITE_HEX_AREA = {
    x: 674,
    y: 1100,
    width: 368,
    height: 454
};

// Hex adjacency directions for hex grid navigation (q,r coordinate system)
const HEX_DIRECTIONS = [
    { q: 1, r: 0 }, { q: 1, r: -1 }, { q: 0, r: -1 },
    { q: -1, r: 0 }, { q: -1, r: 1 }, { q: 0, r: 1 }
];

const initKonva = async () => {
    if (!canvasContainer.value) return;

    // Create stage
    stage = new Konva.Stage({
        container: canvasContainer.value,
        width: CANVAS_WIDTH,
        height: CANVAS_HEIGHT,
    });

    // Create layers
    layer = new Konva.Layer(); // Main layer for board and tokens
    hexLayer = new Konva.Layer(); // Layer for hex click areas
    stage.add(layer);
    stage.add(hexLayer);

    // Load mission board image
    await loadMissionBoard();

    // Load impact token images
    await loadGameImages();

    // No initial impact tokens - start with empty board

    // Create hex click areas
    createHexClickAreas();
    
    // Update hex availability for initial state
    updateHexAvailability();

    // Setup event listeners
    setupEventListeners();

    // Draw initial state
    layer.draw();
    hexLayer.draw();
};

const loadMissionBoard = async () => {
    try {
        const boardImg = await loadImage('/images/missions/mission-1.jpg');

        // Calculate scale to fit board in canvas with proper aspect ratio
        const boardWidth = boardImg.naturalWidth;
        const boardHeight = boardImg.naturalHeight;

        // Scale to fit within canvas dimensions with padding
        const scaleX = (CANVAS_WIDTH * 0.8) / boardWidth;
        const scaleY = (CANVAS_HEIGHT * 0.8) / boardHeight;
        const scale = Math.min(scaleX, scaleY);

        const scaledWidth = boardWidth * scale;
        const scaledHeight = boardHeight * scale;

        // Create Konva image for mission board
        const boardKonvaImage = new Konva.Image({
            image: boardImg,
            x: 0,
            y: 0,
            width: scaledWidth,
            height: scaledHeight
        });

        // Center the scaled board on canvas
        const centerX = (CANVAS_WIDTH - scaledWidth) / 2;
        const centerY = (CANVAS_HEIGHT - scaledHeight) / 2;

        boardKonvaImage.position({ x: centerX, y: centerY });

        // Store reference and scale for later use
        missionBoardImage = boardKonvaImage;
        missionBoardImage.boardScale = scale;
        layer.add(boardKonvaImage);

        boardLoaded.value = true;
    } catch (error) {
        console.error('Error loading mission board:', error);
    }
};

const loadGameImages = async () => {
    // Load impact token images for each color (for testing variety)
    for (const color of PLAYER_COLORS) {
        gameImages[`impact_${color}`] = await loadImage(`/images/player/${color}/impact-${color}.png`);
    }
};

const loadImage = (src) => {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
};

// Helper functions for hex pathfinding

const getStartingHexes = () => {
    return Object.entries(IMPACT_BOARD_HEXES)
        .filter(([_, hexData]) => hexData.isStarter === true)
        .map(([hexKey, hexData]) => ({ key: hexKey, ...hexData }));
};

const getAdjacentHexKeys = (hexKey) => {
    const hexData = IMPACT_BOARD_HEXES[hexKey];
    if (!hexData) return [];
    
    const { q, r } = hexData.qr;
    const adjacentKeys = [];
    
    HEX_DIRECTIONS.forEach(direction => {
        const adjacentQ = q + direction.q;
        const adjacentR = r + direction.r;
        const adjacentKey = `${adjacentQ},${adjacentR}`;
        
        // Check if adjacent hex exists in our hex map
        if (IMPACT_BOARD_HEXES[adjacentKey]) {
            adjacentKeys.push(adjacentKey);
        }
    });
    
    return adjacentKeys;
};

const isHexPlaceable = (hexKey) => {
    const hexData = IMPACT_BOARD_HEXES[hexKey];
    if (!hexData) return false;
    
    // Starting hexes are ALWAYS clickable (override for multiple independent paths)
    if (hexData.isStarter && !placedTokensByHex[hexKey]) {
        return true;
    }
    
    // Infinite hexes can always be placed on if reachable (don't check for existing tokens)
    if (hexData.isInfinite) {
        // For infinite hex, check if it's initially reachable
        if (Object.keys(placedTokensByHex).length === 0) {
            return hexData.isStarter === true; // Can only start on starting hexes
        }
        // If tokens exist, check if this hex is adjacent to any placed token
        const adjacentKeys = getAdjacentHexKeys(hexKey);
        return adjacentKeys.some(adjacentKey => placedTokensByHex[adjacentKey]);
    }
    
    // Can't place on hex that already has a token (for non-infinite hexes)
    if (placedTokensByHex[hexKey]) return false;
    
    // If no tokens have been placed yet, only starting hexes are allowed
    if (Object.keys(placedTokensByHex).length === 0) {
        return hexData.isStarter === true;
    }
    
    // Check if this hex is adjacent to any placed token
    const adjacentKeys = getAdjacentHexKeys(hexKey);
    return adjacentKeys.some(adjacentKey => placedTokensByHex[adjacentKey]);
};

const getRandomPositionInInfiniteArea = () => {
    // Get board offset and scale for proper positioning
    const boardOffsetX = missionBoardImage ? missionBoardImage.x() : 0;
    const boardOffsetY = missionBoardImage ? missionBoardImage.y() : 0;
    const boardScale = missionBoardImage ? missionBoardImage.boardScale : 1;
    
    // Calculate token size to ensure full containment
    const tokenSize = IMPACT_TOKEN_SIZE * boardScale;
    const tokenRadius = tokenSize / 2;
    
    // Adjust area boundaries to account for token size
    const adjustedArea = {
        x: INFINITE_HEX_AREA.x + tokenRadius,
        y: INFINITE_HEX_AREA.y + tokenRadius,
        width: INFINITE_HEX_AREA.width - tokenSize,
        height: INFINITE_HEX_AREA.height - tokenSize
    };
    
    // Generate random position within the adjusted area (ensures full containment)
    const randomX = adjustedArea.x + Math.random() * adjustedArea.width;
    const randomY = adjustedArea.y + Math.random() * adjustedArea.height;
    
    // Apply board scaling and offset
    return {
        x: boardOffsetX + (randomX * boardScale),
        y: boardOffsetY + (randomY * boardScale)
    };
};

const updateHexAvailability = () => {
    // Update visual state of all hex click areas based on placement rules
    hexClickAreas.forEach(hexArea => {
        const hexKey = hexArea.hexData.key;
        const hexData = hexArea.hexData;
        const isPlaceable = isHexPlaceable(hexKey);
        const hasToken = placedTokensByHex[hexKey];
        
        if (showHexes.value) {
            if (hasToken && !hexData.isInfinite) {
                // Already has token - show as filled (except infinite hexes)
                hexArea.stroke('#00ff00'); // Green for filled
                hexArea.fill('rgba(0, 255, 0, 0.2)');
            } else if (isPlaceable) {
                // Available for placement
                if (hexData.isInfinite) {
                    hexArea.stroke('#9900ff'); // Purple for infinite hex
                    hexArea.fill('rgba(153, 0, 255, 0.2)');
                } else {
                    hexArea.stroke('#ff0000'); // Red for available
                    hexArea.fill('transparent');
                }
            } else {
                // Not available
                hexArea.stroke('#666666'); // Gray for unavailable
                hexArea.fill('transparent');
            }
        }
        
        // Enable/disable click based on placement rules
        hexArea.listening(isPlaceable);
    });
    
    hexLayer.draw();
};

// Helper function to get darker shadow color (from 2D pieces component)
const getDarkerShadowColor = (color) => {
    const shadowColors = {
        purple: '#4c1d95', // Dark purple
        red: '#7f1d1d',    // Dark red
        white: '#6b7280',  // Dark gray for white pieces
        yellow: '#a16207'  // Dark yellow/amber
    };
    return shadowColors[color] || '#000000';
};

// 3D transformation function for impact tokens (from 2D pieces component)
const apply3DTransform = (shape, layerIndex = 0, color = '') => {
    // Use 30 degree rotation for impact tokens
    const rotationDegrees = 30;
    const rotationRadians = (rotationDegrees * Math.PI) / 180;
    
    // Simulate X-axis rotation by scaling Y (height compression)
    const yScale = Math.cos(rotationRadians);
    shape.scaleY(yScale);
    
    // As rotation increases, show more thickness by increasing the visible edge
    const thicknessVisibility = Math.sin(rotationRadians) * 0.8; // How much thickness to show
    
    // Offset the Y position to simulate seeing the thickness/edge
    const thicknessOffset = layerIndex * LAYER_OFFSET * (1 + thicknessVisibility);
    shape.y(shape.y() + thicknessOffset * 0.5);
    
    // Slightly darken non-top layers as rotation increases (simulating edge/side view)
    if (layerIndex > 0) {
        const edgeDarkening = thicknessVisibility * 0.1; // Much less darkening
        if (shape.opacity) {
            shape.opacity(shape.opacity() * (1 - edgeDarkening));
        }
    }
    
    // Add slight shadow offset to simulate the tilted perspective
    if (shape.shadowOffsetY) {
        shape.shadowOffsetY(shape.shadowOffsetY() + layerIndex + rotationDegrees * 0.15);
    }
};

// Create stacked impact token (adapted from 2D pieces component)
const createStackedImpactToken = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: false
    });

    // Get board offset and scale for proper sizing
    const boardScale = missionBoardImage ? missionBoardImage.boardScale : 1;
    const tokenSize = IMPACT_TOKEN_SIZE * boardScale;

    // Create multiple layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        const isMiddleLayer = i === 1;
        const isBottomLayer = i === 2;
        
        const impact = new Konva.Image({
            x: -tokenSize / 2,
            y: -tokenSize / 2 + (i * LAYER_OFFSET),
            width: tokenSize,
            height: tokenSize,
            image: gameImages[`impact_${color}`],
            opacity: isTopLayer ? 1.0 : (isMiddleLayer ? 0.90 : 0.85), // Gradual opacity reduction
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? 4 : (isMiddleLayer ? 2 : 1), // Gradual shadow blur reduction
            shadowOpacity: isTopLayer ? 0.6 : (isMiddleLayer ? 0.4 : 0.3), // Gradual shadow opacity reduction
            shadowOffsetX: isTopLayer ? 2 : 1, // Enhanced shadow offset for top layer
            shadowOffsetY: isTopLayer ? 2 : 1,
        });

        // Apply 3D transformation (no skewing, only rotation)
        apply3DTransform(impact, i, color);

        // Add second shadow for top layer (thinner shadow with smaller blur)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: -tokenSize / 2,
                y: -tokenSize / 2 + (i * LAYER_OFFSET),
                width: tokenSize,
                height: tokenSize,
                image: gameImages[`impact_${color}`],
                opacity: 0, // Invisible image, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: 2, // Slightly thicker shadow for better definition
                shadowOpacity: 0.8, // Higher opacity for more prominent shadow
                shadowOffsetX: 1,
                shadowOffsetY: 1,
            });
            
            apply3DTransform(secondShadow, i, color);
            group.add(secondShadow);
        }

        // Apply color tint to non-top layers for depth effect
        if (!isTopLayer) {
            impact.filters([Konva.Filters.RGBA]);
            impact.red(138);
            impact.green(92);  
            impact.blue(246);
            impact.alpha(isMiddleLayer ? 0.90 : 0.85); // Different alpha for middle vs bottom layer
        }

        group.add(impact);
    }

    // Add hover effect
    group.on('mouseenter', () => {
        stage.container().style.cursor = 'pointer';
    });

    group.on('mouseleave', () => {
        stage.container().style.cursor = 'default';
    });

    return group;
};

const createInitialImpactTokens = async () => {
    impactTokens = [];
    
    // Get board offset and scale for proper positioning
    const boardOffsetX = missionBoardImage ? missionBoardImage.x() : 0;
    const boardOffsetY = missionBoardImage ? missionBoardImage.y() : 0;
    const boardScale = missionBoardImage ? missionBoardImage.boardScale : 1;
    
    // Create initial demo impact tokens at specified positions
    for (let i = 0; i < INITIAL_IMPACT_TOKEN_POSITIONS.length; i++) {
        const position = INITIAL_IMPACT_TOKEN_POSITIONS[i];
        
        // Calculate scaled position relative to board
        const tokenX = boardOffsetX + (position.x * boardScale);
        const tokenY = boardOffsetY + (position.y * boardScale);
        
        // Use different colors for variety (can be changed later)
        const color = PLAYER_COLORS[i % PLAYER_COLORS.length];
        
        // Create stacked impact token
        const impactToken = createStackedImpactToken(tokenX, tokenY, color);
        
        // Add token data
        impactToken.tokenData = {
            color: color,
            position: position,
            index: i,
            hexKey: null // Not placed on hex yet
        };
        
        impactTokens.push(impactToken);
        layer.add(impactToken);
    }
    
    impactTokensPlaced.value = impactTokens.length;
};

const createHexClickAreas = () => {
    hexClickAreas = [];
    
    // Get board offset and scale for proper positioning
    const boardOffsetX = missionBoardImage ? missionBoardImage.x() : 0;
    const boardOffsetY = missionBoardImage ? missionBoardImage.y() : 0;
    const boardScale = missionBoardImage ? missionBoardImage.boardScale : 1;
    
    // Create click areas for each hex
    Object.entries(IMPACT_BOARD_HEXES).forEach(([hexKey, hexData]) => {
        // Calculate scaled position relative to board
        const hexX = boardOffsetX + (hexData.coordinates.x * boardScale);
        const hexY = boardOffsetY + (hexData.coordinates.y * boardScale);
        
        // Create circular click area (roughly 80px radius scaled)
        const clickRadius = 80 * boardScale;
        
        const hexClickArea = new Konva.Circle({
            x: hexX,
            y: hexY,
            radius: clickRadius,
            fill: 'transparent',
            stroke: 'transparent',
            strokeWidth: 2,
            opacity: 0,
        });
        
        // Add hex data
        hexClickArea.hexData = {
            key: hexKey,
            ...hexData
        };
        
        // Add click handler
        hexClickArea.on('click', () => handleHexClick(hexKey, hexData, hexX, hexY));
        
        // Add hover effects
        hexClickArea.on('mouseenter', () => {
            stage.container().style.cursor = 'pointer';
            if (showHexes.value) {
                hexClickArea.opacity(0.5);
                hexLayer.draw();
            }
        });
        
        hexClickArea.on('mouseleave', () => {
            stage.container().style.cursor = 'default';
            if (showHexes.value) {
                hexClickArea.opacity(0.3);
                hexLayer.draw();
            }
        });
        
        hexClickAreas.push(hexClickArea);
        hexLayer.add(hexClickArea);
    });
};

const handleHexClick = async (hexKey, hexData, hexX, hexY) => {
    // Check if placement is allowed based on pathfinding rules
    if (!isHexPlaceable(hexKey)) {
        console.log(`Cannot place token on hex ${hexKey} - not allowed by pathfinding rules`);
        return;
    }
    
    // Choose random color
    const randomColor = PLAYER_COLORS[Math.floor(Math.random() * PLAYER_COLORS.length)];
    
    let tokenX, tokenY;
    
    // Handle infinite hex placement
    if (hexData.isInfinite) {
        // Initialize click count for this hex if not exists
        if (!infiniteHexClickCount.value[hexKey]) {
            infiniteHexClickCount.value[hexKey] = 0;
        }
        
        infiniteHexClickCount.value[hexKey]++;
        
        if (infiniteHexClickCount.value[hexKey] === 1) {
            // First click: place at exact hex coordinates
            tokenX = hexX;
            tokenY = hexY;
            console.log(`First infinite token placed at hex coordinates: (${Math.round(tokenX)}, ${Math.round(tokenY)})`);
        } else {
            // Subsequent clicks: place at random position within the infinite area
            const randomPos = getRandomPositionInInfiniteArea();
            tokenX = randomPos.x;
            tokenY = randomPos.y;
            console.log(`Infinite token #${infiniteHexClickCount.value[hexKey]} placed at random position: (${Math.round(tokenX)}, ${Math.round(tokenY)})`);
        }
    } else {
        // Normal hex placement at exact hex coordinates
        tokenX = hexX;
        tokenY = hexY;
    }
    
    // Create new impact token at calculated position
    const impactToken = createStackedImpactToken(tokenX, tokenY, randomColor);
    
    // Add token data
    impactToken.tokenData = {
        color: randomColor,
        hexKey: hexKey,
        hexData: hexData,
        index: impactTokens.length,
        isInfinite: hexData.isInfinite || false
    };
    
    // Add to tracking
    impactTokens.push(impactToken);
    
    // For infinite hexes, don't overwrite placedTokensByHex - allow multiple placements
    if (!hexData.isInfinite) {
        placedTokensByHex[hexKey] = impactToken;
    } else {
        // For infinite hexes, ensure it's marked as reachable but allow multiple tokens
        if (!placedTokensByHex[hexKey]) {
            placedTokensByHex[hexKey] = true; // Mark as reachable
        }
    }
    
    layer.add(impactToken);
    
    // Update counter
    impactTokensPlaced.value = impactTokens.length;
    
    // Update hex availability after placement
    updateHexAvailability();
    
    // Draw layers
    layer.draw();
    
    const placementType = hexData.isInfinite ? 'infinite' : 'normal';
    console.log(`Placed ${randomColor} ${placementType} impact token on hex ${hexKey} (${hexData.type}, ${hexData.points} points)`);
};

const handleZoom = (zoomIn, pointer = null) => {
    const scaleBy = 1.1;
    const oldScale = stage.scaleX();
    
    // Calculate new zoom level
    const newScale = zoomIn ? oldScale * scaleBy : oldScale / scaleBy;
    
    // Clamp zoom level
    const clampedScale = Math.max(minZoom.value, Math.min(maxZoom.value, newScale));
    
    if (clampedScale === oldScale) return; // No change needed
    
    // Update zoom level state
    zoomLevel.value = clampedScale;
    
    // Get stage center if no pointer provided
    const center = pointer || {
        x: stage.width() / 2,
        y: stage.height() / 2
    };
    
    // Calculate new position to keep zoom centered on pointer/center
    const mousePointTo = {
        x: (center.x - stage.x()) / oldScale,
        y: (center.y - stage.y()) / oldScale
    };
    
    const newPos = {
        x: center.x - mousePointTo.x * clampedScale,
        y: center.y - mousePointTo.y * clampedScale
    };
    
    // Apply zoom and position
    stage.scale({ x: clampedScale, y: clampedScale });
    stage.position(newPos);
    
    // Redraw
    stage.batchDraw();
};

const resetZoom = () => {
    zoomLevel.value = 1;
    stage.scale({ x: 1, y: 1 });
    stage.position({ x: 0, y: 0 });
    stage.batchDraw();
};

const setupEventListeners = () => {
    // Drag functionality
    let isDragging = false;
    let lastPointerPos = null;
    
    stage.on('mousedown', (e) => {
        // Only start dragging if we're not clicking on a hex (which has listening enabled)
        const clickedOnHex = e.target !== stage && e.target.listening();
        if (!clickedOnHex) {
            isDragging = true;
            lastPointerPos = stage.getPointerPosition();
            stage.container().style.cursor = 'grabbing';
        }
    });
    
    stage.on('mousemove', (e) => {
        const pos = stage.getPointerPosition();
        mousePos.value = { x: Math.round(pos.x), y: Math.round(pos.y) };
        
        if (isDragging && lastPointerPos) {
            const dx = pos.x - lastPointerPos.x;
            const dy = pos.y - lastPointerPos.y;
            
            const newPos = {
                x: stage.x() + dx,
                y: stage.y() + dy
            };
            
            stage.position(newPos);
            stage.batchDraw();
            
            lastPointerPos = pos;
        }
    });
    
    stage.on('mouseup', () => {
        isDragging = false;
        lastPointerPos = null;
        stage.container().style.cursor = 'default';
    });
    
    stage.on('mouseleave', () => {
        isDragging = false;
        lastPointerPos = null;
        stage.container().style.cursor = 'default';
    });
    
    // Touch drag support
    let isDraggingTouch = false;
    let lastTouchPos = null;
    
    stage.on('touchstart', (e) => {
        if (e.evt.touches.length === 1) {
            const touch = e.evt.touches[0];
            const rect = stage.container().getBoundingClientRect();
            lastTouchPos = {
                x: touch.clientX - rect.left,
                y: touch.clientY - rect.top
            };
            isDraggingTouch = true;
        }
    });
    
    // Mouse wheel zoom
    stage.on('wheel', (e) => {
        e.evt.preventDefault();
        
        const pointer = stage.getPointerPosition();
        const zoomIn = e.evt.deltaY < 0;
        
        handleZoom(zoomIn, pointer);
    });
    
    // Touch/pinch zoom support
    let lastScale = 1;
    let lastCenter = null;
    
    stage.on('touchmove', (e) => {
        e.evt.preventDefault();
        
        const touch1 = e.evt.touches[0];
        const touch2 = e.evt.touches[1];
        
        if (touch1 && touch2) {
            // Reset single touch drag when pinching
            isDraggingTouch = false;
            lastTouchPos = null;
            // Pinch zoom
            const dist = Math.sqrt(
                Math.pow(touch2.clientX - touch1.clientX, 2) +
                Math.pow(touch2.clientY - touch1.clientY, 2)
            );
            
            if (lastScale) {
                const scale = dist / lastScale;
                const center = {
                    x: (touch1.clientX + touch2.clientX) / 2,
                    y: (touch1.clientY + touch2.clientY) / 2
                };
                
                // Convert to stage coordinates
                const rect = stage.container().getBoundingClientRect();
                const stageCenter = {
                    x: center.x - rect.left,
                    y: center.y - rect.top
                };
                
                const zoomIn = scale > 1;
                handleZoom(zoomIn, stageCenter);
            }
            
            lastScale = dist;
        } else if (touch1 && isDraggingTouch && lastTouchPos) {
            // Single touch drag
            const rect = stage.container().getBoundingClientRect();
            const currentTouchPos = {
                x: touch1.clientX - rect.left,
                y: touch1.clientY - rect.top
            };
            
            const dx = currentTouchPos.x - lastTouchPos.x;
            const dy = currentTouchPos.y - lastTouchPos.y;
            
            const newPos = {
                x: stage.x() + dx,
                y: stage.y() + dy
            };
            
            stage.position(newPos);
            stage.batchDraw();
            
            lastTouchPos = currentTouchPos;
        }
    });
    
    stage.on('touchend', () => {
        lastScale = null;
        lastCenter = null;
        isDraggingTouch = false;
        lastTouchPos = null;
    });

    // Handle window resize
    window.addEventListener('resize', () => {
        resizeCanvas();
    });
};

const resetBoard = () => {
    if (isAnimating.value) return;

    // Clear layers
    layer.removeChildren();
    hexLayer.removeChildren();

    // Reset state
    impactTokens = [];
    hexClickAreas = [];
    placedTokensByHex = {};
    infiniteHexClickCount.value = {};
    missionBoardImage = null;
    boardLoaded.value = false;
    impactTokensPlaced.value = 0;
    zoomLevel.value = 1;
    
    // Reset stage zoom and position
    if (stage) {
        stage.scale({ x: 1, y: 1 });
        stage.position({ x: 0, y: 0 });
    }

    // Reload everything
    loadMissionBoard().then(async () => {
        await loadGameImages();
        createHexClickAreas();
        updateHexAvailability();
        layer.draw();
        hexLayer.draw();
    });
};

const toggleHexVisualization = () => {
    showHexes.value = !showHexes.value;
    
    // Update hex availability to refresh colors
    updateHexAvailability();
};

const toggleDebugInfo = () => {
    showDebugInfo.value = !showDebugInfo.value;
};

onMounted(() => {
    initKonva();
});

onUnmounted(() => {
    if (stage) {
        stage.destroy();
    }
});
</script>

<style scoped>
/* Minimal styles - Konva handles all the visuals */
.konva-container {
    border-radius: 0.5rem;
}
</style>