<template>
    <Head title="Debug: Player Board Test" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Player Board Test (Konva.js)
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Player Board with Track Cubes</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                {{ PLAYER_COLOR.charAt(0).toUpperCase() + PLAYER_COLOR.slice(1) }} player board with 5 clickable {{ PLAYER_COLOR }} cubes on tracks and 6 {{ PLAYER_COLOR }} action discs in the action area.
                            </p>
                        </div>

                        <!-- SVG Filter Definition -->


                        <!-- Konva.js Canvas Container -->
                        <div class="flex justify-center items-center">
                            <div class="grid w-full h-[800px]">
                                <div class="col-start-1 row-start-1"
                                     style="background: radial-gradient(55.8% 55.49% at 50% 55.49%, #264d4c 0%, rgba(25, 48, 47, 0) 100%);"
                                >
                                </div>
                                <svg class="col-start-1 row-start-1 w-full h-full mix-blend-overlay">
                                    <defs>
                                        <filter id="canvasTexture">
                                            <feTurbulence
                                                type="turbulence"
                                                baseFrequency="1"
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
                                    <rect width="100%" height="100%" filter="url(#canvasTexture)"></rect>
                                </svg>
                                <div
                                    ref="canvasContainer"
                                    class="col-start-1 row-start-1 rounded-lg shadow-inner border-2 border-blue-200 dark:border-blue-700"
                                ></div>
                            </div>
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
                                @click="toggleDebugInfo"
                                class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors duration-200"
                            >
                                {{ showDebugInfo ? 'Hide' : 'Show' }} Debug Info
                            </button>
                        </div>

                        <!-- Debug Information -->
                        <div v-if="showDebugInfo" class="mt-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">
                            <h4 class="font-medium mb-2">Debug Information</h4>
                            <div class="text-sm space-y-1">
                                <p>Board loaded: {{ boardLoaded ? 'Yes' : 'No' }}</p>
                                <p>Cubes placed: {{ cubesPlaced }}</p>
                                <p>Action discs placed: {{ discsPlaced }}</p>
                                <p>Currently animating: {{ isAnimating ? 'Yes' : 'No' }}</p>
                                <p>Mouse position: {{ mousePos.x }}, {{ mousePos.y }}</p>
                            </div>
                        </div>

                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Player Board Features:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>{{ PLAYER_COLOR.charAt(0).toUpperCase() + PLAYER_COLOR.slice(1) }} player board centered on canvas</li>
                                <li>5 clickable {{ PLAYER_COLOR }} cubes (120px scaled) with simple 3D depth effect</li>
                                <li>One cube per track: Reputation, Inspiration, Coordination, Ingenuity, Research</li>
                                <li>Click cubes to advance along tracks with smooth animation</li>
                                <li>Standard tracks: 13 positions, jump back to position 11 from end</li>
                                <li>Research track: 13 positions, stops at end (no jump back)</li>
                                <li>6 {{ PLAYER_COLOR }} stacked player discs (261px, 10% reduced) in action area</li>
                                <li>Action area: 1018x348px starting at (40, 1322)</li>
                                <li>Discs randomly positioned within the action area</li>
                                <li>Stacked layered 3D discs with isometric transformation</li>
                                <li>Pointer cursor on hover for cubes and discs (no scaling animation)</li>
                                <li><strong>URL Parameter:</strong> Add /red, /purple, /white, or /yellow to change player color</li>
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
import { ref, onMounted, onUnmounted, computed } from 'vue';
import Konva from 'konva';

// Props
const props = defineProps({
    playerColor: {
        type: String,
        default: null
    }
});

// Component state
const canvasContainer = ref(null);
const showDebugInfo = ref(false);
const isAnimating = ref(false);
const boardLoaded = ref(false);
const cubesPlaced = ref(0);
const discsPlaced = ref(0);
const mousePos = ref({ x: 0, y: 0 });

// Konva objects
let stage, layer;
let playerBoardImage = null;
let cubes = [];
let actionDiscs = [];

// Canvas dimensions
const CANVAS_WIDTH = 1200;
const CANVAS_HEIGHT = 800;

// Track positions and advancement coordinates
const TRACK_X_POSITIONS = [425, 592, 763, 923, 1093, 1251, 1411, 1580, 1740, 1898, 2069, 2227, 2387];

const TRACKS = {
    reputation: { y: 149 },
    inspiration: { y: 439 },
    coordination: { y: 731 },
    ingenuity: { y: 1023 },
    research: {
        positions: [
            { x: 1706, y: 1348 },
            { x: 1860, y: 1348 },
            { x: 2015, y: 1348 },
            { x: 2167, y: 1348 },
            { x: 2320, y: 1348 },
            { x: 2474, y: 1348 },
            { x: 1552, y: 1529 },
            { x: 1706, y: 1529 },
            { x: 1860, y: 1529 },
            { x: 2015, y: 1529 },
            { x: 2167, y: 1529 },
            { x: 2320, y: 1529 },
            { x: 2474, y: 1529 }
        ]
    }
};

// Valid player colors
const VALID_COLORS = ['red', 'purple', 'white', 'yellow'];

// Determine player color based on route parameter
const PLAYER_COLOR = computed(() => {
    const color = props.playerColor?.toLowerCase();
    return VALID_COLORS.includes(color) ? color : 'red';
});

// Action disc area
const ACTION_AREA = {
    x: 40,
    y: 1322,
    width: 1018,
    height: 348
};
// Disc constants for action area
const DISC_SIZE = Math.round(290 * 0.9); // 261px (10% reduction)
const STACK_LAYERS = 2;
const LAYER_OFFSET = 8; // Increased for better visibility of second layer

const initKonva = async () => {
    if (!canvasContainer.value) return;

    // Create stage
    stage = new Konva.Stage({
        container: canvasContainer.value,
        width: CANVAS_WIDTH,
        height: CANVAS_HEIGHT,
    });


    // Create main layer for game elements
    layer = new Konva.Layer();
    stage.add(layer);

    // Load player board image
    await loadPlayerBoard();

    // Create cubes on tracks
    createTrackCubes();

    // Create action discs
    await createActionDiscs();

    // Setup event listeners
    setupEventListeners();

    layer.draw();
};

const loadPlayerBoard = async () => {
    try {
        const color = PLAYER_COLOR.value;
        const boardImg = await loadImage(`/images/player/${color}/player-board-${color}.jpg`);

        // Calculate scale to fit board in canvas with proper aspect ratio
        const boardWidth = boardImg.naturalWidth;
        const boardHeight = boardImg.naturalHeight;

        // Scale to fit within canvas dimensions with more padding (zoom out more)
        const scaleX = (CANVAS_WIDTH * 0.7) / boardWidth;
        const scaleY = (CANVAS_HEIGHT * 0.7) / boardHeight;
        const scale = Math.min(scaleX, scaleY);

        const scaledWidth = boardWidth * scale;
        const scaledHeight = boardHeight * scale;

        // Create Konva image for player board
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
        playerBoardImage = boardKonvaImage;
        playerBoardImage.boardScale = scale;
        layer.add(boardKonvaImage);

        boardLoaded.value = true;
    } catch (error) {
        console.error('Error loading player board:', error);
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

// Simple cube creation optimized for the player board
const createSimpleCube = (x, y) => {
    // Determine appropriate cube size based on board scale
    const boardScale = playerBoardImage ? playerBoardImage.boardScale : 1;
    const cubeSize = 120 * boardScale; // 3x larger base size (40 * 3)

    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: false
    });

    // Color mapping for cubes
    const cubeColors = {
        red: { fill: '#ef4444', stroke: '#dc2626', depth: '#b91c1c' },
        purple: { fill: '#8b5cf6', stroke: '#7c3aed', depth: '#6d28d9' },
        white: { fill: '#f8fafc', stroke: '#e2e8f0', depth: '#cbd5e1' },
        yellow: { fill: '#eab308', stroke: '#ca8a04', depth: '#a16207' }
    };

    const colors = cubeColors[PLAYER_COLOR.value];

    // Create main cube face
    const cubeFace = new Konva.Rect({
        x: 0,
        y: 0,
        width: cubeSize,
        height: cubeSize,
        fill: colors.fill,
        stroke: colors.stroke,
        strokeWidth: 1,
        cornerRadius: 2,
        shadowColor: 'rgba(0, 0, 0, 0.3)',
        shadowBlur: 4,
        shadowOffsetX: 2,
        shadowOffsetY: 2,
        shadowOpacity: 0.6
    });

    // Create simple depth effect with a darker bottom/right edge
    const depthBottom = new Konva.Rect({
        x: 3,
        y: cubeSize,
        width: cubeSize,
        height: 3,
        fill: colors.depth,
        cornerRadius: [0, 0, 2, 0]
    });

    const depthRight = new Konva.Rect({
        x: cubeSize,
        y: 3,
        width: 3,
        height: cubeSize,
        fill: colors.depth,
        cornerRadius: [0, 2, 0, 0]
    });

    // Add hover effect
    group.on('mouseenter', () => {
        stage.container().style.cursor = 'pointer';
    });

    group.on('mouseleave', () => {
        stage.container().style.cursor = 'default';
    });

    group.add(depthBottom);
    group.add(depthRight);
    group.add(cubeFace);

    return group;
};

// 3D transformation function for discs (from 2D pieces component)
const apply3DTransformDisc = (shape, layerIndex = 0, color = '') => {
    // Use 30 degree rotation for discs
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
};

// Helper function to get darker shadow color (from 2D pieces component)
const getDarkerShadowColorDisc = (color) => {
    const shadowColors = {
        purple: '#4c1d95', // Dark purple
        red: '#7f1d1d',    // Dark red
        white: '#6b7280',  // Dark gray for white pieces
        yellow: '#a16207'  // Dark yellow/amber
    };
    return shadowColors[color] || '#000000';
};

// Create stacked player disc (adapted from 2D pieces component)
const createStackedPlayerDisc = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: false
    });

    // Load disc image
    const discImage = new Image();
    discImage.src = `/images/player/${color}/disc-${color}.png`;

    return new Promise((resolve) => {
        discImage.onload = () => {
            // Create multiple layers for 3D effect
            for (let i = STACK_LAYERS - 1; i >= 0; i--) {
                const isTopLayer = i === 0;

                const disc = new Konva.Image({
                    x: -DISC_SIZE / 2,
                    y: -DISC_SIZE / 2 + (i * LAYER_OFFSET),
                    width: DISC_SIZE,
                    height: DISC_SIZE,
                    image: discImage,
                    opacity: isTopLayer ? 1.0 : 0.9 - (i * 0.05), // Much more solid layers
                    shadowColor: isTopLayer ? getDarkerShadowColorDisc(color) : 'black',
                    shadowBlur: isTopLayer ? 2 : 1, // Minimal blur for crisp edges
                    shadowOpacity: isTopLayer ? 0.4 : 0.3, // Stronger shadows
                    shadowOffsetX: isTopLayer ? 1 : 1,
                    shadowOffsetY: isTopLayer ? 1 : 1,
                });

                // Apply 3D transformation
                apply3DTransformDisc(disc, i, color);

                // Add second shadow for top layer (thinner shadow with smaller blur)
                if (isTopLayer) {
                    const secondShadow = new Konva.Image({
                        x: -DISC_SIZE / 2,
                        y: -DISC_SIZE / 2 + (i * LAYER_OFFSET),
                        width: DISC_SIZE,
                        height: DISC_SIZE,
                        image: discImage,
                        opacity: 0, // Invisible image, only shadow visible
                        shadowColor: getDarkerShadowColorDisc(color),
                        shadowBlur: 1, // Thinner shadow
                        shadowOpacity: 0.6, // Stronger opacity for definition
                        shadowOffsetX: 0.5,
                        shadowOffsetY: 0.5,
                    });

                    apply3DTransformDisc(secondShadow, i, color);
                    group.add(secondShadow);
                }

                group.add(disc);
            }

            // Add hover effects
            group.on('mouseenter', () => {
                stage.container().style.cursor = 'pointer';
            });

            group.on('mouseleave', () => {
                stage.container().style.cursor = 'default';
            });

            resolve(group);
        };

        discImage.onerror = () => {
            console.error(`Failed to load disc image for ${color}`);
            resolve(group); // Return empty group if image fails
        };
    });
};

// Create red action discs in the action area
const createActionDiscs = async () => {
    actionDiscs = [];

    // Get board offset and scale for proper positioning
    const boardOffsetX = playerBoardImage ? playerBoardImage.x() : 0;
    const boardOffsetY = playerBoardImage ? playerBoardImage.y() : 0;
    const boardScale = playerBoardImage ? playerBoardImage.boardScale : 1;

    // Calculate scaled dimensions
    const scaledAreaX = boardOffsetX + (ACTION_AREA.x * boardScale);
    const scaledAreaY = boardOffsetY + (ACTION_AREA.y * boardScale);
    const scaledAreaWidth = ACTION_AREA.width * boardScale;
    const scaledAreaHeight = ACTION_AREA.height * boardScale;

    // Create 6 discs randomly positioned within the action area
    const numDiscs = 6;
    // Disc radius after scaling (disc group will be scaled by boardScale)
    const finalDiscRadius = (DISC_SIZE * boardScale) / 2;

    // Create all discs asynchronously
    const discPromises = [];

    for (let i = 0; i < numDiscs; i++) {
        // Calculate random position within the action area, accounting for disc size
        const minX = scaledAreaX + finalDiscRadius;
        const maxX = scaledAreaX + scaledAreaWidth - finalDiscRadius;
        const minY = scaledAreaY + finalDiscRadius;
        const maxY = scaledAreaY + scaledAreaHeight - finalDiscRadius;

        const discX = minX + Math.random() * (maxX - minX);
        const discY = minY + Math.random() * (maxY - minY);

        // Create stacked player disc
        const discPromise = createStackedPlayerDisc(discX, discY, PLAYER_COLOR.value).then(discGroup => {
            // Scale the disc group to match board scaling
            discGroup.scaleX(boardScale);
            discGroup.scaleY(boardScale);

            // Add disc data
            discGroup.discData = {
                color: PLAYER_COLOR.value,
                index: i
            };

            actionDiscs.push(discGroup);
            layer.add(discGroup);
            return discGroup;
        });

        discPromises.push(discPromise);
    }

    // Wait for all discs to be created
    await Promise.all(discPromises);

    discsPlaced.value = actionDiscs.length;
};

const createTrackCubes = () => {
    cubes = [];

    // Get board offset and scale for proper positioning
    const boardOffsetX = playerBoardImage ? playerBoardImage.x() : 0;
    const boardOffsetY = playerBoardImage ? playerBoardImage.y() : 0;
    const boardScale = playerBoardImage ? playerBoardImage.boardScale : 1;

    // Create one red cube on each track
    Object.keys(TRACKS).forEach((trackName, trackIndex) => {
        const track = TRACKS[trackName];

        // Calculate initial cube position (top-left coordinates)
        let cubeX, cubeY;
        if (trackName === 'research') {
            // Research track uses first position from positions array
            cubeX = boardOffsetX + (track.positions[0].x * boardScale);
            cubeY = boardOffsetY + (track.positions[0].y * boardScale);
        } else {
            // Standard track position (first position in TRACK_X_POSITIONS)
            cubeX = boardOffsetX + (TRACK_X_POSITIONS[0] * boardScale);
            cubeY = boardOffsetY + (track.y * boardScale);
        }

        // Create simple cube
        const cube = createSimpleCube(cubeX, cubeY);

        // Add cube data
        cube.cubeData = {
            color: PLAYER_COLOR.value,
            track: trackName,
            position: 0 // Current position index in the track
        };

        // Add click handler for cube advancement
        cube.on('click', () => advanceCube(cube));

        cubes.push(cube);
        layer.add(cube);
    });

    cubesPlaced.value = cubes.length;
};

// Advance cube along its track
const advanceCube = (cube) => {
    const cubeData = cube.cubeData;
    const trackName = cubeData.track;
    const currentPosition = cubeData.position;

    let newPosition, newX, newY;
    const boardOffsetX = playerBoardImage ? playerBoardImage.x() : 0;
    const boardOffsetY = playerBoardImage ? playerBoardImage.y() : 0;
    const boardScale = playerBoardImage ? playerBoardImage.boardScale : 1;

    if (trackName === 'research') {
        // Research track - special handling
        const positions = TRACKS.research.positions;
        const maxPosition = positions.length - 1;

        if (currentPosition >= maxPosition) {
            // At the end, don't move
            return;
        }

        newPosition = currentPosition + 1;
        newX = boardOffsetX + (positions[newPosition].x * boardScale);
        newY = boardOffsetY + (positions[newPosition].y * boardScale);
    } else {
        // Standard tracks
        const maxPosition = TRACK_X_POSITIONS.length - 1;

        if (currentPosition >= maxPosition) {
            // At the end (position 12), jump back to position 10 (index 10 = x:2069)
            newPosition = 10;
        } else {
            // Advance to next position
            newPosition = currentPosition + 1;
        }

        const track = TRACKS[trackName];
        newX = boardOffsetX + (TRACK_X_POSITIONS[newPosition] * boardScale);
        newY = boardOffsetY + (track.y * boardScale);
    }

    // Update cube data
    cube.cubeData.position = newPosition;

    // Animate cube to new position
    cube.to({
        x: newX,
        y: newY,
        duration: 0.3,
        easing: Konva.Easings.EaseInOut
    });

    layer.draw();
};

const setupEventListeners = () => {
    stage.on('mousemove', (e) => {
        const pos = stage.getPointerPosition();
        mousePos.value = { x: Math.round(pos.x), y: Math.round(pos.y) };
    });
};

const resetBoard = () => {
    if (isAnimating.value) return;

    // Clear layer
    layer.removeChildren();

    // Reset state
    cubes = [];
    actionDiscs = [];
    playerBoardImage = null;
    boardLoaded.value = false;
    cubesPlaced.value = 0;
    discsPlaced.value = 0;

    // Reload everything
    loadPlayerBoard().then(async () => {
        createTrackCubes();
        await createActionDiscs();
        layer.draw();
    });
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
