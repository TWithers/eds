<template>
    <Head title="Debug: Combined Canvas Test" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Combined Canvas Test
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Combined Canvas: Ocean Boards + 2D Pieces</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                5x5 grid of ocean boards with Sea Star in Zone 1, plus interactive 2D game pieces. Test piece animation to board coordinates.
                            </p>
                        </div>
                        
                        <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                            <div ref="canvasContainer" class="w-full h-[600px] bg-blue-50 dark:bg-blue-900/20"></div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4 flex justify-center gap-4 flex-wrap">
                            <button 
                                @click="executeJournalYellowAction"
                                :disabled="isAnimating || journalYellowUsed"
                                class="px-6 py-3 bg-yellow-600 hover:bg-yellow-700 disabled:bg-gray-400 text-white font-semibold rounded-lg transition-colors duration-200 shadow-lg"
                            >
                                {{ isAnimating && !journalYellowUsed ? 'Animating...' : journalYellowUsed ? 'Used' : 'Action: Journal [Yellow]' }}
                            </button>
                            
                            <button 
                                @click="executeJournalBrownAction"
                                :disabled="isAnimating || journalBrownUsed"
                                class="px-6 py-3 bg-amber-800 hover:bg-amber-900 disabled:bg-gray-400 text-white font-semibold rounded-lg transition-colors duration-200 shadow-lg"
                            >
                                {{ isAnimating && !journalBrownUsed ? 'Animating...' : journalBrownUsed ? 'Used' : 'Action: Journal [Brown]' }}
                            </button>
                            
                            <button 
                                @click="executeSonarAction"
                                :disabled="isAnimating || sonarClickCount >= 3"
                                class="px-6 py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white font-semibold rounded-lg transition-colors duration-200 shadow-lg"
                            >
                                {{ isAnimating && sonarClickCount < 3 ? 'Animating...' : sonarClickCount >= 3 ? 'Used' : `Action: Sonar (${sonarClickCount}/3)` }}
                            </button>
                            
                            <button 
                                @click="placeSubmarines"
                                :disabled="isAnimating || subsPlaced"
                                class="px-6 py-3 bg-green-600 hover:bg-green-700 disabled:bg-gray-400 text-white font-semibold rounded-lg transition-colors duration-200 shadow-lg"
                            >
                                {{ isAnimating && !subsPlaced ? 'Placing...' : subsPlaced ? 'Subs Placed' : 'Place Submarines' }}
                            </button>
                            
                            <button 
                                @click="executeTravel"
                                :disabled="isAnimating || !subsPlaced"
                                class="px-6 py-3 bg-purple-600 hover:bg-purple-700 disabled:bg-gray-400 text-white font-semibold rounded-lg transition-colors duration-200 shadow-lg"
                            >
                                {{ isAnimating ? 'Traveling...' : 'Travel' }}
                            </button>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Controls:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Mouse wheel: Zoom in/out</li>
                                <li>Drag: Pan the canvas</li>
                                <li>Double-click board: Zoom to specific board</li>
                                <li>Double-click background: Zoom out to full view</li>
                                <li>Pinch: Zoom (on touch devices)</li>
                            </ul>
                            <p class="mt-4"><strong>Test Actions:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li><strong>Journal [Yellow]:</strong> Animate red disc to coordinates (357, 343) - single use</li>
                                <li><strong>Journal [Brown]:</strong> Animate white disc to coordinates (1221, 430) - single use</li>
                                <li><strong>Sonar:</strong> Animate random colored disc to three positions sequentially:
                                    <ul class="list-disc list-inside ml-4 mt-1">
                                        <li>1st click: (331, 919)</li>
                                        <li>2nd click: (548, 919)</li>
                                        <li>3rd click: (761, 919)</li>
                                    </ul>
                                </li>
                                <li><strong>Place Submarines:</strong> Place all 4 player submarines at y=113:
                                    <ul class="list-disc list-inside ml-4 mt-1">
                                        <li>Purple: (643, 113)</li>
                                        <li>Red: (873, 113)</li>
                                        <li>White: (1103, 113)</li>
                                        <li>Yellow: (1333, 113)</li>
                                    </ul>
                                </li>
                                <li><strong>Travel:</strong> Move random submarine to adjacent board (unlimited use):
                                    <ul class="list-disc list-inside ml-4 mt-1">
                                        <li>Picks random submarine from all submarines on map</li>
                                        <li>Moves only to adjacent board (up/down/left/right, no diagonals)</li>
                                        <li>Cannot travel off the 5x5 map boundaries</li>
                                        <li>Finds first available slot: x=643, 873, 1103, or 1333</li>
                                        <li>All subs land at y=113 on destination board</li>
                                        <li>Can be clicked repeatedly for multiple travels</li>
                                    </ul>
                                </li>
                                <li>Submarines are 210px width, maintain original aspect ratio</li>
                                <li>All buttons disable after use, pieces scale with zoom level</li>
                                <li>Animations: placement from bottom screen, travel direct movement</li>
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
import { onMounted, ref, onUnmounted } from 'vue';
import Konva from 'konva';

const canvasContainer = ref(null);
const isAnimating = ref(false);
const journalYellowUsed = ref(false);
const journalBrownUsed = ref(false);
const sonarClickCount = ref(0);
const subsPlaced = ref(false);
// Remove travelUsed since we want unlimited travel

let stage = null;
let boardLayer = null;
let piecesLayer = null;
let animationLayer = null;

// Canvas dimensions
const CANVAS_WIDTH = 1200;
const CANVAS_HEIGHT = 600;

// Ocean tile configuration
const GRID_SIZE = 5;
const TILE_PADDING = 10;
let TILE_WIDTH = 200;
let TILE_HEIGHT = 140;
let BOARD_SCALE_FACTOR = 1; // Will store the scale factor applied to boards

// Piece constants (from 2D pieces)
const ORIGINAL_DISC_SIZE = 175; // 175px diameter at original board size
const ORIGINAL_SUB_SIZE = 210; // 210px submarines at original board size
const STACK_LAYERS = 2;
const LAYER_OFFSET = 5;

// Player colors
const PLAYER_COLORS = ['purple', 'red', 'white', 'yellow'];

// Target coordinates on Sea Star board
const SEA_STAR_TARGET = {
    x: 357,
    y: 343
};

// Helper function to get darker shadow colors
const getDarkerShadowColor = (color) => {
    const shadowColors = {
        purple: '#4c1d95',
        red: '#7f1d1d',
        white: '#6b7280',
        yellow: '#a16207'
    };
    return shadowColors[color] || '#000000';
};

// Load game piece images
let gameImages = {};

const loadGameImages = async () => {
    for (const color of PLAYER_COLORS) {
        gameImages[`disc_${color}`] = await loadImage(`/images/player/${color}/disc-${color}.png`);
        gameImages[`sub_${color}`] = await loadImage(`/images/player/${color}/sub-${color}.png`);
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

// Get ocean tiles with Sea Star guaranteed in Zone 1
const getOceanTilesWithSeaStar = () => {
    const tiles = [];
    
    // Zone 1: Ensure Sea Star (board 1) is included in first 5 positions
    const zone1Tiles = ['/images/ocean-boards/zone-1/zone-1-board-1.jpg']; // Sea Star
    
    // Add 4 more random Zone 1 tiles
    const zone1Count = 8;
    const usedBoards = [1]; // Sea Star already used
    
    for (let i = 0; i < 4; i++) {
        let randomBoard;
        do {
            randomBoard = Math.floor(Math.random() * zone1Count) + 1;
        } while (usedBoards.includes(randomBoard));
        usedBoards.push(randomBoard);
        zone1Tiles.push(`/images/ocean-boards/zone-1/zone-1-board-${randomBoard}.jpg`);
    }
    
    tiles.push(...zone1Tiles);
    
    // Other zones: random selection
    const zonesConfig = [
        { zone: 2, count: 9 },
        { zone: 3, count: 7 },
        { zone: 4, count: 6 },
        { zone: 5, count: 7 }
    ];
    
    zonesConfig.forEach(({ zone, count }) => {
        for (let i = 0; i < 5; i++) {
            const randomBoard = Math.floor(Math.random() * count) + 1;
            tiles.push(`/images/ocean-boards/zone-${zone}/zone-${zone}-board-${randomBoard}.jpg`);
        }
    });
    
    return tiles;
};

const initializeCanvas = async () => {
    if (!canvasContainer.value) return;
    
    const containerWidth = canvasContainer.value.offsetWidth;
    const containerHeight = canvasContainer.value.offsetHeight;
    
    // Create stage
    stage = new Konva.Stage({
        container: canvasContainer.value,
        width: containerWidth,
        height: containerHeight,
    });
    
    // Create layers
    boardLayer = new Konva.Layer(); // Ocean boards
    piecesLayer = new Konva.Layer(); // Static game pieces
    animationLayer = new Konva.Layer(); // Animation layer
    
    stage.add(boardLayer);
    stage.add(piecesLayer);
    stage.add(animationLayer);
    
    // Load game images first
    await loadGameImages();
    
    // Load and display ocean tiles
    loadOceanTiles();
    
    // Create some sample 2D pieces
    createSamplePieces();
    
    // Set up zoom and pan functionality
    setupZoomAndPan();
};

const loadOceanTiles = () => {
    const oceanTiles = getOceanTilesWithSeaStar();
    let loadedImages = 0;
    const totalImages = oceanTiles.length;
    
    // Load first image to determine dimensions
    const firstImage = new Image();
    firstImage.onload = () => {
        const originalWidth = firstImage.naturalWidth;
        const originalHeight = firstImage.naturalHeight;
        
        // Calculate scale for reasonable size
        BOARD_SCALE_FACTOR = Math.min(200 / originalWidth, 120 / originalHeight);
        TILE_WIDTH = originalWidth * BOARD_SCALE_FACTOR;
        TILE_HEIGHT = originalHeight * BOARD_SCALE_FACTOR;
        
        // Load all images
        oceanTiles.forEach((tileSrc, index) => {
            const imageObj = new Image();
            imageObj.onload = () => {
                const row = Math.floor(index / GRID_SIZE);
                const col = index % GRID_SIZE;
                
                const x = col * (TILE_WIDTH + TILE_PADDING);
                const y = row * (TILE_HEIGHT + TILE_PADDING);
                
                const konvaImage = new Konva.Image({
                    x: x,
                    y: y,
                    image: imageObj,
                    width: TILE_WIDTH,
                    height: TILE_HEIGHT,
                    cornerRadius: 8,
                    shadowColor: 'rgba(0, 0, 0, 0.3)',
                    shadowBlur: 6,
                    shadowOffset: { x: 2, y: 2 },
                    stroke: '#e2e8f0',
                    strokeWidth: 1,
                    id: index === 0 ? 'sea-star-board' : `board-${index}` // Mark Sea Star board
                });
                
                // Add double-click to zoom to this card
                konvaImage.on('dblclick', () => {
                    zoomToCard(konvaImage);
                });
                
                // Add hover effect
                konvaImage.on('mouseenter', () => {
                    konvaImage.strokeWidth(2);
                    konvaImage.stroke('#60a5fa');
                    boardLayer.batchDraw();
                    document.body.style.cursor = 'pointer';
                });
                
                konvaImage.on('mouseleave', () => {
                    konvaImage.strokeWidth(1);
                    konvaImage.stroke('#e2e8f0');
                    boardLayer.batchDraw();
                    document.body.style.cursor = 'default';
                });
                
                boardLayer.add(konvaImage);
                loadedImages++;
                
                if (loadedImages === totalImages) {
                    boardLayer.batchDraw();
                    centerCanvas();
                }
            };
            imageObj.src = tileSrc;
        });
    };
    firstImage.src = oceanTiles[0];
};

const createSamplePieces = () => {
    // Create a few sample 2D pieces positioned around the canvas
    const positions = [
        { x: 50, y: 400, color: 'purple' },
        { x: 150, y: 400, color: 'white' },
        { x: 250, y: 400, color: 'yellow' },
        // Red disc will be created during animation
    ];
    
    positions.forEach(({ x, y, color }) => {
        const disc = createStacked2DDisc(x, y, color, 60); // Smaller static pieces
        piecesLayer.add(disc);
    });
    
    piecesLayer.batchDraw();
};

const createStacked2DDisc = (x, y, color, size = 80) => {
    const group = new Konva.Group({
        x: x,
        y: y
    });

    // Calculate proportional layer offset based on disc size (relative to default 80px)
    const baseSizeForOffset = 80;
    const proportionalLayerOffset = LAYER_OFFSET * (size / baseSizeForOffset);
    
    // Calculate proportional shadow values based on disc size
    const shadowScale = size / baseSizeForOffset;
    const primaryShadowBlur = Math.max(2 * shadowScale, 1);
    const secondaryShadowBlur = Math.max(1 * shadowScale, 0.5);
    const shadowOffsetX = Math.max(1 * shadowScale, 0.5);
    const shadowOffsetY = Math.max(1 * shadowScale, 0.5);
    const secondaryShadowOffsetX = Math.max(0.5 * shadowScale, 0.25);
    const secondaryShadowOffsetY = Math.max(0.5 * shadowScale, 0.25);

    // Create 2 layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const disc = new Konva.Image({
            x: -size / 2,
            y: -size / 2 + (i * proportionalLayerOffset),
            width: size,
            height: size,
            image: gameImages[`disc_${color}`],
            opacity: isTopLayer ? 1.0 : 0.9,
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? primaryShadowBlur : Math.max(primaryShadowBlur * 0.5, 1),
            shadowOpacity: isTopLayer ? 0.4 : 0.3,
            shadowOffsetX: shadowOffsetX,
            shadowOffsetY: shadowOffsetY,
        });

        // Apply 30-degree rotation effect
        const rotationDegrees = 30;
        const rotationRadians = (rotationDegrees * Math.PI) / 180;
        const yScale = Math.cos(rotationRadians);
        disc.scaleY(yScale);
        
        const thicknessVisibility = Math.sin(rotationRadians) * 0.8;
        const thicknessOffset = i * proportionalLayerOffset * (1 + thicknessVisibility);
        disc.y(disc.y() + thicknessOffset * 0.5);

        // Add second shadow for top layer (thinner, more defined shadow)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: -size / 2,
                y: -size / 2 + (i * proportionalLayerOffset),
                width: size,
                height: size,
                image: gameImages[`disc_${color}`],
                opacity: 0, // Invisible, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: secondaryShadowBlur,
                shadowOpacity: 0.6,
                shadowOffsetX: secondaryShadowOffsetX,
                shadowOffsetY: secondaryShadowOffsetY,
            });
            
            const secondYScale = Math.cos(rotationRadians);
            secondShadow.scaleY(secondYScale);
            secondShadow.y(secondShadow.y() + thicknessOffset * 0.5);
            
            group.add(secondShadow);
        }

        // Color tint for non-top layers
        if (!isTopLayer) {
            disc.filters([Konva.Filters.RGBA]);
            disc.red(138);
            disc.green(92);  
            disc.blue(246);
            disc.alpha(0.8);
        }

        group.add(disc);
    }

    return group;
};

const createStacked2DSubmarine = (x, y, color, width = 80) => {
    const group = new Konva.Group({
        x: x,
        y: y
    });

    // Get submarine image to determine aspect ratio
    const subImage = gameImages[`sub_${color}`];
    if (!subImage) {
        console.error(`Submarine image not found for color: ${color}`);
        return group;
    }
    
    // Calculate height based on original image aspect ratio
    const originalWidth = subImage.naturalWidth || subImage.width;
    const originalHeight = subImage.naturalHeight || subImage.height;
    const aspectRatio = originalHeight / originalWidth;
    const height = width * aspectRatio;

    // Calculate proportional layer offset based on sub width (relative to default 80px)
    const baseSizeForOffset = 80;
    const proportionalLayerOffset = LAYER_OFFSET * (width / baseSizeForOffset);
    
    // Calculate proportional shadow values based on sub width
    const shadowScale = width / baseSizeForOffset;
    const primaryShadowBlur = Math.max(2 * shadowScale, 1);
    const secondaryShadowBlur = Math.max(1 * shadowScale, 0.5);
    const shadowOffsetX = Math.max(1 * shadowScale, 0.5);
    const shadowOffsetY = Math.max(1 * shadowScale, 0.5);
    const secondaryShadowOffsetX = Math.max(0.5 * shadowScale, 0.25);
    const secondaryShadowOffsetY = Math.max(0.5 * shadowScale, 0.25);

    // Create 2 layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const sub = new Konva.Image({
            x: 0, // Top-left positioning instead of center
            y: 0 + (i * proportionalLayerOffset), // Top-left positioning
            width: width,
            height: height,
            image: subImage,
            opacity: isTopLayer ? 1.0 : 0.85,
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? primaryShadowBlur : Math.max(primaryShadowBlur * 0.5, 1),
            shadowOpacity: isTopLayer ? 0.4 : 0.3,
            shadowOffsetX: shadowOffsetX,
            shadowOffsetY: shadowOffsetY,
        });

        // Apply 30-degree rotation effect
        const rotationDegrees = 30;
        const rotationRadians = (rotationDegrees * Math.PI) / 180;
        const yScale = Math.cos(rotationRadians);
        sub.scaleY(yScale);
        
        const thicknessVisibility = Math.sin(rotationRadians) * 0.8;
        const thicknessOffset = i * proportionalLayerOffset * (1 + thicknessVisibility);
        sub.y(sub.y() + thicknessOffset * 0.5);

        // Add second shadow for top layer (thinner, more defined shadow)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: 0, // Top-left positioning
                y: 0 + (i * proportionalLayerOffset), // Top-left positioning
                width: width,
                height: height,
                image: subImage,
                opacity: 0, // Invisible, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: secondaryShadowBlur,
                shadowOpacity: 0.6,
                shadowOffsetX: secondaryShadowOffsetX,
                shadowOffsetY: secondaryShadowOffsetY,
            });
            
            const secondYScale = Math.cos(rotationRadians);
            secondShadow.scaleY(secondYScale);
            secondShadow.y(secondShadow.y() + thicknessOffset * 0.5);
            
            group.add(secondShadow);
        }

        // Color tint for non-top layers
        if (!isTopLayer) {
            sub.filters([Konva.Filters.RGBA]);
            sub.red(138);
            sub.green(92);  
            sub.blue(246);
            sub.alpha(0.85);
        }

        group.add(sub);
    }

    return group;
};

const centerCanvas = (animate = false) => {
    // Calculate total grid dimensions
    const gridWidth = GRID_SIZE * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const gridHeight = GRID_SIZE * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
    
    // Center the grid in the stage
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    
    const offsetX = (stageWidth - gridWidth) / 2;
    const offsetY = (stageHeight - gridHeight) / 2;
    
    // Set initial scale to fit the entire grid with some padding
    const scaleX = (stageWidth * 0.9) / gridWidth;
    const scaleY = (stageHeight * 0.9) / gridHeight;
    const scale = Math.min(scaleX, scaleY, 1);
    
    if (animate) {
        // Animate to the centered position
        stage.to({
            x: offsetX,
            y: offsetY,
            scaleX: scale,
            scaleY: scale,
            duration: 0.5,
            easing: Konva.Easings.EaseInOut,
        });
    } else {
        // Set position immediately (for initial setup)
        stage.position({ x: offsetX, y: offsetY });
        stage.scale({ x: scale, y: scale });
        boardLayer.batchDraw();
    }
};

const setupZoomAndPan = () => {
    // Calculate zoom limits
    const gridWidth = GRID_SIZE * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const gridHeight = GRID_SIZE * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    
    // Min scale: fit entire grid
    const minScaleX = (stageWidth * 0.9) / gridWidth;
    const minScaleY = (stageHeight * 0.9) / gridHeight;
    const minScale = Math.min(minScaleX, minScaleY, 1);
    
    // Max scale: single card fills most of the screen
    const maxScaleX = (stageWidth * 0.8) / TILE_WIDTH;
    const maxScaleY = (stageHeight * 0.8) / TILE_HEIGHT;
    const maxScale = Math.min(maxScaleX, maxScaleY);
    
    let lastCenter = null;
    let lastDist = 0;
    
    // Mouse wheel zoom
    stage.on('wheel', (e) => {
        e.evt.preventDefault();
        
        const oldScale = stage.scaleX();
        const pointer = stage.getPointerPosition();
        
        const mousePointTo = {
            x: (pointer.x - stage.x()) / oldScale,
            y: (pointer.y - stage.y()) / oldScale,
        };
        
        const direction = e.evt.deltaY > 0 ? -1 : 1;
        const factor = 1.1;
        const newScale = direction > 0 ? oldScale * factor : oldScale / factor;
        
        // Clamp scale within limits
        const clampedScale = Math.max(minScale, Math.min(maxScale, newScale));
        
        stage.scale({ x: clampedScale, y: clampedScale });
        
        const newPos = {
            x: pointer.x - mousePointTo.x * clampedScale,
            y: pointer.y - mousePointTo.y * clampedScale,
        };
        
        stage.position(newPos);
    });
    
    // Touch zoom
    stage.on('touchmove', (e) => {
        e.evt.preventDefault();
        const touch1 = e.evt.touches[0];
        const touch2 = e.evt.touches[1];
        
        if (touch1 && touch2) {
            if (stage.isDragging()) {
                stage.stopDrag();
            }
            
            const p1 = { x: touch1.clientX, y: touch1.clientY };
            const p2 = { x: touch2.clientX, y: touch2.clientY };
            
            if (!lastCenter) {
                lastCenter = { x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2 };
                return;
            }
            
            const newCenter = { x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2 };
            const dist = Math.sqrt(Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2));
            
            if (!lastDist) {
                lastDist = dist;
                return;
            }
            
            const scale = stage.scaleX() * (dist / lastDist);
            const clampedScale = Math.max(minScale, Math.min(maxScale, scale));
            
            stage.scaleX(clampedScale);
            stage.scaleY(clampedScale);
            
            lastDist = dist;
            lastCenter = newCenter;
        }
    });
    
    stage.on('touchend', () => {
        lastCenter = null;
        lastDist = 0;
    });
    
    // Drag to pan (only when not pinch zooming)
    stage.draggable(true);
    
    // Add double-click on canvas background to zoom out
    stage.on('dblclick', (e) => {
        // Only zoom out if we didn't click on an image
        if (e.target === stage) {
            const currentScale = stage.scaleX();
            const gridWidth = GRID_SIZE * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
            const gridHeight = GRID_SIZE * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
            const initialScaleX = (stage.width() * 0.9) / gridWidth;
            const initialScaleY = (stage.height() * 0.9) / gridHeight;
            const initialScale = Math.min(initialScaleX, initialScaleY, 1);
            
            // If zoomed in, zoom out to full view
            if (currentScale > initialScale * 1.5) {
                centerCanvas(true);
            }
        }
    });
};

const zoomToCard = (cardImage) => {
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    const currentScale = stage.scaleX();
    
    // Calculate the initial zoom scale (fit entire grid)
    const gridWidth = GRID_SIZE * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const gridHeight = GRID_SIZE * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
    const initialScaleX = (stageWidth * 0.9) / gridWidth;
    const initialScaleY = (stageHeight * 0.9) / gridHeight;
    const initialScale = Math.min(initialScaleX, initialScaleY, 1);
    
    // Check if we're already zoomed in (current scale is significantly larger than initial)
    const isZoomedIn = currentScale > initialScale * 1.5;
    
    if (isZoomedIn) {
        // Zoom out to show full grid
        centerCanvas(true);
    } else {
        // Zoom in to the specific card
        const targetScaleX = (stageWidth * 0.8) / TILE_WIDTH;
        const targetScaleY = (stageHeight * 0.8) / TILE_HEIGHT;
        const targetScale = Math.min(targetScaleX, targetScaleY);
        
        // Get card center position
        const cardCenterX = cardImage.x() + TILE_WIDTH / 2;
        const cardCenterY = cardImage.y() + TILE_HEIGHT / 2;
        
        // Calculate new stage position to center the card
        const newStageX = stageWidth / 2 - cardCenterX * targetScale;
        const newStageY = stageHeight / 2 - cardCenterY * targetScale;
        
        // Animate to the new position and scale
        stage.to({
            x: newStageX,
            y: newStageY,
            scaleX: targetScale,
            scaleY: targetScale,
            duration: 0.5,
            easing: Konva.Easings.EaseInOut,
        });
    }
};

const executeJournalYellowAction = () => {
    if (isAnimating.value || journalYellowUsed.value) return;
    
    isAnimating.value = true;
    journalYellowUsed.value = true;
    
    // Find the Sea Star board
    const seaStarBoard = boardLayer.findOne('#sea-star-board');
    if (!seaStarBoard) {
        console.error('Sea Star board not found');
        isAnimating.value = false;
        return;
    }
    
    // Calculate the target coordinates on the Sea Star board
    const boardX = seaStarBoard.x();
    const boardY = seaStarBoard.y();
    
    // Convert board-relative coordinates to canvas coordinates
    const targetX = boardX + SEA_STAR_TARGET.x * (TILE_WIDTH / seaStarBoard.image().naturalWidth);
    const targetY = boardY + SEA_STAR_TARGET.y * (TILE_HEIGHT / seaStarBoard.image().naturalHeight);
    
    // Calculate disc size: 175px at original board size, scaled by board scale factor, and relative to zoom
    const currentScale = stage.scaleX();
    const maxZoomScale = Math.min(
        (stage.width() * 0.8) / TILE_WIDTH,
        (stage.height() * 0.8) / TILE_HEIGHT
    );
    
    // When canvas is zoomed all the way in (maxZoomScale), disc should be 175 * BOARD_SCALE_FACTOR
    // At other zoom levels, scale proportionally
    // Increase size by 300% (multiply by 4)
    const zoomRatio = currentScale / maxZoomScale;
    const scaledDiscSize = (ORIGINAL_DISC_SIZE * BOARD_SCALE_FACTOR * zoomRatio * 4) / currentScale;
    
    // Create red disc starting from bottom of screen (in stage coordinates)
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    const startX = (stageWidth / 2 - stage.x()) / currentScale; // Convert screen to stage coordinates
    const startY = (stageHeight + 100 - stage.y()) / currentScale; // Start below visible area in stage coordinates
    
    const redDisc = createStacked2DDisc(startX, startY, 'red', scaledDiscSize);
    animationLayer.add(redDisc);
    
    // Animate disc to target position
    redDisc.to({
        x: targetX,
        y: targetY,
        duration: 2.0, // 2 second animation
        easing: Konva.Easings.EaseOut,
        onFinish: () => {
            // Animation complete
            setTimeout(() => {
                isAnimating.value = false;
            }, 1000); // Wait 1 second before allowing new animations
        }
    });
    
    animationLayer.batchDraw();
};

const executeJournalBrownAction = () => {
    if (isAnimating.value || journalBrownUsed.value) return;
    
    isAnimating.value = true;
    journalBrownUsed.value = true;
    
    // Find the Sea Star board
    const seaStarBoard = boardLayer.findOne('#sea-star-board');
    if (!seaStarBoard) {
        console.error('Sea Star board not found');
        isAnimating.value = false;
        return;
    }
    
    // Calculate the target coordinates on the Sea Star board for brown action (1221, 430)
    const boardX = seaStarBoard.x();
    const boardY = seaStarBoard.y();
    
    // Convert board-relative coordinates to canvas coordinates
    const targetX = boardX + 1221 * (TILE_WIDTH / seaStarBoard.image().naturalWidth);
    const targetY = boardY + 430 * (TILE_HEIGHT / seaStarBoard.image().naturalHeight);
    
    // Calculate disc size
    const currentScale = stage.scaleX();
    const maxZoomScale = Math.min(
        (stage.width() * 0.8) / TILE_WIDTH,
        (stage.height() * 0.8) / TILE_HEIGHT
    );
    
    const zoomRatio = currentScale / maxZoomScale;
    const scaledDiscSize = (ORIGINAL_DISC_SIZE * BOARD_SCALE_FACTOR * zoomRatio * 4) / currentScale;
    
    // Create white disc starting from bottom of screen
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    const startX = (stageWidth / 2 - stage.x()) / currentScale;
    const startY = (stageHeight + 100 - stage.y()) / currentScale;
    
    const whiteDisc = createStacked2DDisc(startX, startY, 'white', scaledDiscSize);
    animationLayer.add(whiteDisc);
    
    // Animate disc to target position
    whiteDisc.to({
        x: targetX,
        y: targetY,
        duration: 2.0,
        easing: Konva.Easings.EaseOut,
        onFinish: () => {
            setTimeout(() => {
                isAnimating.value = false;
            }, 1000);
        }
    });
    
    animationLayer.batchDraw();
};

const executeSonarAction = () => {
    if (isAnimating.value || sonarClickCount.value >= 3) return;
    
    isAnimating.value = true;
    
    // Define the three sonar positions
    const sonarPositions = [
        { x: 331, y: 919 },
        { x: 548, y: 919 },
        { x: 761, y: 919 }
    ];
    
    const targetCoords = sonarPositions[sonarClickCount.value];
    sonarClickCount.value++;
    
    // Find the Sea Star board
    const seaStarBoard = boardLayer.findOne('#sea-star-board');
    if (!seaStarBoard) {
        console.error('Sea Star board not found');
        isAnimating.value = false;
        return;
    }
    
    // Calculate the target coordinates on the Sea Star board
    const boardX = seaStarBoard.x();
    const boardY = seaStarBoard.y();
    
    // Convert board-relative coordinates to canvas coordinates
    const targetX = boardX + targetCoords.x * (TILE_WIDTH / seaStarBoard.image().naturalWidth);
    const targetY = boardY + targetCoords.y * (TILE_HEIGHT / seaStarBoard.image().naturalHeight);
    
    // Calculate disc size
    const currentScale = stage.scaleX();
    const maxZoomScale = Math.min(
        (stage.width() * 0.8) / TILE_WIDTH,
        (stage.height() * 0.8) / TILE_HEIGHT
    );
    
    const zoomRatio = currentScale / maxZoomScale;
    const scaledDiscSize = (ORIGINAL_DISC_SIZE * BOARD_SCALE_FACTOR * zoomRatio * 4) / currentScale;
    
    // Random player color
    const randomColor = PLAYER_COLORS[Math.floor(Math.random() * PLAYER_COLORS.length)];
    
    // Create disc starting from bottom of screen
    const stageWidth = stage.width();
    const stageHeight = stage.height();
    const startX = (stageWidth / 2 - stage.x()) / currentScale;
    const startY = (stageHeight + 100 - stage.y()) / currentScale;
    
    const sonarDisc = createStacked2DDisc(startX, startY, randomColor, scaledDiscSize);
    animationLayer.add(sonarDisc);
    
    // Animate disc to target position
    sonarDisc.to({
        x: targetX,
        y: targetY,
        duration: 2.0,
        easing: Konva.Easings.EaseOut,
        onFinish: () => {
            setTimeout(() => {
                isAnimating.value = false;
            }, 1000);
        }
    });
    
    animationLayer.batchDraw();
};

const placeSubmarines = () => {
    if (isAnimating.value || subsPlaced.value) return;
    
    isAnimating.value = true;
    subsPlaced.value = true;
    
    // Find the Sea Star board
    const seaStarBoard = boardLayer.findOne('#sea-star-board');
    if (!seaStarBoard) {
        console.error('Sea Star board not found');
        isAnimating.value = false;
        return;
    }
    
    // Define submarine positions and colors
    const subPositions = [
        { x: 643, color: 'purple' },
        { x: 873, color: 'red' },
        { x: 1103, color: 'white' },
        { x: 1333, color: 'yellow' }
    ];
    
    const boardX = seaStarBoard.x();
    const boardY = seaStarBoard.y();
    
    // Calculate submarine width: 210px at original board size, scaled by board scale factor, and relative to zoom
    const currentScale = stage.scaleX();
    const maxZoomScale = Math.min(
        (stage.width() * 0.8) / TILE_WIDTH,
        (stage.height() * 0.8) / TILE_HEIGHT
    );
    
    const zoomRatio = currentScale / maxZoomScale;
    const scaledSubWidth = (ORIGINAL_SUB_SIZE * BOARD_SCALE_FACTOR * zoomRatio * 4) / currentScale;
    
    let placedCount = 0;
    
    // Place each submarine
    subPositions.forEach((subData, index) => {
        // Convert board-relative coordinates to canvas coordinates (top-left positioning)
        const targetX = boardX + subData.x * (TILE_WIDTH / seaStarBoard.image().naturalWidth);
        const targetY = boardY + 113 * (TILE_HEIGHT / seaStarBoard.image().naturalHeight); // y=113 for all subs
        
        // Create submarine starting from bottom of screen
        const stageWidth = stage.width();
        const stageHeight = stage.height();
        const startX = (stageWidth / 2 - stage.x()) / currentScale;
        const startY = (stageHeight + 100 - stage.y()) / currentScale;
        
        const submarine = createStacked2DSubmarine(startX, startY, subData.color, scaledSubWidth);
        animationLayer.add(submarine);
        
        // Stagger animations slightly for visual effect
        setTimeout(() => {
            submarine.to({
                x: targetX,
                y: targetY,
                duration: 2.0,
                easing: Konva.Easings.EaseOut,
                onFinish: () => {
                    placedCount++;
                    if (placedCount === subPositions.length) {
                        // All submarines placed
                        setTimeout(() => {
                            isAnimating.value = false;
                        }, 1000);
                    }
                }
            });
        }, index * 300); // 300ms stagger between each sub
    });
    
    animationLayer.batchDraw();
};

const executeTravel = () => {
    if (isAnimating.value || !subsPlaced.value) return;
    
    isAnimating.value = true;
    
    // Find all submarine objects in the animation layer (placed submarines)
    const submarines = animationLayer.children.filter(child => {
        return child.children && child.children.some(subChild => 
            subChild.image && subChild.image().src && subChild.image().src.includes('/sub-')
        );
    });
    
    if (submarines.length === 0) {
        console.error('No submarines found to travel');
        isAnimating.value = false;
        return;
    }
    
    // Pick a random submarine
    const randomSub = submarines[Math.floor(Math.random() * submarines.length)];
    
    // Find which board the selected submarine is currently on
    const currentBoardInfo = findSubmarineCurrentBoard(randomSub);
    if (!currentBoardInfo) {
        console.error('Could not determine current board for submarine');
        isAnimating.value = false;
        return;
    }
    
    // Get adjacent board positions (up, down, left, right only)
    const adjacentBoards = getAdjacentBoards(currentBoardInfo.gridRow, currentBoardInfo.gridCol);
    
    if (adjacentBoards.length === 0) {
        console.error('No adjacent boards available for travel');
        isAnimating.value = false;
        return;
    }
    
    // Pick a random adjacent board
    const targetBoardInfo = adjacentBoards[Math.floor(Math.random() * adjacentBoards.length)];
    const targetBoard = targetBoardInfo.board;
    const boardX = targetBoard.x();
    const boardY = targetBoard.y();
    
    // Define submarine slot positions (x coordinates)
    const subSlotXPositions = [643, 873, 1103, 1333];
    
    // Find occupied positions on target board by checking existing submarines
    const occupiedPositions = new Set();
    animationLayer.children.forEach(child => {
        if (child === randomSub) return; // Skip the submarine we're moving
        
        // Check if this submarine is on the target board
        const subX = child.x();
        const subY = child.y();
        
        // Convert submarine position back to board-relative coordinates
        const relativeX = (subX - boardX) / (TILE_WIDTH / targetBoard.image().naturalWidth);
        const relativeY = (subY - boardY) / (TILE_HEIGHT / targetBoard.image().naturalHeight);
        
        // Check if this submarine is on the target board (y=113 area)
        if (Math.abs(relativeY - 113) < 10) { // Allow some tolerance
            // Find which slot this submarine occupies
            subSlotXPositions.forEach((slotX, index) => {
                if (Math.abs(relativeX - slotX) < 50) { // Allow some tolerance
                    occupiedPositions.add(index);
                }
            });
        }
    });
    
    // Find the first available slot
    let targetSlotIndex = 0;
    for (let i = 0; i < subSlotXPositions.length; i++) {
        if (!occupiedPositions.has(i)) {
            targetSlotIndex = i;
            break;
        }
    }
    
    // Calculate target position
    const targetX = boardX + subSlotXPositions[targetSlotIndex] * (TILE_WIDTH / targetBoard.image().naturalWidth);
    const targetY = boardY + 113 * (TILE_HEIGHT / targetBoard.image().naturalHeight);
    
    // Animate the submarine to the new position
    randomSub.to({
        x: targetX,
        y: targetY,
        duration: 2.0, // 2 second travel duration
        easing: Konva.Easings.EaseInOut,
        onFinish: () => {
            setTimeout(() => {
                isAnimating.value = false;
            }, 500);
        }
    });
    
    animationLayer.batchDraw();
};

// Helper function to find which board a submarine is currently on
const findSubmarineCurrentBoard = (submarine) => {
    const subX = submarine.x();
    const subY = submarine.y();
    
    // Check each board to see if the submarine is on it
    for (let row = 0; row < 5; row++) {
        for (let col = 0; col < 5; col++) {
            const boardIndex = row * 5 + col;
            const boardId = boardIndex === 0 ? 'sea-star-board' : `board-${boardIndex}`;
            const board = boardLayer.findOne(`#${boardId}`);
            
            if (board) {
                const boardX = board.x();
                const boardY = board.y();
                
                // Check if submarine is within this board's bounds (with some tolerance)
                const boardWidth = TILE_WIDTH;
                const boardHeight = TILE_HEIGHT;
                
                if (subX >= boardX - 10 && subX <= boardX + boardWidth + 10 &&
                    subY >= boardY - 10 && subY <= boardY + boardHeight + 10) {
                    return {
                        board: board,
                        boardIndex: boardIndex,
                        gridRow: row,
                        gridCol: col
                    };
                }
            }
        }
    }
    return null;
};

// Helper function to get adjacent boards (up, down, left, right only)
const getAdjacentBoards = (currentRow, currentCol) => {
    const adjacentBoards = [];
    
    // Define adjacent positions (up, down, left, right only - no diagonals)
    const directions = [
        { row: -1, col: 0 }, // up
        { row: 1, col: 0 },  // down
        { row: 0, col: -1 }, // left
        { row: 0, col: 1 }   // right
    ];
    
    directions.forEach(dir => {
        const newRow = currentRow + dir.row;
        const newCol = currentCol + dir.col;
        
        // Check if the new position is within the 5x5 grid
        if (newRow >= 0 && newRow < 5 && newCol >= 0 && newCol < 5) {
            const boardIndex = newRow * 5 + newCol;
            const boardId = boardIndex === 0 ? 'sea-star-board' : `board-${boardIndex}`;
            const board = boardLayer.findOne(`#${boardId}`);
            
            if (board) {
                adjacentBoards.push({
                    board: board,
                    boardIndex: boardIndex,
                    gridRow: newRow,
                    gridCol: newCol
                });
            }
        }
    });
    
    return adjacentBoards;
};

onMounted(() => {
    initializeCanvas();
    
    // Handle window resize
    const handleResize = () => {
        if (stage && canvasContainer.value) {
            stage.width(canvasContainer.value.offsetWidth);
            stage.height(canvasContainer.value.offsetHeight);
        }
    };
    
    window.addEventListener('resize', handleResize);
    
    return () => {
        window.removeEventListener('resize', handleResize);
    };
});

onUnmounted(() => {
    if (stage) {
        stage.destroy();
    }
});
</script>

<style scoped>
/* Component specific styles */
</style>