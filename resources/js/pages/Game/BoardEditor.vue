<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

// Access page props for flash messages
const page = usePage();

// State management
const selectedZone = ref<number>(1);
const selectedBoardId = ref<number | null>(null);
const selectedBoard = ref<any | null>(null);
const zoneData = ref<any>(null);
const loading = ref(false);
const saving = ref(false);
const saveStatus = ref<string>('');

// Editing states
const editingMode = ref<'info' | 'features' | 'coordinates'>('info');
const selectedFeatureIndex = ref<number | null>(null);
const selectedCoordinateIndex = ref<number | null>(null);
// Removing unused coordinateMode ref
const hoveredFeatureIndex = ref<number | null>(null);

// Canvas state
const boardCanvas = ref<HTMLCanvasElement | null>(null);
const canvasContext = ref<CanvasRenderingContext2D | null>(null);
const boardImage = ref<HTMLImageElement | null>(null);
const imageLoaded = ref(false);
const canvasScale = ref(1);

// Board editor form data
const boardForm = ref<any>({
    id: null,
    zone: 1,
    name: '',
    board_type: 'standard',
    discovery_bonus: [],
    arrival_bonus: [],
    features: [],
    links: [],
    sonar_groups: [],
    image_path: '',
});

// Load zone data
const loadZoneData = async (zone: number) => {
    loading.value = true;
    try {
        const response = await fetch(`/api/zone-data/${zone}`);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        zoneData.value = await response.json();
    } catch (error) {
        console.error('Error loading zone data:', error);
        zoneData.value = null;
    } finally {
        loading.value = false;
    }
};

// Load board data into form
const loadBoard = (board: any) => {
    selectedBoard.value = board;
    boardForm.value = JSON.parse(JSON.stringify(board)); // Deep copy

    // Ensure required properties exist
    if (!boardForm.value.discovery_bonus) boardForm.value.discovery_bonus = [];
    if (!boardForm.value.arrival_bonus) boardForm.value.arrival_bonus = [];
    if (!boardForm.value.features) boardForm.value.features = [];
    if (!boardForm.value.links) boardForm.value.links = [];
    if (!boardForm.value.sonar_groups) boardForm.value.sonar_groups = [];

    // Ensure zone matches selected zone
    boardForm.value.zone = selectedZone.value;
};

// Save board changes
const saveBoard = async () => {
    if (!selectedBoard.value) return;

    saving.value = true;
    saveStatus.value = '';

    try {
        // Create a copy of the board data for saving
        const boardDataForSave = JSON.parse(JSON.stringify(boardForm.value));

        // Use Inertia router with preserveState and preserveScroll to prevent full page reload
        router.post(
            '/game/board-editor/save',
            {
                zone: selectedZone.value,
                boardData: boardDataForSave,
            },
            {
                preserveState: true,
                preserveScroll: true,
                only: [], // Don't reload any components
                onSuccess: async (page) => {
                    saveStatus.value = 'Saved successfully!';
                    // // Check the response for success message
                    // if (page.props.flash?.success) {
                    //     saveStatus.value = page.props.flash.success;
                    // } else {
                    //     saveStatus.value = 'Saved successfully!';
                    // }
                    // Reload zone data to reflect changes
                    // await loadZoneData(selectedZone.value);
                },
                onError: (errors) => {
                    console.error('Save failed:', errors);
                    if (errors.error) {
                        saveStatus.value = errors.error;
                    } else {
                        saveStatus.value = 'Failed to save';
                    }
                },
            },
        );
    } catch (error) {
        console.error('Save error:', error);
        saveStatus.value = 'Error saving - network issue';
    } finally {
        saving.value = false;
        setTimeout(() => (saveStatus.value = ''), 3000);
    }
};

// Radius is fixed at 90px for visual editing - not stored in JSON

// Add feature
const addFeature = () => {
    const newFeature: any = {
        id: boardForm.value.features.length + 1,
        type: 'journal',
        coordinates: { x: 100, y: 100 },
        research: 0,
        journal_type: null,
        bonus: [],
        sonar_draw: null,
    };

    // Add type-specific properties
    if (newFeature.type === 'journal') {
        newFeature.journal_type = 'yellow_circle';
    } else if (newFeature.type === 'conserve') {
        newFeature.research = 1;
        newFeature.bonus = ['reputation'];
    } else if (newFeature.type === 'sonar') {
        newFeature.sonar_draw = [1, 2];
    } else if (newFeature.type === 'dive') {
        newFeature.tokens = 1;
    }

    boardForm.value.features.push(newFeature);
};

// Remove feature
const removeFeature = (index: number) => {
    boardForm.value.features.splice(index, 1);
    // Update ids
    boardForm.value.features.forEach((feature: any, idx: number) => {
        feature.id = idx + 1;
    });
};

// Update sonar draw field - parse string to array if possible
const updateSonarDraw = (feature: any, value: string) => {
    if (!value.trim()) {
        feature.sonar_draw = null;
        return;
    }

    try {
        // Try to parse as JSON array
        const parsed = JSON.parse(value);
        if (Array.isArray(parsed)) {
            feature.sonar_draw = parsed;
        } else {
            feature.sonar_draw = value;
        }
    } catch (e) {
        // If parsing fails, store as string
        feature.sonar_draw = value;
    }
};

// clampCoordinates function removed as it's not currently used

// Initialize canvas and load image
const initializeCanvas = async () => {
    if (!boardCanvas.value || !selectedBoard.value) return;

    const canvas = boardCanvas.value;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    canvasContext.value = ctx;

    // Load the board image
    const image = new Image();
    image.onload = () => {
        boardImage.value = image;
        imageLoaded.value = true;
        resizeCanvas();
        drawCanvas();
    };
    image.src = selectedBoard.value.image_path;
};

// Resize canvas to maintain image quality and proper scaling
const resizeCanvas = () => {
    if (!boardCanvas.value || !boardImage.value) return;

    const canvas = boardCanvas.value;
    const container = canvas.parentElement;
    if (!container) return;

    const containerWidth = container.clientWidth;
    const imageWidth = boardImage.value.width;
    const imageHeight = boardImage.value.height;
    const imageAspectRatio = imageWidth / imageHeight;

    // Calculate display size to fit container while maintaining aspect ratio
    // Always fit to container width for consistency
    const displayWidth = containerWidth;
    const displayHeight = containerWidth / imageAspectRatio;

    // Set canvas internal dimensions to match image for crisp rendering
    canvas.width = imageWidth;
    canvas.height = imageHeight;

    // Set canvas display size via CSS
    canvas.style.width = `${displayWidth}px`;
    canvas.style.height = `${displayHeight}px`;

    // Calculate scale factor for coordinate conversion (display to internal)
    canvasScale.value = displayWidth / imageWidth;

    console.log(`Canvas sized: internal=${imageWidth}x${imageHeight}, display=${displayWidth}x${displayHeight}, scale=${canvasScale.value}`);
};

// Draw the canvas with image and coordinate markers
const drawCanvas = () => {
    if (!canvasContext.value || !boardImage.value || !imageLoaded.value) return;

    const ctx = canvasContext.value;
    const canvas = boardCanvas.value!;

    // Clear canvas
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Draw the board image at full resolution (1:1 pixel mapping)
    ctx.drawImage(boardImage.value, 0, 0, boardImage.value.width, boardImage.value.height);

    // Draw coordinate markers
    drawCoordinateMarkers();

    // Draw link lines
    drawLinkLines();
};

// Draw coordinate markers as circles on canvas
const drawCoordinateMarkers = () => {
    if (!canvasContext.value || !boardForm.value.features) return;

    // Draw feature coordinates
    boardForm.value.features.forEach((feature: any, featureIndex: number) => {
        if (!feature.coordinates) return;

        if (Array.isArray(feature.coordinates)) {
            // Handle array coordinates (sonar tracks)
            feature.coordinates.forEach((coord: any, coordIndex: number) => {
                if (typeof coord.x === 'number' && typeof coord.y === 'number') {
                    drawCoordinateCircle(
                        coord.x, // Use direct image coordinates
                        coord.y,
                        90, // Force 90px radius
                        featureIndex,
                        coordIndex,
                        `${feature.type[0].toUpperCase()}${feature.id}.${coord.space || coordIndex + 1}`,
                        'feature',
                    );
                }
            });
        } else {
            // Handle single coordinates
            if (typeof feature.coordinates.x === 'number' && typeof feature.coordinates.y === 'number') {
                drawCoordinateCircle(
                    feature.coordinates.x, // Use direct image coordinates
                    feature.coordinates.y,
                    90, // Force 90px radius
                    featureIndex,
                    null,
                    `${feature.type[0].toUpperCase()}${feature.id}`,
                    'feature',
                );
            }
        }
    });

    // Draw dive features
    boardForm.value.features.forEach((feature: any, featureIndex: number) => {
        if (feature.type === 'dive' && feature.coordinates) {
            const coords = feature.coordinates;
            if (typeof coords.x === 'number' && typeof coords.y === 'number') {
                const isSelected = selectedFeatureIndex.value === featureIndex;
                drawDiveTokenCircle(coords.x, coords.y, isSelected, `DT${feature.tokens || 1}`);
            }
        }
    });
};

// Draw a single coordinate circle
const drawCoordinateCircle = (
    x: number,
    y: number,
    radius: number,
    featureIndex: number,
    coordIndex: number | null,
    label: string,
    type: string = 'feature',
) => {
    if (!canvasContext.value) return;

    const ctx = canvasContext.value;

    // Determine circle color based on selection state
    const isSelected = selectedFeatureIndex.value === featureIndex && selectedCoordinateIndex.value === coordIndex;
    const isHovered = hoveredFeatureIndex.value === featureIndex;

    // Draw circle at actual image coordinates
    ctx.beginPath();
    ctx.arc(x, y, radius, 0, 2 * Math.PI);

    if (isSelected) {
        ctx.fillStyle = 'rgba(0, 123, 255, 0.3)';
        ctx.strokeStyle = '#007bff';
        ctx.lineWidth = 3;
    } else if (isHovered) {
        ctx.fillStyle = 'rgba(255, 193, 7, 0.3)';
        ctx.strokeStyle = '#ffc107';
        ctx.lineWidth = 2;
    } else {
        ctx.fillStyle = 'rgba(220, 53, 69, 0.3)';
        ctx.strokeStyle = '#dc3545';
        ctx.lineWidth = 2;
    }

    ctx.fill();
    ctx.stroke();

    // Draw label - size based on canvas scale to maintain readability
    ctx.fillStyle = '#000';
    ctx.font = `${Math.max(8, 14)}px Arial`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(label, x, y);
};

// Draw dive token circle with distinctive styling
const drawDiveTokenCircle = (x: number, y: number, isSelected: boolean, label: string) => {
    if (!canvasContext.value) return;

    const ctx = canvasContext.value;
    const radius = 90;

    // Draw circle at actual image coordinates
    ctx.beginPath();
    ctx.arc(x, y, radius, 0, 2 * Math.PI);

    if (isSelected) {
        ctx.fillStyle = 'rgba(0, 255, 0, 0.4)';
        ctx.strokeStyle = '#00ff00';
        ctx.lineWidth = 4;
    } else {
        ctx.fillStyle = 'rgba(255, 165, 0, 0.4)';
        ctx.strokeStyle = '#ff8c00';
        ctx.lineWidth = 3;
    }

    ctx.fill();
    ctx.stroke();

    // Draw label with different styling for dive tokens
    ctx.fillStyle = '#000';
    ctx.font = `${Math.max(8, 16)}px Arial`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(label, x, y);
};

// Handle canvas click events
const onCanvasClick = (event: MouseEvent) => {
    if (selectedFeatureIndex.value === null) return;

    const canvas = boardCanvas.value!;
    const rect = canvas.getBoundingClientRect();

    // Get click position relative to displayed canvas
    const displayX = event.clientX - rect.left;
    const displayY = event.clientY - rect.top;

    // Convert display coordinates to image coordinates
    const imageX = Math.round(displayX / canvasScale.value);
    const imageY = Math.round(displayY / canvasScale.value);

    console.log(`Click: display=(${displayX}, ${displayY}), image=(${imageX}, ${imageY}), scale=${canvasScale.value}`);
    console.log(`Canvas actual size: ${boardCanvas.value?.width}x${boardCanvas.value?.height}`);
    console.log(`Canvas display size: ${rect.width}x${rect.height}`);

    // Clamp coordinates to image bounds
    const boardWidth = boardImage.value?.width || selectedBoard.value?.dimensions?.width || 1151;
    const boardHeight = boardImage.value?.height || selectedBoard.value?.dimensions?.height || 793;
    
    const x = Math.min(boardWidth, Math.max(0, imageX));
    const y = Math.min(boardHeight, Math.max(0, imageY));

    // Warn if coordinates were clamped
    if (x !== imageX || y !== imageY) {
        console.warn(`Coordinates clamped from (${imageX}, ${imageY}) to (${x}, ${y})`);
    }

    // Handle feature coordinate setting
    const feature = boardForm.value.features[selectedFeatureIndex.value];

    // Handle different coordinate structures
    if (Array.isArray(feature.coordinates)) {
        // For coordinate arrays, use selected coordinate index or add new one
        const coordIndex = selectedCoordinateIndex.value ?? 0;
        if (coordIndex < feature.coordinates.length) {
            feature.coordinates[coordIndex].x = x;
            feature.coordinates[coordIndex].y = y;
        } else {
            // Add new coordinate point
            feature.coordinates.push({
                space: feature.coordinates.length + 1,
                x,
                y,
            });
        }
    } else if (feature.coordinates) {
        // For single coordinate features (including dive)
        feature.coordinates.x = x;
        feature.coordinates.y = y;
    } else {
        // Initialize coordinates if they don't exist
        feature.coordinates = { x, y };
    }

    // Redraw canvas to show the new marker
    drawCanvas();
};

// Handle canvas mouse move for hover effects
const onCanvasMouseMove = (event: MouseEvent) => {
    if (!boardCanvas.value || !boardForm.value.features) return;

    const canvas = boardCanvas.value;
    const rect = canvas.getBoundingClientRect();

    // Get display coordinates and convert to image coordinates
    const displayX = event.clientX - rect.left;
    const displayY = event.clientY - rect.top;
    const imageX = displayX / canvasScale.value;
    const imageY = displayY / canvasScale.value;

    // Check if mouse is over any coordinate marker
    let hoveredFeature = null;

    boardForm.value.features.forEach((feature: any, featureIndex: number) => {
        if (!feature.coordinates) return;

        if (Array.isArray(feature.coordinates)) {
            feature.coordinates.forEach((coord: any) => {
                if (typeof coord.x === 'number' && typeof coord.y === 'number') {
                    const radius = 90; // Force 90px radius

                    const distance = Math.sqrt(Math.pow(imageX - coord.x, 2) + Math.pow(imageY - coord.y, 2));

                    if (distance <= radius) {
                        hoveredFeature = featureIndex;
                    }
                }
            });
        } else {
            if (typeof feature.coordinates.x === 'number' && typeof feature.coordinates.y === 'number') {
                const radius = 90; // Force 90px radius

                const distance = Math.sqrt(Math.pow(imageX - feature.coordinates.x, 2) + Math.pow(imageY - feature.coordinates.y, 2));

                if (distance <= radius) {
                    hoveredFeature = featureIndex;
                }
            }
        }
    });

    if (hoveredFeatureIndex.value !== hoveredFeature) {
        hoveredFeatureIndex.value = hoveredFeature;
        drawCanvas();
    }
};

// Handle canvas mouse leave
const onCanvasMouseLeave = () => {
    if (hoveredFeatureIndex.value !== null) {
        hoveredFeatureIndex.value = null;
        drawCanvas();
    }
};

// Handle window resize to maintain canvas responsiveness
const handleResize = () => {
    if (imageLoaded.value) {
        resizeCanvas();
        drawCanvas();
    }
};

// Helper functions
const hasValidCoordinates = (feature: any) => {
    if (!feature.coordinates) return false;

    if (Array.isArray(feature.coordinates)) {
        // For sonar tracks, check if any coordinate has valid x,y
        return feature.coordinates.some((coord: any) => coord.x !== null && coord.y !== null);
    } else {
        // For single coordinate features
        return feature.coordinates.x !== null && feature.coordinates.y !== null;
    }
};

// Get all coordinate points for a feature (supports both single and array formats)
const getFeatureCoordinates = (feature: any): any[] => {
    if (!feature.coordinates) return [];

    if (Array.isArray(feature.coordinates)) {
        return feature.coordinates.filter((coord: any) => coord.x !== null && coord.y !== null);
    } else if (feature.coordinates.x !== null && feature.coordinates.y !== null) {
        return [feature.coordinates];
    }

    return [];
};

// Add a new coordinate point to a feature
const addCoordinatePoint = (featureIndex: number) => {
    const feature = boardForm.value.features[featureIndex];
    if (!feature) return;

    if (!feature.coordinates) {
        // Initialize as single coordinate
        feature.coordinates = { x: null, y: null };
    } else if (Array.isArray(feature.coordinates)) {
        // Add new space to existing array
        const nextSpace = feature.coordinates.length + 1;
        feature.coordinates.push({
            space: nextSpace,
            x: null,
            y: null,
        });
    } else {
        // Convert single coordinate to array and add new point
        const firstCoord = { ...feature.coordinates, space: 1 };
        feature.coordinates = [firstCoord, { space: 2, x: null, y: null }];
    }

    // Redraw canvas to reflect changes
    if (imageLoaded.value) {
        drawCanvas();
    }
};

// Remove a coordinate point from a feature
const removeCoordinatePoint = (featureIndex: number, coordIndex: number) => {
    const feature = boardForm.value.features[featureIndex];
    if (!feature?.coordinates || !Array.isArray(feature.coordinates)) return;

    feature.coordinates.splice(coordIndex, 1);

    // Update space numbers
    feature.coordinates.forEach((coord: any, idx: number) => {
        coord.space = idx + 1;
    });

    // Convert back to single coordinate if only one remains
    if (feature.coordinates.length === 1) {
        const coord = feature.coordinates[0];
        feature.coordinates = { x: coord.x, y: coord.y };
    }

    // Redraw canvas to reflect changes
    if (imageLoaded.value) {
        drawCanvas();
    }
};

// Computed properties
const availableBoards = computed(() => {
    return zoneData.value?.boards || [];
});

// Watchers
watch(selectedBoard, async (newBoard) => {
    if (newBoard) {
        imageLoaded.value = false;
        await nextTick();
        initializeCanvas();
    }
});

watch([selectedFeatureIndex, selectedCoordinateIndex], () => {
    if (imageLoaded.value) {
        drawCanvas();
    }
});

watch(
    () => boardForm.value.features,
    () => {
        if (imageLoaded.value) {
            drawCanvas();
        }
    },
    { deep: true },
);

watch(
    () => boardForm.value.links,
    () => {
        if (imageLoaded.value) {
            drawCanvas();
        }
    },
    { deep: true },
);

// Lifecycle hooks
onMounted(() => {
    window.addEventListener('resize', handleResize);
    loadZoneData(selectedZone.value);
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});

const featureTypes = ['journal', 'conserve', 'sonar', 'dive'];

const boardTypes = ['starting', 'standard', 'special'];

// Available bonus options for discovery and arrival bonuses
const bonusOptions = [
    { value: 'reputation', label: 'Reputation' },
    { value: 'inspiration', label: 'Inspiration' },
    { value: 'coordination', label: 'Coordination' },
    { value: 'ingenuity', label: 'Ingenuity' },
    { value: 'disc', label: 'Disc' },
    { value: 'impact', label: 'Impact' },
    { value: 'research', label: 'Research' },
    { value: 'boost_any', label: 'Boost Attribute' },
];

// Helper functions for bonus management
const addBonusItem = (bonusType: 'discovery' | 'arrival') => {
    const targetBonus = bonusType === 'discovery' ? boardForm.value.discovery_bonus : boardForm.value.arrival_bonus;

    // Initialize as array if it's not already
    if (!Array.isArray(targetBonus)) {
        const newArray: any[] = [];
        // Convert existing object to array items
        Object.entries(targetBonus || {}).forEach(([key, value]) => {
            newArray.push({ type: key, quantity: value });
        });
        if (bonusType === 'discovery') {
            boardForm.value.discovery_bonus = newArray;
        } else {
            boardForm.value.arrival_bonus = newArray;
        }
    }

    // Add new bonus item (simple string format)
    if (bonusType === 'discovery') {
        boardForm.value.discovery_bonus.push('reputation');
    } else {
        boardForm.value.arrival_bonus.push('reputation');
    }
};

const removeBonusItem = (bonusType: 'discovery' | 'arrival', index: number) => {
    if (bonusType === 'discovery') {
        boardForm.value.discovery_bonus.splice(index, 1);
    } else {
        boardForm.value.arrival_bonus.splice(index, 1);
    }
};

// These functions are no longer needed with the new simple array format

// Link bonus management functions
const addLink = () => {
    if (!boardForm.value.links) {
        boardForm.value.links = [];
    }

    boardForm.value.links.push({
        feature_ids: [1, 2],
        bonus: ['reputation'],
    });
};

const removeLink = (index: number) => {
    if (boardForm.value.links) {
        boardForm.value.links.splice(index, 1);
    }
};

const addLinkBonus = (linkIndex: number) => {
    if (boardForm.value.links?.[linkIndex]) {
        // Limit to 2 bonuses per link
        if (boardForm.value.links[linkIndex].bonus.length < 2) {
            boardForm.value.links[linkIndex].bonus.push('reputation');
        }
    }
};

const removeLinkBonus = (linkIndex: number, bonusIndex: number) => {
    if (boardForm.value.links?.[linkIndex]?.bonus) {
        boardForm.value.links[linkIndex].bonus.splice(bonusIndex, 1);
    }
};

// Feature bonus management
const addFeatureBonus = (featureType: string, featureIndex: number) => {
    const feature = boardForm.value.features?.[featureIndex];
    if (!feature) return;

    if (!feature.bonus) {
        feature.bonus = [];
    }

    const maxBonuses = featureType === 'conservation' ? 3 : 2;
    if (feature.bonus.length < maxBonuses) {
        feature.bonus.push('reputation');
    }
};

const removeFeatureBonus = (featureType: string, featureIndex: number, bonusIndex: number) => {
    const feature = boardForm.value.features?.[featureIndex];
    if (feature?.bonus) {
        feature.bonus.splice(bonusIndex, 1);
    }
};

// Sonar space bonus management
const getSpaceBonuses = (feature: any, spaceIndex: number) => {
    if (!feature.space_bonuses) {
        feature.space_bonuses = [];
    }
    if (!feature.space_bonuses[spaceIndex]) {
        feature.space_bonuses[spaceIndex] = [];
    }
    return feature.space_bonuses[spaceIndex];
};

const addSonarSpaceBonus = (featureIndex: number, spaceIndex: number) => {
    const feature = boardForm.value.features?.[featureIndex];
    if (!feature) return;

    if (!feature.space_bonuses) {
        feature.space_bonuses = [];
    }
    if (!feature.space_bonuses[spaceIndex]) {
        feature.space_bonuses[spaceIndex] = [];
    }

    if (feature.space_bonuses[spaceIndex].length < 2) {
        feature.space_bonuses[spaceIndex].push({ type: 'reputation', quantity: 1 });
    }
};

const removeSonarSpaceBonus = (featureIndex: number, spaceIndex: number, bonusIndex: number) => {
    const feature = boardForm.value.features?.[featureIndex];
    if (feature?.space_bonuses?.[spaceIndex]) {
        feature.space_bonuses[spaceIndex].splice(bonusIndex, 1);
    }
};

// Get available features for link selection
const getAvailableFeatures = () => {
    return (
        boardForm.value.features?.map((feature: any) => ({
            id: feature.id,
            label: `${feature.type} ${feature.id}`,
            value: feature.id,
        })) || []
    );
};

// Update link feature when selection changes
const updateLinkFeature = (linkIndex: number, featureIndex: 0 | 1, value: number) => {
    if (!boardForm.value.links?.[linkIndex]) return;

    boardForm.value.links[linkIndex].feature_ids[featureIndex] = value;
};

// Get coordinates for a specific feature by ID (for link drawing)
const getFeatureCoordinatesById = (featureId: number) => {
    const feature = boardForm.value.features?.find((f: any) => f.id === featureId);

    if (!feature || !feature.coordinates) return null;

    if (Array.isArray(feature.coordinates)) {
        // Use first coordinate for multi-coordinate features
        const coord = feature.coordinates[0];
        return coord && typeof coord.x === 'number' && typeof coord.y === 'number' ? { x: coord.x, y: coord.y } : null;
    } else {
        // Single coordinate feature
        return typeof feature.coordinates.x === 'number' && typeof feature.coordinates.y === 'number'
            ? { x: feature.coordinates.x, y: feature.coordinates.y }
            : null;
    }
};

// Draw link lines between connected actions
const drawLinkLines = () => {
    if (!canvasContext.value || !boardForm.value.links) return;

    const ctx = canvasContext.value;

    boardForm.value.links.forEach((link: any) => {
        const coord1 = getFeatureCoordinatesById(link.feature_ids[0]);
        const coord2 = getFeatureCoordinatesById(link.feature_ids[1]);

        if (coord1 && coord2) {
            // Draw line between the two coordinates
            ctx.beginPath();
            ctx.moveTo(coord1.x, coord1.y);
            ctx.lineTo(coord2.x, coord2.y);
            ctx.strokeStyle = '#10b981'; // Green color for links
            ctx.lineWidth = 3;
            ctx.setLineDash([5, 5]); // Dashed line
            ctx.stroke();
            ctx.setLineDash([]); // Reset line dash

            // Draw small circles at connection points
            const radius = 8;

            // Circle at first coordinate
            ctx.beginPath();
            ctx.arc(coord1.x, coord1.y, radius, 0, 2 * Math.PI);
            ctx.fillStyle = '#10b981';
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 2;
            ctx.stroke();

            // Circle at second coordinate
            ctx.beginPath();
            ctx.arc(coord2.x, coord2.y, radius, 0, 2 * Math.PI);
            ctx.fillStyle = '#10b981';
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 2;
            ctx.stroke();
        }
    });
};

// Legacy method for tests - converts coordinates to CSS positioning 
const getMarkerStyle = (coordinates: any) => {
  if (!coordinates || typeof coordinates.x !== 'number' || typeof coordinates.y !== 'number') {
    return { display: 'none' };
  }

  // Get image dimensions from multiple possible sources
  const width = boardImage.value?.width || selectedBoard.value?.dimensions?.width || 1151;
  const height = boardImage.value?.height || selectedBoard.value?.dimensions?.height || 793;

  if (!width || !height || width <= 0 || height <= 0) {
    return { display: 'none' };
  }

  const leftPercent = Math.min(100, Math.max(0, (coordinates.x / width) * 100));
  const topPercent = Math.min(100, Math.max(0, (coordinates.y / height) * 100));

  // Calculate marker size as percentage of image (typically from radius)
  const radius = coordinates.radius || 30; // Default radius
  const widthPercent = Math.min(20, Math.max(0.5, (radius * 2 / width) * 100));
  const heightPercent = Math.min(20, Math.max(0.5, (radius * 2 / height) * 100));

  return {
    left: `${leftPercent}%`,
    top: `${topPercent}%`,
    width: `${widthPercent}%`,
    height: `${heightPercent}%`,
    display: 'block'
  };
};

// Initialize
loadZoneData(selectedZone.value);

// Watch zone changes
watch(selectedZone, (newZone) => {
    loadZoneData(newZone);
    selectedBoard.value = null;
    selectedBoardId.value = null;
});

// Watch board selection changes
watch(selectedBoardId, (newBoardId) => {
    if (newBoardId && zoneData.value) {
        const board = zoneData.value.boards.find((b: any) => b.id === newBoardId);
        if (board) {
            loadBoard(board);
        }
    } else {
        selectedBoard.value = null;
    }
});

// Expose methods for testing
defineExpose({
  getMarkerStyle,
  selectedZone,
  selectedBoardId,
  selectedBoard,
  zoneData,
  loading,
  saving,
  saveStatus,
  editingMode,
  selectedFeatureIndex,
  selectedCoordinateIndex,
  hoveredFeatureIndex,
  get boardCanvas() { return boardCanvas.value; },
  set boardCanvas(val) { boardCanvas.value = val; },
  get canvasContext() { return canvasContext.value; },
  set canvasContext(val) { canvasContext.value = val; },
  get boardImage() { return boardImage.value; },
  set boardImage(val) { boardImage.value = val; },
  get imageLoaded() { return imageLoaded.value; },
  set imageLoaded(val) { imageLoaded.value = val; },
  canvasScale,
  boardForm,
  loadZoneData,
  loadBoard,
  saveBoard,
  addFeature,
  removeFeature,
  hasValidCoordinates,
  getFeatureCoordinates,
  addCoordinatePoint,
  removeCoordinatePoint,
  availableBoards,
  initializeCanvas,
  resizeCanvas,
  drawCanvas,
  drawCoordinateMarkers,
  drawCoordinateCircle,
  drawDiveTokenCircle,
  onCanvasClick,
  onCanvasMouseMove,
  onCanvasMouseLeave,
});
</script>

<template>
    <Head title="Ocean Board Editor" />

    <div class="editor-container">
        <div class="editor-header flex items-center justify-between border-b p-6">
            <h1 class="text-3xl font-bold">Ocean Board Editor</h1>
            <div class="header-actions">
                <Button variant="outline" as-child>
                    <a href="/game/ocean-board">Back to Game</a>
                </Button>
            </div>
        </div>

        <!-- Zone and Board Selection -->
        <Card class="m-6">
            <CardHeader>
                <CardTitle>Board Selection</CardTitle>
                <CardDescription>Select a zone and board to edit</CardDescription>
            </CardHeader>
            <CardContent class="flex gap-4">
                <div class="zone-selector flex-1">
                    <Label for="zone-select">Zone:</Label>
                    <Select v-model="selectedZone">
                        <SelectTrigger id="zone-select">
                            <SelectValue placeholder="Select zone..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="zone in 5" :key="zone" :value="zone">Zone {{ zone }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="board-selector flex-1" v-if="!loading">
                    <Label for="board-select">Board:</Label>
                    <Select v-model="selectedBoardId">
                        <SelectTrigger id="board-select">
                            <SelectValue placeholder="Select a board..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="board in availableBoards" :key="board.id" :value="board.id">
                                {{ board.name }} (ID: {{ board.id }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Main Editor -->
        <div class="editor-main grid grid-cols-1 gap-6 p-6 lg:grid-cols-2" v-if="selectedBoard">
            <div class="editor-sidebar space-y-6">
                <!-- Mode Tabs -->
                <div class="mode-tabs flex space-x-1 rounded-lg bg-muted p-1">
                    <Button @click="editingMode = 'info'" :variant="editingMode === 'info' ? 'default' : 'ghost'" size="sm" class="flex-1">
                        Board Info
                    </Button>
                    <Button @click="editingMode = 'features'" :variant="editingMode === 'features' ? 'default' : 'ghost'" size="sm" class="flex-1">
                        Features
                    </Button>
                    <Button
                        @click="editingMode = 'coordinates'"
                        :variant="editingMode === 'coordinates' ? 'default' : 'ghost'"
                        size="sm"
                        class="flex-1"
                    >
                        Coordinates
                    </Button>
                    <Button @click="editingMode = 'links'" :variant="editingMode === 'links' ? 'default' : 'ghost'" size="sm" class="flex-1">
                        Links
                    </Button>
                </div>

                <!-- Board Info Panel -->
                <Card v-if="editingMode === 'info'">
                    <CardHeader>
                        <CardTitle>Board Information</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="form-group space-y-2">
                            <Label for="board-name">Name:</Label>
                            <Input v-model="boardForm.name" type="text" id="board-name" />
                        </div>

                        <div class="form-group space-y-2">
                            <Label for="board-type">Board Type:</Label>
                            <Select v-model="boardForm.board_type">
                                <SelectTrigger id="board-type">
                                    <SelectValue placeholder="Select board type..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="type in boardTypes" :key="type" :value="type">{{ type }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="form-group space-y-2">
                            <Label for="board-zone">Zone (Depth):</Label>
                            <Input v-model.number="boardForm.zone" type="number" min="1" max="5" id="board-zone" />
                        </div>

                        <div class="form-group space-y-2">
                            <Label>Discovery Bonus:</Label>
                            <div class="space-y-2">
                                <div v-for="(bonus, index) in boardForm.discovery_bonus" :key="index" class="flex items-center gap-2">
                                    <Select v-model="boardForm.discovery_bonus[index]" class="flex-1">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select bonus..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="option in bonusOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <Button @click="removeBonusItem('discovery', index)" variant="destructive" size="sm">×</Button>
                                </div>
                                <Button @click="addBonusItem('discovery')" variant="outline" size="sm">+ Add Discovery Bonus</Button>
                            </div>
                        </div>

                        <div class="form-group space-y-2">
                            <Label>Arrival Bonus:</Label>
                            <div class="space-y-2">
                                <div v-for="(bonus, index) in boardForm.arrival_bonus" :key="index" class="flex items-center gap-2">
                                    <Select v-model="boardForm.arrival_bonus[index]" class="flex-1">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select bonus..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="option in bonusOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <Button @click="removeBonusItem('arrival', index)" variant="destructive" size="sm">×</Button>
                                </div>
                                <Button @click="addBonusItem('arrival')" variant="outline" size="sm">+ Add Arrival Bonus</Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Features Panel -->
                <Card v-if="editingMode === 'features'">
                    <CardHeader>
                        <div class="flex items-center justify-between">
                            <CardTitle>Features</CardTitle>
                            <Button @click="addFeature" size="sm">Add Feature</Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="features-list">
                            <div
                                v-for="(feature, index) in boardForm.features || []"
                                :key="index"
                                class="feature-item"
                                :class="{
                                    selected: selectedFeatureIndex === index,
                                    'has-coordinates': hasValidCoordinates(feature),
                                }"
                                @click="selectedFeatureIndex = index"
                                @mouseenter="hoveredFeatureIndex = index"
                                @mouseleave="hoveredFeatureIndex = null"
                            >
                                <div class="feature-header">
                                    <span class="feature-title">{{ feature.type }} {{ feature.id }}</span>
                                    <div class="feature-actions">
                                        <span v-if="hasValidCoordinates(feature)" class="coordinate-status">📍</span>
                                        <button @click.stop="removeFeature(index)" class="btn btn-sm btn-danger">Remove</button>
                                    </div>
                                </div>

                                <div class="feature-form">
                                    <div class="form-group space-y-2">
                                        <Label>Type:</Label>
                                        <Select v-model="feature.type">
                                            <SelectTrigger>
                                                <SelectValue placeholder="Select type..." />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="type in featureTypes" :key="type" :value="type">{{ type }}</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div class="form-group space-y-2">
                                        <Label>ID:</Label>
                                        <Input v-model.number="feature.id" type="number" />
                                    </div>

                                    <div v-if="feature.type === 'journal'" class="form-group space-y-2">
                                        <Label>Journal Type:</Label>
                                        <Input v-model="feature.journal_type" type="text" />
                                    </div>

                                    <div v-if="feature.type === 'conserve'" class="form-group space-y-2">
                                        <Label>Research Cost:</Label>
                                        <Input v-model.number="feature.research" type="number" />
                                    </div>

                                    <!-- Conservation Site Bonuses -->
                                    <div v-if="feature.type === 'conserve'" class="form-group">
                                        <label class="form-label">Conservation Bonuses (up to 3):</label>
                                        <div class="bonus-list">
                                            <div v-for="(bonus, bonusIndex) in feature.bonus || []" :key="bonusIndex" class="bonus-item">
                                                <select v-model="feature.bonus[bonusIndex]" class="form-select bonus-type">
                                                    <option v-for="option in bonusOptions" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                                <button @click="removeFeatureBonus('conservation', index, bonusIndex)" class="btn btn-sm btn-danger">
                                                    ×
                                                </button>
                                            </div>
                                            <button
                                                v-if="!feature.bonus || feature.bonus.length < 3"
                                                @click="addFeatureBonus('conservation', index)"
                                                class="btn btn-sm btn-secondary"
                                            >
                                                + Add Bonus
                                            </button>
                                        </div>
                                    </div>

                                    <div v-if="feature.type === 'sonar'" class="form-group space-y-2">
                                        <Label>Sonar Draw:</Label>
                                        <Input
                                            :value="Array.isArray(feature.sonar_draw) ? JSON.stringify(feature.sonar_draw) : feature.sonar_draw || ''"
                                            @input="updateSonarDraw(feature, $event.target.value)"
                                            type="text"
                                            placeholder="e.g., [1, 2]"
                                        />
                                    </div>

                                    <div v-if="feature.type === 'dive'" class="form-group space-y-2">
                                        <Label>Dive Tokens:</Label>
                                        <Input v-model.number="feature.tokens" type="number" min="1" max="10" placeholder="Number of tokens" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Coordinates Panel -->
                <div v-if="editingMode === 'coordinates'" class="editor-panel">
                    <div class="panel-header">
                        <h3 class="panel-title">Coordinate Editor</h3>
                    </div>

                    <div class="coordinate-instructions">
                        <p>Select a feature below, then click on the image to place coordinates.</p>
                        <p v-if="selectedFeatureIndex !== null" class="selected-feature-info">
                            Selected: {{ boardForm.features[selectedFeatureIndex]?.type }} {{ boardForm.features[selectedFeatureIndex]?.id }}
                            <span v-if="selectedCoordinateIndex !== null"> - Point {{ selectedCoordinateIndex + 1 }}</span>
                        </p>
                    </div>

                    <div class="coordinates-list">
                        <div
                            v-for="(feature, index) in boardForm.features || []"
                            :key="index"
                            class="coordinate-item"
                            @mouseenter="hoveredFeatureIndex = index"
                            @mouseleave="hoveredFeatureIndex = null"
                        >
                            <div class="coordinate-header">
                                <button
                                    @click="selectedFeatureIndex = index"
                                    :class="[
                                        'coordinate-btn',
                                        {
                                            active: selectedFeatureIndex === index,
                                            'has-coordinates': hasValidCoordinates(feature),
                                        },
                                    ]"
                                >
                                    {{ feature.type }} {{ feature.id }}
                                    <span v-if="hasValidCoordinates(feature)" class="coordinate-indicator">📍</span>
                                </button>
                            </div>

                            <!-- Coordinate Management -->
                            <div v-if="feature.coordinates" class="coordinate-management">
                                <div class="coordinate-header-actions">
                                    <button @click="addCoordinatePoint(index)" class="btn btn-sm btn-success">+ Add Point</button>
                                    <span class="coordinate-count">{{ getFeatureCoordinates(feature).length }} point(s)</span>
                                </div>

                                <!-- Single coordinate features -->
                                <div v-if="!Array.isArray(feature.coordinates)" class="coordinate-values">
                                    <div
                                        class="coordinate-point"
                                        :class="{ selected: selectedFeatureIndex === index && selectedCoordinateIndex === null }"
                                        @click="
                                            selectedFeatureIndex = index;
                                            selectedCoordinateIndex = null;
                                            selectedDiveToken = false;
                                        "
                                    >
                                        <div class="coord-point-header">
                                            <span>Point 1</span>
                                        </div>
                                        <div class="coord-inputs">
                                            <div class="coord-group">
                                                <label>X:</label>
                                                <input v-model.number="feature.coordinates.x" type="number" class="coord-input" />
                                            </div>
                                            <div class="coord-group">
                                                <label>Y:</label>
                                                <input v-model.number="feature.coordinates.y" type="number" class="coord-input" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Array coordinate features -->
                                <div v-if="Array.isArray(feature.coordinates)" class="coordinate-array">
                                    <div
                                        v-for="(coord, coordIndex) in feature.coordinates"
                                        :key="coordIndex"
                                        class="coordinate-point"
                                        :class="{ selected: selectedFeatureIndex === index && selectedCoordinateIndex === coordIndex }"
                                        @click="
                                            selectedFeatureIndex = index;
                                            selectedCoordinateIndex = coordIndex;
                                            selectedDiveToken = false;
                                        "
                                    >
                                        <div class="coord-point-header">
                                            <span>Point {{ coord.space || coordIndex + 1 }}</span>
                                            <button
                                                v-if="feature.coordinates.length > 1"
                                                @click.stop="removeCoordinatePoint(index, coordIndex)"
                                                class="btn btn-xs btn-danger"
                                            >
                                                ×
                                            </button>
                                        </div>
                                        <div class="coord-inputs">
                                            <div class="coord-group">
                                                <label>X:</label>
                                                <input v-model.number="coord.x" type="number" class="coord-input" />
                                            </div>
                                            <div class="coord-group">
                                                <label>Y:</label>
                                                <input v-model.number="coord.y" type="number" class="coord-input" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Links Panel -->
                <div v-if="editingMode === 'links'" class="editor-panel">
                    <div class="panel-header">
                        <h3 class="panel-title">Link Bonuses</h3>
                        <button @click="addLink" class="btn btn-sm btn-secondary">+ Add Link</button>
                    </div>

                    <div v-if="!boardForm.links || boardForm.links.length === 0" class="empty-state">
                        <p>No link bonuses defined. Click "Add Link" to create connections between actions.</p>
                    </div>

                    <div v-else class="links-list">
                        <div v-for="(link, linkIndex) in boardForm.links" :key="link.id || linkIndex" class="link-item">
                            <div class="link-header">
                                <h4>Link {{ linkIndex + 1 }}</h4>
                                <button @click="removeLink(linkIndex)" class="btn btn-xs btn-danger">Delete</button>
                            </div>

                            <div class="link-actions">
                                <div class="action-selector">
                                    <label>First Action:</label>
                                    <select
                                        v-model="link.feature_ids[0]"
                                        @change="updateLinkFeature(linkIndex, 0, $event.target.value)"
                                        class="form-select"
                                    >
                                        <option value="">Select feature...</option>
                                        <option v-for="feature in getAvailableFeatures()" :key="feature.value" :value="feature.value">
                                            {{ feature.label }}
                                        </option>
                                    </select>
                                </div>

                                <div class="link-connector">↔</div>

                                <div class="action-selector">
                                    <label>Second Action:</label>
                                    <select
                                        v-model="link.feature_ids[1]"
                                        @change="updateLinkFeature(linkIndex, 1, $event.target.value)"
                                        class="form-select"
                                    >
                                        <option value="">Select feature...</option>
                                        <option v-for="feature in getAvailableFeatures()" :key="feature.value" :value="feature.value">
                                            {{ feature.label }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="link-bonuses">
                                <label class="form-label">Link Bonuses (up to 2):</label>
                                <div class="bonus-list">
                                    <div v-for="(bonus, bonusIndex) in link.bonus" :key="bonusIndex" class="bonus-item">
                                        <select v-model="link.bonus[bonusIndex]" class="form-select bonus-type">
                                            <option v-for="option in bonusOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                        <button @click="removeLinkBonus(linkIndex, bonusIndex)" class="btn btn-sm btn-danger">×</button>
                                    </div>
                                    <button v-if="link.bonus.length < 2" @click="addLinkBonus(linkIndex)" class="btn btn-sm btn-secondary">
                                        + Add Bonus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Save Panel -->
                <Card>
                    <CardContent class="pt-6">
                        <div class="space-y-3">
                            <Button @click="saveBoard" :disabled="saving" class="w-full">
                                {{ saving ? 'Saving...' : 'Save Changes' }}
                            </Button>
                            <div
                                v-if="saveStatus"
                                class="text-center text-sm"
                                :class="saveStatus.includes('success') ? 'text-green-600' : 'text-red-600'"
                            >
                                {{ saveStatus }}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Canvas Preview -->
            <div class="canvas-preview">
                <Card class="h-fit w-full">
                    <CardHeader>
                        <CardTitle>Board Preview</CardTitle>
                        <CardDescription v-if="selectedBoard">{{ selectedBoard.name }}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div class="canvas-container w-full">
                            <canvas
                                v-if="selectedBoard"
                                ref="boardCanvas"
                                class="board-canvas w-full rounded-lg shadow-lg"
                                @click="onCanvasClick"
                                @mousemove="onCanvasMouseMove"
                                @mouseleave="onCanvasMouseLeave"
                                :style="{ cursor: selectedFeatureIndex !== null ? 'crosshair' : 'default' }"
                            ></canvas>

                            <div v-if="!selectedBoard" class="flex h-64 items-center justify-center text-muted-foreground">
                                <p>Select a board to begin editing</p>
                            </div>

                            <div v-if="loading" class="flex h-64 items-center justify-center text-muted-foreground">
                                <p>Loading zone data...</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>

<style scoped>
.editor-container {
    min-height: 100vh;
    background: radial-gradient(ellipse at center, #1a2332 0%, #0f1419 70%);
    color: #e2e8f0;
}

.editor-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 2rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.editor-title {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.header-actions .btn {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s ease;
}

.btn-secondary {
    background: #6b7280;
    color: white;
    border: none;
}

.btn-secondary:hover {
    background: #4b5563;
}

.selection-panel {
    display: flex;
    gap: 2rem;
    padding: 2rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.zone-selector,
.board-selector {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.form-label {
    font-weight: 600;
    color: #e2e8f0;
}

.form-select,
.form-input,
.form-textarea {
    padding: 0.5rem;
    border-radius: 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: rgba(0, 0, 0, 0.3);
    color: #e2e8f0;
    min-width: 200px;
}

.form-select:focus,
.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: #3b82f6;
}

.editor-main {
    display: flex;
    height: calc(100vh - 200px);
}

.editor-sidebar {
    width: 400px;
    background: rgba(0, 0, 0, 0.2);
    border-right: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
}

.mode-tabs {
    display: flex;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.tab-btn {
    flex: 1;
    padding: 1rem;
    border: none;
    background: transparent;
    color: #94a3b8;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.tab-btn.active,
.tab-btn:hover {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
}

.editor-panel {
    flex: 1;
    padding: 1.5rem;
    overflow-y: auto;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.panel-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0;
}

.form-group {
    margin-bottom: 1rem;
}

.form-textarea {
    resize: vertical;
    min-height: 80px;
}

.features-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.feature-item {
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0.5rem;
    padding: 1rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
    cursor: pointer;
    transition: all 0.2s ease;
}

.feature-item:hover {
    border-color: rgba(245, 158, 11, 0.5);
    background: rgba(245, 158, 11, 0.1);
}

.feature-item.selected {
    border-color: #3b82f6;
    background: rgba(59, 130, 246, 0.1);
    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.3);
}

.feature-item.has-coordinates {
    border-left: 4px solid #10b981;
}

.feature-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.feature-title {
    font-weight: 600;
    text-transform: capitalize;
}

.feature-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.coordinate-status {
    color: #10b981;
    font-size: 1rem;
}

.coordinate-indicator {
    margin-left: 0.5rem;
    color: #10b981;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    border: none;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

.btn-primary {
    background: #3b82f6;
    color: white;
}

.btn-primary:hover {
    background: #2563eb;
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.coordinate-instructions {
    background: rgba(59, 130, 246, 0.1);
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 0.5rem;
    padding: 1rem;
    margin-bottom: 1rem;
    color: #93c5fd;
}

.selected-feature-info {
    margin-top: 0.5rem;
    padding: 0.5rem;
    background: rgba(59, 130, 246, 0.15);
    border-radius: 0.25rem;
    font-weight: 600;
    color: #60a5fa;
}

.coordinates-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.coordinate-item {
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0.5rem;
    padding: 0.75rem;
}

.coordinate-btn {
    width: 100%;
    text-align: left;
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 0.25rem;
    padding: 0.5rem;
    color: #e2e8f0;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.coordinate-btn.active {
    border-color: #3b82f6;
    background: rgba(59, 130, 246, 0.1);
    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.3);
}

.coordinate-btn:hover {
    border-color: rgba(245, 158, 11, 0.5);
    background: rgba(245, 158, 11, 0.1);
}

.coordinate-btn.has-coordinates {
    border-left: 3px solid #10b981;
}

.coordinate-values {
    display: flex;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.coord-group {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    flex: 1;
}

.coord-group label {
    font-size: 0.75rem;
    color: #94a3b8;
}

.coord-input {
    padding: 0.25rem;
    font-size: 0.875rem;
    min-width: 0;
}

.coordinate-array {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 0.5rem;
}

.coordinate-space {
    background: rgba(0, 0, 0, 0.1);
    border-radius: 0.25rem;
    padding: 0.75rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.coordinate-space h5 {
    margin: 0 0 0.5rem 0;
    font-size: 0.875rem;
    color: #94a3b8;
    font-weight: 600;
}

.coordinate-management {
    margin-top: 0.5rem;
    padding: 0.75rem;
    background: rgba(0, 0, 0, 0.1);
    border-radius: 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.coordinate-header-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.coordinate-count {
    font-size: 0.875rem;
    color: #94a3b8;
}

.coordinate-point {
    max-width: 100%;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0.25rem;
    padding: 0.75rem;
    margin-bottom: 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
    cursor: pointer;
    transition: all 0.2s ease;
}

.coordinate-point:hover {
    border-color: rgba(245, 158, 11, 0.5);
    background: rgba(245, 158, 11, 0.1);
}

.coordinate-point.selected {
    border-color: #3b82f6;
    background: rgba(59, 130, 246, 0.1);
    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.3);
}

.coord-point-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #e2e8f0;
}

.coord-inputs {
    display: flex;
    gap: 0.5rem;
}

.btn-xs {
    padding: 0.125rem 0.25rem;
    font-size: 0.75rem;
    line-height: 1;
}

.save-panel {
    padding: 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.save-status {
    margin-top: 0.5rem;
    padding: 0.5rem;
    border-radius: 0.25rem;
    background: rgba(239, 68, 68, 0.1);
    color: #fca5a5;
    text-align: center;
}

.save-status.success {
    background: rgba(16, 185, 129, 0.1);
    color: #6ee7b7;
}

.canvas-preview {
    flex: 1;
    padding: 1rem;
    overflow: auto;
    display: flex;
    align-items: flex-start;
    justify-content: center;
}

.canvas-container {
    position: relative;
    width: 100%;
    min-width: 100%;
    max-width: 100%;
    display: flex;
    justify-content: center;
}

.board-canvas {
    border-radius: 0.5rem;
    width: 100%;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    cursor: pointer;
    /* Ensure crisp rendering - remove pixelated for better quality */
    image-rendering: auto;
    image-rendering: high-quality;
    image-rendering: -webkit-optimize-contrast;
}

.loading-state,
.no-selection {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 400px;
    color: #94a3b8;
    font-size: 1.125rem;
}

/* Bonus Management Styles */
.bonus-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.bonus-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0.375rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.bonus-type {
    flex: 1;
    min-width: 150px;
}

.bonus-quantity {
    width: 80px;
    text-align: center;
}

.bonus-item .btn {
    width: 32px;
    height: 32px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    line-height: 1;
}

/* Link Management Styles */
.links-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.link-item {
    background: rgba(0, 0, 0, 0.3);
    border-radius: 0.5rem;
    padding: 1rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.link-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.link-header h4 {
    margin: 0;
    color: #e2e8f0;
    font-size: 1rem;
    font-weight: 600;
}

.link-actions {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    gap: 1rem;
    align-items: end;
    margin-bottom: 1rem;
}

.action-selector {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.action-selector label {
    font-size: 0.875rem;
    color: #94a3b8;
    font-weight: 500;
}

.link-connector {
    font-size: 1.5rem;
    color: #3b82f6;
    text-align: center;
    font-weight: bold;
    align-self: center;
    margin-top: 1.5rem;
}

.link-bonuses {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

/* Essential styles for canvas functionality */
.board-canvas {
    image-rendering: auto;
    image-rendering: high-quality;
    image-rendering: -webkit-optimize-contrast;
    max-width: 100%;
    height: auto;
}

.canvas-container {
    position: relative;
    width: 100%;
    display: flex;
    justify-content: center;
}

/* Container styles */
.editor-container {
    min-height: 100vh;
}
</style>
