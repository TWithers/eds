<template>
    <Head title="Debug: Main Canvas" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Main Canvas
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Konva.js Ocean Board Canvas</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                5x5 grid of ocean tiles with zoom/pan functionality. Use mouse wheel to zoom, drag to pan, double-click a card to zoom to it, double-click when zoomed in to zoom out.
                            </p>
                        </div>
                        
                        <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                            <div ref="canvasContainer" class="w-full h-[600px] bg-blue-50 dark:bg-blue-900/20"></div>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Controls:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Mouse wheel: Zoom in/out</li>
                                <li>Drag: Pan the canvas</li>
                                <li>Double-click card: Zoom to specific card</li>
                                <li>Double-click background: Zoom out to full view</li>
                                <li>Pinch: Zoom (on touch devices)</li>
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

let stage = null;
let layer = null;

// Ocean tile configuration
const GRID_SIZE = 5;
const TILE_PADDING = 10;
let TILE_WIDTH = 200;  // Will be updated based on actual image dimensions
let TILE_HEIGHT = 140; // Will be updated based on actual image dimensions

// Get random ocean tiles for each zone (5 tiles per zone)
const getRandomOceanTiles = () => {
    const tiles = [];
    const zonesConfig = [
        { zone: 1, count: 8 },
        { zone: 2, count: 9 },
        { zone: 3, count: 7 },
        { zone: 4, count: 6 },
        { zone: 5, count: 7 }
    ];
    
    zonesConfig.forEach(({ zone, count }) => {
        // Get 5 random tiles from this zone
        const zoneTiles = [];
        for (let i = 0; i < 5; i++) {
            const randomBoard = Math.floor(Math.random() * count) + 1;
            zoneTiles.push(`/images/ocean-boards/zone-${zone}/zone-${zone}-board-${randomBoard}.jpg`);
        }
        tiles.push(...zoneTiles);
    });
    
    return tiles;
};

const initializeCanvas = () => {
    if (!canvasContainer.value) return;
    
    const containerWidth = canvasContainer.value.offsetWidth;
    const containerHeight = canvasContainer.value.offsetHeight;
    
    // Create stage
    stage = new Konva.Stage({
        container: canvasContainer.value,
        width: containerWidth,
        height: containerHeight,
    });
    
    // Create layer
    layer = new Konva.Layer();
    stage.add(layer);
    
    // Load and display ocean tiles
    loadOceanTiles();
    
    // Set up zoom and pan
    setupZoomAndPan();
};

const loadOceanTiles = () => {
    const oceanTiles = getRandomOceanTiles();
    let loadedImages = 0;
    const totalImages = oceanTiles.length;
    
    // Load first image to determine dimensions for all tiles
    const firstImage = new Image();
    firstImage.onload = () => {
        // Update tile dimensions based on actual image
        TILE_WIDTH = firstImage.naturalWidth;
        TILE_HEIGHT = firstImage.naturalHeight;
        
        // Calculate scale to make tiles a reasonable size (max 200px wide)
        const scale = Math.min(200 / TILE_WIDTH, 150 / TILE_HEIGHT);
        TILE_WIDTH = TILE_WIDTH * scale;
        TILE_HEIGHT = TILE_HEIGHT * scale;
        
        // Now load all images with consistent dimensions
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
                });
                
                // Add double-click to zoom to this card
                konvaImage.on('dblclick', () => {
                    zoomToCard(konvaImage);
                });
                
                // Add hover effect for better UX
                konvaImage.on('mouseenter', () => {
                    konvaImage.strokeWidth(2);
                    konvaImage.stroke('#60a5fa');
                    layer.batchDraw();
                    document.body.style.cursor = 'pointer';
                });
                
                konvaImage.on('mouseleave', () => {
                    konvaImage.strokeWidth(1);
                    konvaImage.stroke('#e2e8f0');
                    layer.batchDraw();
                    document.body.style.cursor = 'default';
                });
                
                layer.add(konvaImage);
                loadedImages++;
                
                // Redraw layer when all images are loaded
                if (loadedImages === totalImages) {
                    layer.batchDraw();
                    centerCanvas();
                }
            };
            imageObj.src = tileSrc;
        });
    };
    firstImage.src = oceanTiles[0];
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
        layer.batchDraw();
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