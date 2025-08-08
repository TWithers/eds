<template>
    <Head title="Debug: 2D Pieces (Konva)" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: 2D Pieces (Konva.js)
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">2D Game Pieces with Stacked Depth Effect</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                Game pieces rendered using Konva.js with layered 2D images to simulate 3D thickness and depth. Click and drag pieces around.
                            </p>
                        </div>
                        
                        <!-- Konva.js Canvas Container -->
                        <div class="flex justify-center items-center">
                            <div 
                                ref="canvasContainer" 
                                class="w-full h-[600px] bg-gradient-to-b from-blue-50 to-blue-100 dark:from-blue-900 dark:to-blue-800 rounded-lg shadow-inner border-2 border-blue-200 dark:border-blue-700"
                                style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #bae6fd 100%);"
                            ></div>
                        </div>
                        
                        <div class="mt-4 flex justify-center gap-4">
                            <button 
                                @click="resetPieces" 
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-200"
                            >
                                Reset Positions
                            </button>
                            
                            <button 
                                @click="toggleAnimations" 
                                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors duration-200"
                            >
                                {{ animationsEnabled ? 'Stop' : 'Start' }} Animations
                            </button>
                            
                            <button 
                                @click="toggleDebugInfo" 
                                class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors duration-200"
                            >
                                {{ showDebugInfo ? 'Hide' : 'Show' }} Debug
                            </button>
                        </div>
                        
                        <!-- Debug Information -->
                        <div v-if="showDebugInfo" class="mt-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">
                            <h4 class="font-medium mb-2">Debug Information</h4>
                            <div class="text-sm space-y-1">
                                <p>Total pieces: {{ totalPieces }}</p>
                                <p>Animations: {{ animationsEnabled ? 'Running' : 'Stopped' }}</p>
                                <p>Mouse position: {{ mousePos.x }}, {{ mousePos.y }}</p>
                                <p>Selected piece: {{ selectedPiece || 'None' }}</p>
                            </div>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>2D Piece Features:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Layered 2D images creating pseudo-3D depth effect</li>
                                <li>Player discs with actual game piece textures</li>
                                <li>Submarine pieces with stacked shadow layers</li>
                                <li>Hexagonal impact tokens with proper aspect ratios</li>
                                <li>Colored cubes with stacked square effects</li>
                                <li>Interactive drag and drop for all pieces</li>
                                <li>Hover effects and subtle animations</li>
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
const animationsEnabled = ref(true);
const mousePos = ref({ x: 0, y: 0 });
const selectedPiece = ref(null);
const totalPieces = ref(0);

// Konva objects
let stage, layer, animationLayer;
let pieces = [];
let gameImages = {};
let animationFrame = null;

// Canvas dimensions
const CANVAS_WIDTH = 1000;
const CANVAS_HEIGHT = 600;

// Piece constants - using proportional sizes based on actual game piece ratios
const DISC_SIZE = 80;
const SUB_WIDTH = 100; // Submarines are wider/longer than discs
const SUB_HEIGHT = 70;
const IMPACT_WIDTH = 85; // Impact tokens are hexagonal, slightly wider than discs
const IMPACT_HEIGHT = 75;
const CUBE_SIZE = 50;
const STACK_LAYERS = 2;
const LAYER_OFFSET = 5; // Increased for more visible thickness

// 3D perspective constants
const SKEW_X = 0.3; // Horizontal skew for isometric effect
const SKEW_Y = -0.15; // Vertical skew for depth
const SCALE_Y = 0.8; // Vertical compression for perspective

// Player colors
const PLAYER_COLORS = ['purple', 'red', 'white', 'yellow'];

// Helper function to get darker shadow colors for each player color
const getDarkerShadowColor = (color) => {
    const shadowColors = {
        purple: '#4c1d95', // Dark purple
        red: '#7f1d1d',    // Dark red
        white: '#6b7280',  // Dark gray for white pieces
        yellow: '#a16207'  // Dark yellow/amber
    };
    return shadowColors[color] || '#000000';
};

// Positions for initial layout
const PIECE_POSITIONS = {
    discs: { x: 150, y: 150 },
    submarines: { x: 150, y: 300 },
    impacts: { x: 150, y: 450 },
    cubes: { x: 600, y: 200 }
};

const initKonva = async () => {
    if (!canvasContainer.value) return;

    // Create stage
    stage = new Konva.Stage({
        container: canvasContainer.value,
        width: CANVAS_WIDTH,
        height: CANVAS_HEIGHT,
    });

    // Create layers
    layer = new Konva.Layer(); // Main layer for pieces
    animationLayer = new Konva.Layer(); // Layer for floating animations
    
    stage.add(layer);
    stage.add(animationLayer);

    // Load all game piece images
    await loadGameImages();
    
    // Create all pieces
    createAllPieces();
    
    // Setup event listeners
    setupEventListeners();
    
    // Start animation loop
    if (animationsEnabled.value) {
        startAnimations();
    }
    
    layer.draw();
};

const loadGameImages = async () => {
    // Load player piece images for each color
    for (const color of PLAYER_COLORS) {
        gameImages[`disc_${color}`] = await loadImage(`/images/player/${color}/disc-${color}.png`);
        gameImages[`sub_${color}`] = await loadImage(`/images/player/${color}/sub-${color}.png`);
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

const apply3DTransform = (shape, layerIndex = 0, pieceType = 'default', color = '') => {
    // Apply transformations based on piece type
    
    if (pieceType === 'disc' || pieceType === 'submarine' || pieceType === 'impact') {
        // Use 30 degree rotation for flat pieces
        const rotationDegrees = 30;
        const rotationRadians = (rotationDegrees * Math.PI) / 180;
        
        // Simulate X-axis rotation by scaling Y (height compression)
        const yScale = Math.cos(rotationRadians);
        shape.scaleY(yScale);
        
        // As rotation increases, show more thickness by increasing the visible edge
        // The more rotated, the more we see the "side" of the piece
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
    } else if (pieceType === 'cube') {
        // Use 45 degree rotation for cubes to show more thickness
        const rotationDegrees = 45;
        const rotationRadians = (rotationDegrees * Math.PI) / 180;
        
        // Simulate X-axis rotation by scaling Y (height compression)
        const yScale = Math.cos(rotationRadians);
        shape.scaleY(yScale);
        
        // As rotation increases, show more thickness by increasing the visible edge
        // The more rotated, the more we see the "side" of the piece
        const thicknessVisibility = Math.sin(rotationRadians) * 1.0; // More thickness visibility for cubes
        
        // Use consistent 3.5x layer offset for all cube colors
        const cubeOffsetMultiplier = 3.5;
        
        // Offset the Y position to simulate seeing the thickness/edge with consistent offset for cubes
        const thicknessOffset = layerIndex * (LAYER_OFFSET * cubeOffsetMultiplier) * (1 + thicknessVisibility);
        shape.y(shape.y() + thicknessOffset * 0.6);
        
        // Slightly darken non-top layers as rotation increases (simulating edge/side view)
        if (layerIndex > 0) {
            const edgeDarkening = thicknessVisibility * 0.15; // More darkening for cube edges
            if (shape.opacity) {
                shape.opacity(shape.opacity() * (1 - edgeDarkening));
            }
        }
        
        // Add slight shadow offset to simulate the tilted perspective
        if (shape.shadowOffsetY) {
            shape.shadowOffsetY(shape.shadowOffsetY() + layerIndex + rotationDegrees * 0.2);
        }
    }
    
    return shape;
};

const createAllPieces = () => {
    pieces = [];
    totalPieces.value = 0;

    // Create player discs (4 colors)
    PLAYER_COLORS.forEach((color, index) => {
        const disc = createStackedDisc(
            PIECE_POSITIONS.discs.x + (index * 120),
            PIECE_POSITIONS.discs.y,
            color
        );
        pieces.push(disc);
        layer.add(disc);
        totalPieces.value++;
    });

    // Create submarines (4 colors)
    PLAYER_COLORS.forEach((color, index) => {
        const submarine = createStackedSubmarine(
            PIECE_POSITIONS.submarines.x + (index * 120),
            PIECE_POSITIONS.submarines.y,
            color
        );
        pieces.push(submarine);
        layer.add(submarine);
        totalPieces.value++;
    });

    // Create impact tokens (4 colors)
    PLAYER_COLORS.forEach((color, index) => {
        const impact = createStackedImpact(
            PIECE_POSITIONS.impacts.x + (index * 120),
            PIECE_POSITIONS.impacts.y,
            color
        );
        pieces.push(impact);
        layer.add(impact);
        totalPieces.value++;
    });

    // Create cubes (4 colors)
    PLAYER_COLORS.forEach((color, index) => {
        const cube = createStackedCube(
            PIECE_POSITIONS.cubes.x + (index * 80),
            PIECE_POSITIONS.cubes.y,
            color
        );
        pieces.push(cube);
        layer.add(cube);
        totalPieces.value++;
    });
};

const createStackedDisc = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: true
    });

    // Create multiple layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const disc = new Konva.Image({
            x: -DISC_SIZE / 2,
            y: -DISC_SIZE / 2 + (i * LAYER_OFFSET),
            width: DISC_SIZE,
            height: DISC_SIZE,
            image: gameImages[`disc_${color}`],
            opacity: isTopLayer ? 1.0 : 0.9 - (i * 0.05), // Much more solid layers
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? 2 : 1, // Minimal blur for crisp edges
            shadowOpacity: isTopLayer ? 0.4 : 0.3, // Stronger shadows
            shadowOffsetX: isTopLayer ? 1 : 1,
            shadowOffsetY: isTopLayer ? 1 : 1,
        });

        // Apply 3D transformation
        apply3DTransform(disc, i, 'disc', color);

        // Add second shadow for top layer (thinner shadow with smaller blur)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: -DISC_SIZE / 2,
                y: -DISC_SIZE / 2 + (i * LAYER_OFFSET),
                width: DISC_SIZE,
                height: DISC_SIZE,
                image: gameImages[`disc_${color}`],
                opacity: 0, // Invisible image, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: 1, // Thinner shadow
                shadowOpacity: 0.6, // Stronger opacity for definition
                shadowOffsetX: 0.5,
                shadowOffsetY: 0.5,
            });
            
            apply3DTransform(secondShadow, i, 'disc', color);
            group.add(secondShadow);
        }

        // Only top layer gets the actual image, others get purple tint for depth
        if (!isTopLayer) {
            disc.filters([Konva.Filters.RGBA]);
            disc.red(138);
            disc.green(92);  
            disc.blue(246);
            disc.alpha(0.8);
        }

        group.add(disc);
    }

    // Add piece metadata
    group.pieceData = {
        type: 'disc',
        color: color,
        originalPosition: { x, y }
    };

    addPieceInteractions(group);
    return group;
};

const createStackedSubmarine = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: true
    });

    // Create multiple layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const sub = new Konva.Image({
            x: -SUB_WIDTH / 2,
            y: -SUB_HEIGHT / 2 + (i * LAYER_OFFSET),
            width: SUB_WIDTH,
            height: SUB_HEIGHT,
            image: gameImages[`sub_${color}`],
            opacity: isTopLayer ? 1.0 : 0.85, // Much more solid like discs
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? 2 : 1, // Minimal blur for crisp edges
            shadowOpacity: isTopLayer ? 0.4 : 0.3, // Stronger shadows
            shadowOffsetX: isTopLayer ? 1 : 1,
            shadowOffsetY: isTopLayer ? 1 : 1,
        });

        // Apply 3D transformation
        apply3DTransform(sub, i, 'submarine', color);

        // Add second shadow for top layer (thinner shadow with smaller blur)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: -SUB_WIDTH / 2,
                y: -SUB_HEIGHT / 2 + (i * LAYER_OFFSET),
                width: SUB_WIDTH,
                height: SUB_HEIGHT,
                image: gameImages[`sub_${color}`],
                opacity: 0, // Invisible image, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: 1, // Thinner shadow
                shadowOpacity: 0.6, // Stronger opacity for definition
                shadowOffsetX: 0.5,
                shadowOffsetY: 0.5,
            });
            
            apply3DTransform(secondShadow, i, 'submarine', color);
            group.add(secondShadow);
        }

        // Apply color tint to non-top layers
        if (!isTopLayer) {
            sub.filters([Konva.Filters.RGBA]);
            sub.red(138);
            sub.green(92);  
            sub.blue(246);
            sub.alpha(0.85); // More solid
        }

        group.add(sub);
    }

    group.pieceData = {
        type: 'submarine',
        color: color,
        originalPosition: { x, y }
    };

    addPieceInteractions(group);
    return group;
};

const createStackedImpact = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: true
    });

    // Create multiple layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const impact = new Konva.Image({
            x: -IMPACT_WIDTH / 2,
            y: -IMPACT_HEIGHT / 2 + (i * LAYER_OFFSET),
            width: IMPACT_WIDTH,
            height: IMPACT_HEIGHT,
            image: gameImages[`impact_${color}`],
            opacity: isTopLayer ? 1.0 : 0.85, // Much more solid like discs and submarines
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? 2 : 1, // Minimal blur for crisp edges
            shadowOpacity: isTopLayer ? 0.4 : 0.3, // Stronger shadows
            shadowOffsetX: isTopLayer ? 1 : 1,
            shadowOffsetY: isTopLayer ? 1 : 1,
        });

        // Apply 3D transformation
        apply3DTransform(impact, i, 'impact', color);

        // Add second shadow for top layer (thinner shadow with smaller blur)
        if (isTopLayer) {
            const secondShadow = new Konva.Image({
                x: -IMPACT_WIDTH / 2,
                y: -IMPACT_HEIGHT / 2 + (i * LAYER_OFFSET),
                width: IMPACT_WIDTH,
                height: IMPACT_HEIGHT,
                image: gameImages[`impact_${color}`],
                opacity: 0, // Invisible image, only shadow visible
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: 1, // Thinner shadow
                shadowOpacity: 0.6, // Stronger opacity for definition
                shadowOffsetX: 0.5,
                shadowOffsetY: 0.5,
            });
            
            apply3DTransform(secondShadow, i, 'impact', color);
            group.add(secondShadow);
        }

        // Apply color tint to non-top layers
        if (!isTopLayer) {
            impact.filters([Konva.Filters.RGBA]);
            impact.red(138);
            impact.green(92);  
            impact.blue(246);
            impact.alpha(0.85); // More solid to match others
        }

        group.add(impact);
    }

    group.pieceData = {
        type: 'impact',
        color: color,
        originalPosition: { x, y }
    };

    addPieceInteractions(group);
    return group;
};

const createStackedCube = (x, y, color) => {
    const group = new Konva.Group({
        x: x,
        y: y,
        draggable: true
    });

    // Color mapping
    const colorMap = {
        purple: '#8b5cf6',
        red: '#ef4444',
        white: '#f8fafc',
        yellow: '#eab308'
    };

    // Create multiple layers for 3D effect
    for (let i = STACK_LAYERS - 1; i >= 0; i--) {
        const isTopLayer = i === 0;
        
        const cube = new Konva.Rect({
            x: -CUBE_SIZE / 2,
            y: -CUBE_SIZE / 2 + (i * LAYER_OFFSET),
            width: CUBE_SIZE,
            height: CUBE_SIZE,
            fill: colorMap[color],
            opacity: isTopLayer ? 1.0 : 0.85, // Much more solid like other pieces
            cornerRadius: 4,
            shadowColor: isTopLayer ? getDarkerShadowColor(color) : 'black',
            shadowBlur: isTopLayer ? 2 : 1, // Minimal blur for crisp edges
            shadowOpacity: isTopLayer ? 0.4 : 0.3, // Stronger shadows
            shadowOffsetX: isTopLayer ? 1 : 1,
            shadowOffsetY: isTopLayer ? 1 : 1,
        });

        // Apply 3D transformation
        apply3DTransform(cube, i, 'cube', color);

        // Add second shadow for top layer (thinner shadow with smaller blur)
        if (isTopLayer) {
            const secondShadow = new Konva.Rect({
                x: -CUBE_SIZE / 2,
                y: -CUBE_SIZE / 2 + (i * LAYER_OFFSET),
                width: CUBE_SIZE,
                height: CUBE_SIZE,
                fill: colorMap[color],
                opacity: 0, // Invisible shape, only shadow visible
                cornerRadius: 4,
                shadowColor: getDarkerShadowColor(color),
                shadowBlur: 1, // Thinner shadow
                shadowOpacity: 0.6, // Stronger opacity for definition
                shadowOffsetX: 0.5,
                shadowOffsetY: 0.5,
            });
            
            apply3DTransform(secondShadow, i, 'cube', color);
            group.add(secondShadow);
        }

        group.add(cube);
    }

    group.pieceData = {
        type: 'cube',
        color: color,
        originalPosition: { x, y }
    };

    addPieceInteractions(group);
    return group;
};

const addPieceInteractions = (piece) => {
    // Hover effects
    piece.on('mouseenter', () => {
        stage.container().style.cursor = 'pointer';
        piece.to({
            scaleX: 1.1,
            scaleY: 1.1,
            duration: 0.1
        });
        layer.draw();
    });

    piece.on('mouseleave', () => {
        stage.container().style.cursor = 'default';
        piece.to({
            scaleX: 1,
            scaleY: 1,
            duration: 0.1
        });
        layer.draw();
    });

    // Drag events
    piece.on('dragstart', () => {
        selectedPiece.value = `${piece.pieceData.color} ${piece.pieceData.type}`;
        piece.moveToTop();
    });

    piece.on('dragend', () => {
        selectedPiece.value = null;
        layer.draw();
    });
};

const setupEventListeners = () => {
    stage.on('mousemove', () => {
        const pos = stage.getPointerPosition();
        if (pos) {
            mousePos.value = { x: Math.round(pos.x), y: Math.round(pos.y) };
        }
    });
};

const startAnimations = () => {
    let time = 0;
    
    const animate = () => {
        if (!animationsEnabled.value) return;
        
        time += 0.01;
        
        // Subtle floating animation for all pieces
        pieces.forEach((piece, index) => {
            if (!piece.isDragging()) {
                const originalY = piece.pieceData.originalPosition.y;
                const float = Math.sin(time + index * 0.5) * 2;
                piece.y(originalY + float);
            }
        });
        
        layer.draw();
        animationFrame = requestAnimationFrame(animate);
    };
    
    animate();
};

const stopAnimations = () => {
    if (animationFrame) {
        cancelAnimationFrame(animationFrame);
        animationFrame = null;
    }
};

const toggleAnimations = () => {
    animationsEnabled.value = !animationsEnabled.value;
    if (animationsEnabled.value) {
        startAnimations();
    } else {
        stopAnimations();
        // Return pieces to original Y positions
        pieces.forEach(piece => {
            piece.y(piece.pieceData.originalPosition.y);
        });
        layer.draw();
    }
};

const resetPieces = () => {
    pieces.forEach(piece => {
        piece.to({
            x: piece.pieceData.originalPosition.x,
            y: piece.pieceData.originalPosition.y,
            scaleX: 1,
            scaleY: 1,
            duration: 0.5,
            easing: Konva.Easings.EaseOut
        });
    });
    layer.draw();
};

const toggleDebugInfo = () => {
    showDebugInfo.value = !showDebugInfo.value;
};

onMounted(() => {
    initKonva();
});

onUnmounted(() => {
    stopAnimations();
    if (stage) {
        stage.destroy();
    }
});
</script>

<style scoped>
/* Minimal styles - Konva handles the visuals */
</style>