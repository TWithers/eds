<template>
    <div class="w-full h-full">
        <div ref="canvasContainer" class="w-full h-full overflow-hidden"></div>
    </div>
</template>

<script setup lang="ts">
import { onMounted, ref, onUnmounted } from 'vue';
import Konva from 'konva';
import type { OceanBoard } from '@/types/OceanBoard';

interface Props {
    oceanBoards: OceanBoard[];
}

const props = defineProps<Props>();

const canvasContainer = ref<HTMLElement | null>(null);

let stage: Konva.Stage | null = null;
let gridLayer: Konva.Layer | null = null;
let boardLayer: Konva.Layer | null = null;
let piecesLayer: Konva.Layer | null = null;
let animationLayer: Konva.Layer | null = null;

// Canvas dimensions
const CANVAS_WIDTH = 1200;
const CANVAS_HEIGHT = 600;

// Ocean board configuration
const TILE_PADDING = 10;
let TILE_WIDTH = 200;
let TILE_HEIGHT = 140;
let BOARD_SCALE_FACTOR = 1;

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
    gridLayer = new Konva.Layer(); // Grid lines
    boardLayer = new Konva.Layer(); // Ocean boards
    piecesLayer = new Konva.Layer(); // Static game pieces
    animationLayer = new Konva.Layer(); // Animation layer

    stage.add(gridLayer);
    stage.add(boardLayer);
    stage.add(piecesLayer);
    stage.add(animationLayer);

    // Load and display ocean boards
    loadOceanBoards();

    // Create grid system
    createGridSystem();

    // Set up zoom and pan functionality
    setupZoomAndPan();
};

const loadOceanBoards = () => {
    console.log('Loading ocean boards:', JSON.stringify(props.oceanBoards));

    if (!props.oceanBoards?.length) {
        console.warn('No ocean boards to load');
        return;
    }

    let loadedImages = 0;
    const totalImages = props.oceanBoards.length;

    // Load first image to determine dimensions
    const firstBoard = props.oceanBoards[0];
    console.log('First board structure:', JSON.stringify(firstBoard));

    // Check if default_board exists and has image_path
    if (!firstBoard.default_board?.image_path) {
        console.error('Ocean board missing default_board.image_path:', JSON.stringify(firstBoard));
        return;
    }

    const firstImageSrc = firstBoard.default_board.image_path;
    const firstImage = new Image();

    firstImage.onload = () => {
        const originalWidth = firstImage.naturalWidth;
        const originalHeight = firstImage.naturalHeight;

        // Calculate scale for reasonable size
        BOARD_SCALE_FACTOR = Math.min(200 / originalWidth, 140 / originalHeight);
        TILE_WIDTH = originalWidth * BOARD_SCALE_FACTOR;
        TILE_HEIGHT = originalHeight * BOARD_SCALE_FACTOR;

        // Load all board images
        props.oceanBoards.forEach((oceanBoard, index) => {
            // Check if this board has the required data
            if (!oceanBoard.default_board?.image_path) {
                console.error(`Ocean board at index ${index} missing default_board.image_path:`, oceanBoard);
                return;
            }

            const imageObj = new Image();
            imageObj.onload = () => {
                // Use the board's actual column and depth for positioning
                const col = oceanBoard.column - 1; // Convert to 0-based
                const row = oceanBoard.depth - 1; // Convert to 0-based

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
                    stroke: oceanBoard.is_mission_launch_zone ? '#f59e0b' : '#e2e8f0', // Gold border for launch zone
                    strokeWidth: oceanBoard.is_mission_launch_zone ? 3 : 1,
                    id: `ocean-board-${oceanBoard.id}`
                });

                // Add double-click to zoom to this board
                konvaImage.on('dblclick', () => {
                    zoomToBoard(konvaImage);
                });

                // Add hover effect
                konvaImage.on('mouseenter', () => {
                    konvaImage.strokeWidth(oceanBoard.is_mission_launch_zone ? 4 : 2);
                    konvaImage.stroke(oceanBoard.is_mission_launch_zone ? '#d97706' : '#60a5fa');
                    boardLayer?.batchDraw();
                    if (document.body) document.body.style.cursor = 'pointer';
                });

                konvaImage.on('mouseleave', () => {
                    konvaImage.strokeWidth(oceanBoard.is_mission_launch_zone ? 3 : 1);
                    konvaImage.stroke(oceanBoard.is_mission_launch_zone ? '#f59e0b' : '#e2e8f0');
                    boardLayer?.batchDraw();
                    if (document.body) document.body.style.cursor = 'default';
                });

                boardLayer?.add(konvaImage);
                loadedImages++;

                if (loadedImages === totalImages) {
                    boardLayer?.batchDraw();
                    centerCanvas();
                }
            };
            imageObj.src = oceanBoard.default_board.image_path;
        });
    };
    firstImage.src = firstImageSrc;
};

const createGridSystem = () => {
    if (!gridLayer) return;
    
    // Clear any existing grid
    gridLayer.destroyChildren();
    
    // Create 5x5 grid (columns A-E, depths 1-5)
    const GRID_COLS = 5;
    const GRID_ROWS = 5;
    
    // Calculate grid bounds based on ocean boards
    const minCol = Math.min(...props.oceanBoards.map(b => b.column - 1));
    const maxCol = Math.max(...props.oceanBoards.map(b => b.column - 1));
    const minRow = Math.min(...props.oceanBoards.map(b => b.depth - 1));
    const maxRow = Math.max(...props.oceanBoards.map(b => b.depth - 1));
    
    // Extend to full 5x5 grid
    const startCol = 0;
    const endCol = GRID_COLS - 1;
    const startRow = 0;
    const endRow = GRID_ROWS - 1;
    
    // Grid styling
    const gridColor = 'rgba(255, 255, 255, 0.2)';
    const gridStroke = 1;
    const gridDash = [5, 5];
    
    // Draw vertical grid lines (columns)
    for (let col = startCol; col <= endCol + 1; col++) {
        const x = col * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING / 2;
        
        const line = new Konva.Line({
            points: [
                x, 
                startRow * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING / 2,
                x, 
                (endRow + 1) * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING / 2
            ],
            stroke: gridColor,
            strokeWidth: gridStroke,
            dash: gridDash,
            opacity: 0.5,
        });
        
        gridLayer.add(line);
    }
    
    // Draw horizontal grid lines (depths/rows)
    for (let row = startRow; row <= endRow + 1; row++) {
        const y = row * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING / 2;
        
        const line = new Konva.Line({
            points: [
                startCol * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING / 2,
                y,
                (endCol + 1) * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING / 2,
                y
            ],
            stroke: gridColor,
            strokeWidth: gridStroke,
            dash: gridDash,
            opacity: 0.5,
        });
        
        gridLayer.add(line);
    }
    
    // Add column labels (A, B, C, D, E) at the top
    const columnLabels = ['A', 'B', 'C', 'D', 'E'];
    for (let col = 0; col < GRID_COLS; col++) {
        const x = col * (TILE_WIDTH + TILE_PADDING) + TILE_WIDTH / 2;
        const y = startRow * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING * 2;
        
        const label = new Konva.Text({
            x: x,
            y: y,
            text: columnLabels[col],
            fontSize: 16,
            fontFamily: 'Arial',
            fill: 'rgba(255, 255, 255, 0.7)',
            align: 'center',
            offsetX: 8, // Center the text
            offsetY: 8,
        });
        
        gridLayer.add(label);
    }
    
    // Add zone images (1, 2, 3, 4, 5) on the left side
    for (let row = 0; row < GRID_ROWS; row++) {
        const depth = row + 1;
        const zoneImageSrc = `/images/zone-${depth}.jpg`;
        
        // Position zone image to the left of the grid with extra spacing
        const zoneSpacing = 20; // Additional spacing between zone images and grid
        const x = startCol * (TILE_WIDTH + TILE_PADDING) - TILE_WIDTH - TILE_PADDING - zoneSpacing;
        const y = row * (TILE_HEIGHT + TILE_PADDING);
        
        // Load zone image
        const zoneImageObj = new Image();
        zoneImageObj.onload = () => {
            const zoneImage = new Konva.Image({
                x: x,
                y: y,
                image: zoneImageObj,
                width: TILE_WIDTH,
                height: TILE_HEIGHT,
                cornerRadius: 8,
                shadowColor: 'rgba(0, 0, 0, 0.3)',
                shadowBlur: 6,
                shadowOffset: { x: 2, y: 2 },
                stroke: 'rgba(255, 255, 255, 0.3)',
                strokeWidth: 1,
                opacity: 0.9,
            });
            
            // Add hover effect
            zoneImage.on('mouseenter', () => {
                zoneImage.strokeWidth(2);
                zoneImage.stroke('#60a5fa');
                zoneImage.opacity(1);
                gridLayer?.batchDraw();
                if (document.body) document.body.style.cursor = 'pointer';
            });
            
            zoneImage.on('mouseleave', () => {
                zoneImage.strokeWidth(1);
                zoneImage.stroke('rgba(255, 255, 255, 0.3)');
                zoneImage.opacity(0.9);
                gridLayer?.batchDraw();
                if (document.body) document.body.style.cursor = 'default';
            });
            
            gridLayer.add(zoneImage);
            gridLayer.batchDraw();
        };
        zoneImageObj.src = zoneImageSrc;
    }
    
    gridLayer.batchDraw();
};

const centerCanvas = (animate = false) => {
    if (!stage) return;

    // Calculate full 5x5 grid dimensions for positioning
    const FULL_GRID_COLS = 5;
    const FULL_GRID_ROWS = 5;
    const fullGridWidth = FULL_GRID_COLS * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const fullGridHeight = FULL_GRID_ROWS * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;

    // Center the grid in the stage
    const stageWidth = stage.width();
    const stageHeight = stage.height();

    // Position grid at top of canvas, centered on column C (index 2)
    // Column C is at position: 2 * (TILE_WIDTH + TILE_PADDING) + TILE_WIDTH / 2
    const columnCCenterX = 2 * (TILE_WIDTH + TILE_PADDING) + TILE_WIDTH / 2;
    const offsetX = (stageWidth / 2) - columnCCenterX;
    const offsetY = 50; // 50px from top of canvas

    // Set initial scale to fit the entire grid at full width
    const scaleX = stageWidth / fullGridWidth;
    const scaleY = (stageHeight * 0.9) / fullGridHeight; // Keep some vertical padding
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
        boardLayer?.batchDraw();
    }
};

const setupZoomAndPan = () => {
    if (!stage) return;

    // Calculate full 5x5 grid dimensions for zoom limits
    const FULL_GRID_COLS = 5;
    const FULL_GRID_ROWS = 5;
    const fullGridWidth = FULL_GRID_COLS * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const fullGridHeight = FULL_GRID_ROWS * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
    const stageWidth = stage.width();
    const stageHeight = stage.height();

    // Min scale: fit entire grid at full width
    const minScaleX = stageWidth / fullGridWidth;
    const minScaleY = (stageHeight * 0.9) / fullGridHeight; // Keep some vertical padding
    const minScale = Math.min(minScaleX, minScaleY, 1);

    // Max scale: single board fills most of the screen
    const maxScaleX = (stageWidth * 0.8) / TILE_WIDTH;
    const maxScaleY = (stageHeight * 0.8) / TILE_HEIGHT;
    const maxScale = Math.min(maxScaleX, maxScaleY);

    // Mouse wheel zoom
    stage.on('wheel', (e) => {
        e.evt.preventDefault();

        const oldScale = stage!.scaleX();
        const pointer = stage!.getPointerPosition();
        if (!pointer) return;

        const mousePointTo = {
            x: (pointer.x - stage!.x()) / oldScale,
            y: (pointer.y - stage!.y()) / oldScale,
        };

        const direction = e.evt.deltaY > 0 ? -1 : 1;
        const factor = 1.1;
        const newScale = direction > 0 ? oldScale * factor : oldScale / factor;

        // Clamp scale within limits
        const clampedScale = Math.max(minScale, Math.min(maxScale, newScale));

        stage!.scale({ x: clampedScale, y: clampedScale });

        const newPos = {
            x: pointer.x - mousePointTo.x * clampedScale,
            y: pointer.y - mousePointTo.y * clampedScale,
        };

        stage!.position(newPos);
    });

    // Drag to pan
    stage.draggable(true);

    // Double-click on canvas background to zoom out
    stage.on('dblclick', (e) => {
        // Only zoom out if we didn't click on an image
        if (e.target === stage) {
            centerCanvas(true);
        }
    });
};

const zoomToBoard = (boardImage: Konva.Image) => {
    if (!stage) return;

    const stageWidth = stage.width();
    const stageHeight = stage.height();
    const currentScale = stage.scaleX();

    // Calculate the initial zoom scale (fit entire grid)
    const FULL_GRID_COLS = 5;
    const FULL_GRID_ROWS = 5;
    const fullGridWidth = FULL_GRID_COLS * (TILE_WIDTH + TILE_PADDING) - TILE_PADDING;
    const fullGridHeight = FULL_GRID_ROWS * (TILE_HEIGHT + TILE_PADDING) - TILE_PADDING;
    const initialScaleX = stageWidth / fullGridWidth;
    const initialScaleY = (stageHeight * 0.9) / fullGridHeight; // Keep some vertical padding
    const initialScale = Math.min(initialScaleX, initialScaleY, 1);

    // Check if we're already zoomed in
    const isZoomedIn = currentScale > initialScale * 1.5;

    if (isZoomedIn) {
        // Zoom out to show full grid
        centerCanvas(true);
    } else {
        // Zoom in to the specific board
        const targetScaleX = (stageWidth * 0.8) / TILE_WIDTH;
        const targetScaleY = (stageHeight * 0.8) / TILE_HEIGHT;
        const targetScale = Math.min(targetScaleX, targetScaleY);

        // Get board center position
        const boardCenterX = boardImage.x() + TILE_WIDTH / 2;
        const boardCenterY = boardImage.y() + TILE_HEIGHT / 2;

        // Calculate new stage position to center the board
        const newStageX = stageWidth / 2 - boardCenterX * targetScale;
        const newStageY = stageHeight / 2 - boardCenterY * targetScale;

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
    console.log('OceanBoard component mounted with:', props.oceanBoards);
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
