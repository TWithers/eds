<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import type { Mission } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

// Access page props for flash messages
const page = usePage();

// State management
const selectedMissionId = ref<number | null>(null);
const selectedMission = ref<Mission | null>(null);
const missionsData = ref<Mission[]>([]);
const oceanBoardsData = ref<any[]>([]);
const loading = ref(false);
const saving = ref(false);
const saveStatus = ref<string>('');

// Impact board canvas state
const impactCanvas = ref<HTMLCanvasElement | null>(null);
const impactContext = ref<CanvasRenderingContext2D | null>(null);
const missionImage = ref<HTMLImageElement | null>(null);
const imageLoaded = ref(false);
const canvasScale = ref(1);
const selectedHex = ref<string | null>(null);
const hoveredHex = ref<string | null>(null);

// Dragging state
const isDragging = ref(false);
const dragStartPos = ref<{ x: number; y: number } | null>(null);
const dragHex = ref<string | null>(null);

// Dragging toggle state
const isDraggingEnabled = ref(true);

// Standard reward types
const standardRewards = [
    { type: 'reputation', label: 'Reputation' },
    { type: 'inspiration', label: 'Inspiration' },
    { type: 'coordination', label: 'Coordination' },
    { type: 'ingenuity', label: 'Ingenuity' },
    { type: 'research', label: 'Research' },
    { type: 'impact', label: 'Impact Points' },
    { type: 'dive_token', label: 'Dive Token' },
    { type: 'journal', label: 'Journal Publication' },
    { type: 'vessel_move', label: 'Vessel Movement' },
    { type: 'specialist_recruitment', label: 'Specialist Recruitment' },
    { type: 'disc', label: 'Activation Disc' },
];

// New reward form state
const newRewardType = ref('');
const newRewardQuantity = ref(1);

// Editing states
const editingMode = ref<'info' | 'goals' | 'setup' | 'impact'>('info');

// Mission editor form data
const missionForm = ref<Mission>({
    id: 0,
    name: '',
    description: '',
    player_count: [1, 2, 3, 4, 5], // All missions support 1-5 players
    setup: {
        ocean_boards: [],
        special_rules: [],
        max_depth: 5, // Default max depth
        max_columns: 5, // Default max columns
    },
    impact_board: {
        hexes: {},
        rotation: 0,
    },
    goals: [],
    cooperative_goals: {
        impact_board: {
            '1': 20,
            '2': 30,
            '3': 45,
            '4': 60,
            '5': 80,
        },
        description: 'Impact Board Goal',
    },
    image_path: '',
});

// Load missions data
const loadMissionsData = async () => {
    loading.value = true;
    try {
        const response = await fetch('/api/missions-data');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        missionsData.value = await response.json();
    } catch (error) {
        console.error('Error loading missions data:', error);
        missionsData.value = [];
    } finally {
        loading.value = false;
    }
};

// Load ocean boards data
const loadOceanBoardsData = async () => {
    try {
        const response = await fetch('/api/ocean-boards-data');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        oceanBoardsData.value = await response.json();
    } catch (error) {
        console.error('Error loading ocean boards data:', error);
        oceanBoardsData.value = [];
    }
};

// Load mission data into form
const loadMission = (mission: Mission) => {
    selectedMission.value = mission;
    missionForm.value = JSON.parse(JSON.stringify(mission)); // Deep copy

    // Ensure required properties exist
    if (!missionForm.value.setup) missionForm.value.setup = { ocean_boards: [], special_rules: [], max_depth: 5, max_columns: 5 };
    if (!missionForm.value.setup.max_depth) missionForm.value.setup.max_depth = 5;
    if (!missionForm.value.setup.max_columns) missionForm.value.setup.max_columns = 5;
    if (!missionForm.value.goals) missionForm.value.goals = [];
    if (!missionForm.value.impact_board) missionForm.value.impact_board = { hexes: {}, rotation: 0 };
    if (!missionForm.value.impact_board.rotation) missionForm.value.impact_board.rotation = 0;
    if (!missionForm.value.cooperative_goals) {
        missionForm.value.cooperative_goals = {
            impact_board: { '1': 20, '2': 30, '3': 45, '4': 60, '5': 80 },
            description: 'Impact Board Goal',
        };
    }

    // Ensure all missions support 1-5 players
    missionForm.value.player_count = [1, 2, 3, 4, 5];
};

// Save mission changes
const saveMission = async () => {
    if (!selectedMission.value) return;

    saving.value = true;
    saveStatus.value = '';

    try {
        // Create a copy of the mission data for saving
        const missionDataForSave = JSON.parse(JSON.stringify(missionForm.value));

        // Use Inertia router with preserveState and preserveScroll to prevent full page reload
        router.post(
            '/game/mission-editor/save',
            {
                missionData: missionDataForSave,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => {
                    saveStatus.value = 'Mission saved successfully!';
                    setTimeout(() => {
                        saveStatus.value = '';
                    }, 3000);
                },
                onError: (errors) => {
                    console.error('Save errors:', errors);
                    saveStatus.value = 'Error saving mission. Please try again.';
                    setTimeout(() => {
                        saveStatus.value = '';
                    }, 5000);
                },
                onFinish: () => {
                    saving.value = false;
                },
            },
        );
    } catch (error) {
        console.error('Error saving mission:', error);
        saveStatus.value = 'Error saving mission. Please try again.';
        setTimeout(() => {
            saveStatus.value = '';
        }, 5000);
        saving.value = false;
    }
};

// Computed properties
const availableMissions = computed(() => {
    return missionsData.value.sort((a, b) => a.id - b.id);
});

const hasUnsavedChanges = computed(() => {
    if (!selectedMission.value) return false;
    return JSON.stringify(selectedMission.value) !== JSON.stringify(missionForm.value);
});

// Goal management functions
const addNewGoal = () => {
    const newGoal = {
        id: Date.now(), // Simple ID generation
        title: 'New Goal',
        description: 'Enter goal description...',
        icon: 'sonar',
        points: [6, 4, 2],
        type: 'sonar_placement',
        cooperative_thresholds: {
            '1': 5,
            '2': 8,
            '3': 11,
            '4': 14,
            '5': 18,
        },
    };
    missionForm.value.goals.push(newGoal);
};

const removeGoal = (index: number) => {
    missionForm.value.goals.splice(index, 1);
};

const moveGoal = (fromIndex: number, toIndex: number) => {
    const goals = missionForm.value.goals;
    const goal = goals.splice(fromIndex, 1)[0];
    goals.splice(toIndex, 0, goal);
};

// Board setup management functions
const addNewBoard = () => {
    const newBoard = {
        id: null,
        name: 'Select Board',
        position: { column: 'A', zone: 1 },
        zone: 1,
        is_random: false,
        is_launch_board: false,
    };
    missionForm.value.setup.ocean_boards.push(newBoard);
};

const removeBoardSetup = (index: number) => {
    missionForm.value.setup.ocean_boards.splice(index, 1);
};

const selectBoardInPreview = (index: number) => {
    // Future enhancement: could highlight the selected board or scroll to its editor
    console.log('Selected board:', index);
};

// Special rules management functions
const addSpecialRule = () => {
    missionForm.value.setup.special_rules.push('Enter special rule here...');
};

const removeSpecialRule = (index: number) => {
    missionForm.value.setup.special_rules.splice(index, 1);
};

// Hexagonal grid functions
const initializeImpactCanvas = () => {
    if (!impactCanvas.value || !missionForm.value.image_path) return;

    const canvas = impactCanvas.value;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    impactContext.value = ctx;

    // Load the mission image
    const image = new Image();
    image.onload = () => {
        missionImage.value = image;
        imageLoaded.value = true;
        resizeImpactCanvas();
        drawImpactBoard();
    };
    image.onerror = () => {
        console.error('Failed to load mission image:', missionForm.value.image_path);
    };
    image.src = missionForm.value.image_path;
};

const resizeImpactCanvas = () => {
    if (!impactCanvas.value || !missionImage.value) return;

    const canvas = impactCanvas.value;
    const container = canvas.parentElement;
    if (!container) return;

    const containerWidth = container.clientWidth;
    const imageWidth = missionImage.value.width;
    const imageHeight = missionImage.value.height;
    const imageAspectRatio = imageWidth / imageHeight;

    // Calculate display size to fit container
    const displayWidth = containerWidth;
    const displayHeight = containerWidth / imageAspectRatio;

    // Set canvas internal dimensions to match image for crisp rendering
    canvas.width = imageWidth;
    canvas.height = imageHeight;

    // Set canvas display size via CSS
    canvas.style.width = `${displayWidth}px`;
    canvas.style.height = `${displayHeight}px`;

    // Calculate scale factor for coordinate conversion
    canvasScale.value = displayWidth / imageWidth;
};

const drawImpactBoard = () => {
    if (!impactContext.value || !missionImage.value) return;

    const ctx = impactContext.value;
    const canvas = impactCanvas.value!;

    // Clear canvas
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Draw mission image
    ctx.drawImage(missionImage.value, 0, 0);

    // Draw hex grid overlay if enabled
    // if (showHexGrid.value) {
    //     drawHexGrid(ctx);
    // }

    // Draw placed hexes
    drawHexes();
};

// Draw hex grid overlay
const drawHexGrid = (ctx: CanvasRenderingContext2D) => {
    const size = 117; // Match visual hex size
    const rotationRadians = ((missionForm.value.impact_board.rotation || 0) * Math.PI) / 180;

    gridHexes.value.forEach((gridHex) => {
        // Create hexagon path with rotation
        ctx.beginPath();
        for (let i = 0; i < 6; i++) {
            const angle = (Math.PI / 3) * i + rotationRadians;
            const hexX = gridHex.x + size * Math.cos(angle);
            const hexY = gridHex.y + size * Math.sin(angle);

            if (i === 0) {
                ctx.moveTo(hexX, hexY);
            } else {
                ctx.lineTo(hexX, hexY);
            }
        }
        ctx.closePath();

        // Draw subtle grid outline
        ctx.strokeStyle =
            hoveredGridHex.value && hoveredGridHex.value.q === gridHex.q && hoveredGridHex.value.r === gridHex.r
                ? '#3B82F6'
                : 'rgba(156, 163, 175, 0.3)'; // Blue when hovered, gray otherwise
        ctx.lineWidth = hoveredGridHex.value && hoveredGridHex.value.q === gridHex.q && hoveredGridHex.value.r === gridHex.r ? 2 : 1;
        ctx.stroke();

        // Fill with very subtle background when hovered
        if (hoveredGridHex.value && hoveredGridHex.value.q === gridHex.q && hoveredGridHex.value.r === gridHex.r) {
            ctx.fillStyle = 'rgba(59, 130, 246, 0.1)';
            ctx.fill();
        }
    });
};

const drawHexes = () => {
    if (!impactContext.value) return;

    const ctx = impactContext.value;
    const hexes = missionForm.value.impact_board.hexes;

    Object.entries(hexes).forEach(([coord, hex]) => {
        drawHex(ctx, hex.coordinates.x, hex.coordinates.y, hex, coord === selectedHex.value, coord === hoveredHex.value);
    });
};

const drawHex = (ctx: CanvasRenderingContext2D, x: number, y: number, hex: any, isSelected: boolean, isHovered: boolean) => {
    const size = 90; // Hex radius (distance from center to vertex)
    const height = size * 2;
    const width = (Math.sqrt(3) / 2) * height; // ~199 pixels wide (flat to flat)

    // Check if this hex is being dragged
    const hexKey = Object.keys(missionForm.value.impact_board.hexes).find((key) => missionForm.value.impact_board.hexes[key] === hex);
    const isDraggedHex = isDragging.value && dragHex.value === hexKey;

    // Get global rotation in radians
    const rotationRadians = ((missionForm.value.impact_board.rotation || 0) * Math.PI) / 180;

    // Create hexagon path with rotation
    ctx.beginPath();
    for (let i = 0; i < 6; i++) {
        const angle = (Math.PI / 3) * i + rotationRadians;
        const hexX = x + size * Math.cos(angle);
        const hexY = y + size * Math.sin(angle);

        if (i === 0) {
            ctx.moveTo(hexX, hexY);
        } else {
            ctx.lineTo(hexX, hexY);
        }
    }
    ctx.closePath();

    // Fill hex based on type with enhanced visibility for selection
    const colors = {
        entry: '#3B82F6', // blue
        standard: '#3B82F6', // blue
        reward: '#10B981', // green
        special: '#F59E0B', // amber
    };

    let fillColor = colors[hex.type as keyof typeof colors] || '#6B7280';

    // Enhance colors for selected/hovered/dragged state
    if (isDraggedHex) {
        fillColor = '#9333EA'; // Purple for dragging
        ctx.globalAlpha = 0.95;
    } else if (isSelected) {
        fillColor = '#DC2626'; // Bright red for selected
        ctx.globalAlpha = 0.9;
    } else if (isHovered) {
        fillColor = '#EA580C'; // Orange for hovered
        ctx.globalAlpha = 0.8;
    } else {
        ctx.globalAlpha = 0.7;
    }

    ctx.fillStyle = fillColor;
    ctx.fill();

    // Add enhanced border with better visibility
    ctx.globalAlpha = 1;
    if (isDraggedHex) {
        ctx.strokeStyle = '#F3E8FF'; // Light purple border for dragging
        ctx.lineWidth = 8;
        ctx.stroke();
        // Add inner border
        ctx.strokeStyle = '#9333EA';
        ctx.lineWidth = 4;
        ctx.stroke();
    } else if (isSelected) {
        ctx.strokeStyle = '#FEF2F2'; // Light red border for selected
        ctx.lineWidth = 6;
        ctx.stroke();
        // Add inner border
        ctx.strokeStyle = '#DC2626';
        ctx.lineWidth = 3;
        ctx.stroke();
    } else if (isHovered) {
        ctx.strokeStyle = '#FED7AA'; // Light orange border for hovered
        ctx.lineWidth = 4;
        ctx.stroke();
        // Add inner border
        ctx.strokeStyle = '#EA580C';
        ctx.lineWidth = 2;
        ctx.stroke();
    } else {
        ctx.strokeStyle = '#374151';
        ctx.lineWidth = 2;
        ctx.stroke();
    }

    // Add points text with better contrast
    ctx.fillStyle = isSelected || isHovered ? 'white' : 'white';
    ctx.font = 'bold 48px Arial'; // Increased from 20px to 48px (240% increase)
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    // Add text shadow for better readability
    ctx.shadowColor = 'rgba(0, 0, 0, 0.8)';
    ctx.shadowOffsetX = 1;
    ctx.shadowOffsetY = 1;
    ctx.shadowBlur = 2;

    // Draw points in upper part of hex
    ctx.fillText(hex.points.toString(), x, y - 15);

    // Draw QR coordinates if available
    if (hex.qr) {
        ctx.font = 'bold 24px Arial'; // Increased from 12px to 24px (200% increase)
        ctx.fillText(`${hex.qr.q},${hex.qr.r}`, x, y + 20);

        // Draw starter indicator
        if (hex.isStarter) {
            ctx.fillStyle = 'yellow';
            ctx.fillText('★', x, y + 25);
        }

        // Draw reachability indicator
        if (!isHexReachable(hex)) {
            ctx.fillStyle = 'red';
            ctx.fillText('✗', x + 30, y - 30);
        }
    }

    // Reset shadow and font
    ctx.shadowColor = 'transparent';
    ctx.shadowOffsetX = 0;
    ctx.shadowOffsetY = 0;
    ctx.shadowBlur = 0;
    ctx.font = 'bold 24px Arial';
};

const getHexAtPosition = (canvasX: number, canvasY: number): string | null => {
    const hexes = missionForm.value.impact_board.hexes;
    const size = 117; // Match current visual hex size

    for (const [coord, hex] of Object.entries(hexes)) {
        const distance = Math.sqrt(Math.pow(canvasX - hex.coordinates.x, 2) + Math.pow(canvasY - hex.coordinates.y, 2));

        if (distance <= size) {
            return coord;
        }
    }
    return null;
};

const handleCanvasMouseDown = (event: MouseEvent) => {
    if (!impactCanvas.value) return;

    const rect = impactCanvas.value.getBoundingClientRect();
    const displayX = event.clientX - rect.left;
    const displayY = event.clientY - rect.top;

    // Convert display coordinates to canvas coordinates
    const canvasX = displayX / canvasScale.value;
    const canvasY = displayY / canvasScale.value;

    const hexCoord = getHexAtPosition(canvasX, canvasY);

    if (hexCoord) {
        // Select the hex and prepare for potential dragging (only if dragging is enabled)
        selectedHex.value = hexCoord;
        if (isDraggingEnabled.value) {
            dragHex.value = hexCoord;
            dragStartPos.value = { x: canvasX, y: canvasY };
        }
        drawImpactBoard();
    } else {
        // Create new hex at clicked position
        const newCoord = `${Math.round(canvasX)},${Math.round(canvasY)}`;

        if (!missionForm.value.impact_board.hexes[newCoord]) {
            const qr = convertPixelToQR(Math.round(canvasX), Math.round(canvasY));
            missionForm.value.impact_board.hexes[newCoord] = {
                type: 'standard',
                points: 1,
                color: 'blue',
                rewards: [],
                coordinates: { x: Math.round(canvasX), y: Math.round(canvasY) },
                qr: qr,
                isStarter: false,
            };
            selectedHex.value = newCoord;
            drawImpactBoard();
        }
    }
};

const handleCanvasMouseUp = (event: MouseEvent) => {
    if (isDragging.value && dragHex.value) {
        // Finalize the drag operation
        const rect = impactCanvas.value!.getBoundingClientRect();
        const displayX = event.clientX - rect.left;
        const displayY = event.clientY - rect.top;
        const canvasX = displayX / canvasScale.value;
        const canvasY = displayY / canvasScale.value;

        // Update hex position but keep QR coordinates unchanged
        const hex = missionForm.value.impact_board.hexes[dragHex.value];
        if (hex) {
            hex.coordinates.x = Math.round(canvasX);
            hex.coordinates.y = Math.round(canvasY);
            // QR coordinates remain unchanged during dragging
        }
    }

    // Reset dragging state
    isDragging.value = false;
    dragStartPos.value = null;
    dragHex.value = null;
    drawImpactBoard();
};

const handleCanvasMouseMove = (event: MouseEvent) => {
    if (!impactCanvas.value) return;

    const rect = impactCanvas.value.getBoundingClientRect();
    const displayX = event.clientX - rect.left;
    const displayY = event.clientY - rect.top;
    const canvasX = displayX / canvasScale.value;
    const canvasY = displayY / canvasScale.value;

    // Handle dragging
    if (dragHex.value && dragStartPos.value) {
        const dragDistance = Math.sqrt(Math.pow(canvasX - dragStartPos.value.x, 2) + Math.pow(canvasY - dragStartPos.value.y, 2));

        // Start dragging if moved more than 5 pixels
        if (dragDistance > 5) {
            isDragging.value = true;
        }

        // Update hex position during drag
        if (isDragging.value) {
            const hex = missionForm.value.impact_board.hexes[dragHex.value];
            if (hex) {
                hex.coordinates.x = Math.round(canvasX);
                hex.coordinates.y = Math.round(canvasY);
                drawImpactBoard();
            }
            return; // Skip hover logic while dragging
        }
    }

    // Handle hover (only when not dragging)
    if (!isDragging.value) {
        const hexCoord = getHexAtPosition(canvasX, canvasY);

        // Update hex hover state
        if (hexCoord !== hoveredHex.value) {
            hoveredHex.value = hexCoord;
            drawImpactBoard();
        }
    }
};

const addNewHex = () => {
    // Add hex at center of canvas
    if (!impactCanvas.value) return;

    const centerX = impactCanvas.value.width / 2;
    const centerY = impactCanvas.value.height / 2;
    const newCoord = `${centerX},${centerY}`;

    if (!missionForm.value.impact_board.hexes[newCoord]) {
        missionForm.value.impact_board.hexes[newCoord] = {
            type: 'standard',
            points: 1,
            color: 'blue',
            rewards: [],
            coordinates: { x: centerX, y: centerY },
        };
        selectedHex.value = newCoord;
        drawImpactBoard();
    }
};

const deleteSelectedHex = () => {
    if (selectedHex.value && missionForm.value.impact_board.hexes[selectedHex.value]) {
        delete missionForm.value.impact_board.hexes[selectedHex.value];
        selectedHex.value = null;
        hoveredHex.value = null;
        drawImpactBoard();
    }
};

// Add reward to selected hex
const addReward = () => {
    if (!selectedHex.value || !newRewardType.value) return;

    const hex = missionForm.value.impact_board.hexes[selectedHex.value];
    if (hex) {
        // Add the reward type to the array (quantity determined by how many times it appears)
        for (let i = 0; i < (newRewardQuantity.value || 1); i++) {
            hex.rewards.push(newRewardType.value);
        }

        // Reset form
        newRewardType.value = '';
        newRewardQuantity.value = 1;
    }
};

// Goal points management
const addGoalPoint = (goalIndex: number) => {
    missionForm.value.goals[goalIndex].points.push(1);
};

const removeGoalPoint = (goalIndex: number, pointIndex: number) => {
    if (missionForm.value.goals[goalIndex].points.length > 1) {
        missionForm.value.goals[goalIndex].points.splice(pointIndex, 1);
    }
};

// Computed properties for board management
const boardsByZone = computed(() => {
    const grouped: { [zone: number]: any[] } = {};
    oceanBoardsData.value.forEach((board) => {
        if (!grouped[board.zone]) {
            grouped[board.zone] = [];
        }
        grouped[board.zone].push(board);
    });
    return grouped;
});

// Dynamic zones based on max_depth setting
const availableZones = computed(() => {
    const maxDepth = missionForm.value.setup.max_depth || 5;
    return Array.from({ length: maxDepth }, (_, i) => i + 1);
});

// Dynamic columns based on max_columns setting
const availableColumns = computed(() => {
    const maxColumns = missionForm.value.setup.max_columns || 5;
    return Array.from({ length: maxColumns }, (_, i) => String.fromCharCode(65 + i)); // A, B, C, D, E...
});

// Dynamic grid styles for preview
const previewGridStyles = computed(() => {
    const maxColumns = missionForm.value.setup.max_columns || 5;
    const maxDepth = missionForm.value.setup.max_depth || 5;
    return {
        display: 'grid',
        width: '100%',
        gridTemplateColumns: `repeat(${maxColumns + 1}, 1fr)`,
        gridTemplateRows: `repeat(${maxDepth + 1}, 1fr)`,
        gap: '0.5rem',
        overflow: 'hidden',
        borderRadius: '0.5rem',
        border: '1px solid rgb(209 213 219)', // border-gray-300
    };
});

const getBoardName = (boardId: number | null) => {
    if (!boardId) return 'Select Board';
    const board = oceanBoardsData.value.find((b) => b.id === boardId);
    return board ? board.name : 'Unknown Board';
};

const updateBoardName = (boardIndex: number, boardId: number | null) => {
    if (boardId && missionForm.value.setup.ocean_boards[boardIndex]) {
        const board = oceanBoardsData.value.find((b) => b.id === boardId);
        if (board) {
            missionForm.value.setup.ocean_boards[boardIndex].name = board.name;
        }
    }
};

const getBoardImage = (boardId: number | null, isRandom = false, zone = 1) => {
    if (isRandom) {
        return `/images/zone-${zone}.jpg`;
    }
    if (!boardId) return '';
    const board = oceanBoardsData.value.find((b) => b.id === boardId);
    return board ? board.image_path : '';
};

// Helper function to get grid position for CSS Grid
const getGridPosition = (column: string, zone: number) => {
    const colNum = column.charCodeAt(0) - 'A'.charCodeAt(0) + 1; // CSS Grid is 1-indexed
    return {
        gridColumn: colNum + 1, // +1 to account for zone label column
        gridRow: zone + 1, // +1 to account for column header row
    };
};

// Watch for mission selection changes
watch(selectedMissionId, async (newMissionId) => {
    if (newMissionId && missionsData.value.length > 0) {
        const mission = missionsData.value.find((m) => m.id === newMissionId);
        if (mission) {
            loadMission(mission);
        }
    }
});

// Watch for editing mode changes to initialize canvas
watch(editingMode, (newMode) => {
    if (newMode === 'impact') {
        nextTick(() => {
            initializeImpactCanvas();
        });
    }
});

// Watch for mission form image path changes
watch(
    () => missionForm.value.image_path,
    () => {
        if (editingMode.value === 'impact') {
            nextTick(() => {
                initializeImpactCanvas();
            });
        }
    },
);

// Watch for changes in hexes and auto-sort them
watch(
    () => missionForm.value.impact_board.hexes,
    () => {
        // Auto-generate QR coordinates for any hex that doesn't have them and re-key using QR coords
        const hexes = missionForm.value.impact_board.hexes;
        const newHexes: { [key: string]: any } = {};
        let hasChanges = false;

        Object.entries(hexes).forEach(([currentKey, hex]) => {
            // Ensure hex has QR coordinates
            if (!hex.qr) {
                hex.qr = convertPixelToQR(hex.coordinates.x, hex.coordinates.y);
                hasChanges = true;
            }

            const qrKey = `${hex.qr.q},${hex.qr.r}`;

            // Check if key needs to be updated to QR format
            if (currentKey !== qrKey) {
                hasChanges = true;
            }

            newHexes[qrKey] = hex;
        });

        if (hasChanges) {
            missionForm.value.impact_board.hexes = newHexes;
            sortHexesByQR();
        }
    },
    { deep: true },
);

// QR Hexagonal Coordinate System Functions (Axial coordinates)
const convertPixelToQR = (x: number, y: number, hexSize: number = 129): { q: number; r: number } => {
    // 10% larger than visual hex size (117 * 1.1 ≈ 129) for more generous QR generation
    // Convert pixel coordinates to QR axial coordinates
    // Assuming flat-top hexagons with the current rotation
    const rotation = ((missionForm.value.impact_board.rotation || 0) * Math.PI) / 180;

    // Adjust for rotation
    const cos_r = Math.cos(rotation);
    const sin_r = Math.sin(rotation);
    const adj_x = x * cos_r + y * sin_r;
    const adj_y = -x * sin_r + y * cos_r;

    // Convert to fractional axial coordinates
    const q = ((Math.sqrt(3) / 3) * adj_x - (1 / 3) * adj_y) / hexSize;
    const r = ((2 / 3) * adj_y) / hexSize;

    // Round to nearest integer coordinates
    return roundQR(q, r);
};

const roundQR = (q: number, r: number): { q: number; r: number } => {
    // Convert to cube coordinates for proper rounding
    const s = -q - r;

    let rq = Math.round(q);
    let rr = Math.round(r);
    let rs = Math.round(s);

    const q_diff = Math.abs(rq - q);
    const r_diff = Math.abs(rr - r);
    const s_diff = Math.abs(rs - s);

    if (q_diff > r_diff && q_diff > s_diff) {
        rq = -rr - rs;
    } else if (r_diff > s_diff) {
        rr = -rq - rs;
    } else {
        rs = -rq - rr;
    }

    // Return just Q and R (S can be calculated as needed)
    return { q: rq, r: rr };
};

const getHexNeighbors = (q: number, r: number): Array<{ q: number; r: number }> => {
    // Six directions for hexagonal neighbors in QR coordinates
    const directions = [
        { q: 1, r: 0 }, // East
        { q: 1, r: -1 }, // Northeast
        { q: 0, r: -1 }, // Northwest
        { q: -1, r: 0 }, // West
        { q: -1, r: 1 }, // Southwest
        { q: 0, r: 1 }, // Southeast
    ];

    return directions.map((dir) => ({
        q: q + dir.q,
        r: r + dir.r,
    }));
};

const findQRCoordForHex = (coordinates: string): string | null => {
    const hexes = missionForm.value.impact_board.hexes;
    // Since we're now using QR coordinates as keys, we can directly check if the key exists
    return hexes[coordinates] ? coordinates : null;
};

const isHexReachable = (targetHex: any): boolean => {
    if (!targetHex.qr) return false;

    const hexes = missionForm.value.impact_board.hexes;

    // Find all starter hexes
    const starters = Object.values(hexes).filter((hex) => hex.isStarter && hex.qr);
    if (starters.length === 0) return true; // If no starters defined, all hexes are reachable

    // BFS to check if target is reachable from any starter
    const visited = new Set<string>();
    const queue = starters.map((hex) => hex.qr!);

    while (queue.length > 0) {
        const current = queue.shift()!;
        const key = `${current.q},${current.r}`;

        if (visited.has(key)) continue;
        visited.add(key);

        // Check if we reached the target
        if (current.q === targetHex.qr.q && current.r === targetHex.qr.r) {
            return true;
        }

        // Add unvisited neighbors that have hexes placed
        const neighbors = getHexNeighbors(current.q, current.r);
        for (const neighbor of neighbors) {
            const neighborKey = `${neighbor.q},${neighbor.r}`;
            if (!visited.has(neighborKey)) {
                const neighborCoord = findQRCoordForHex(neighborKey);
                if (neighborCoord && hexes[neighborCoord]) {
                    queue.push(neighbor);
                }
            }
        }
    }

    return false;
};

const generateQRForAllHexes = () => {
    const hexes = missionForm.value.impact_board.hexes;
    const newHexes: { [key: string]: any } = {};

    // Generate QR coordinates for all hexes and re-key them
    Object.entries(hexes).forEach(([oldCoord, hex]) => {
        if (!hex.qr) {
            hex.qr = convertPixelToQR(hex.coordinates.x, hex.coordinates.y);
        }
        const newKey = `${hex.qr.q},${hex.qr.r}`;
        newHexes[newKey] = hex;
    });

    // Replace the hexes object with the re-keyed version
    missionForm.value.impact_board.hexes = newHexes;
    sortHexesByQR();

    // Update selected hex if it exists
    if (selectedHex.value) {
        const selectedHexObj = Object.values(newHexes).find((hex) => Object.keys(hexes).some((oldKey) => hexes[oldKey] === hex));
        if (selectedHexObj && selectedHexObj.qr) {
            selectedHex.value = `${selectedHexObj.qr.q},${selectedHexObj.qr.r}`;
        }
    }

    drawImpactBoard();
};

const clearAllQR = () => {
    const hexes = missionForm.value.impact_board.hexes;
    const newHexes: { [key: string]: any } = {};

    // Remove QR coordinates and re-key using pixel coordinates
    Object.entries(hexes).forEach(([oldKey, hex]) => {
        delete hex.qr;
        delete hex.isStarter;

        // Use pixel coordinates as key when no QR coordinates exist
        const newKey = `${hex.coordinates.x},${hex.coordinates.y}`;
        newHexes[newKey] = hex;
    });

    missionForm.value.impact_board.hexes = newHexes;

    // Update selected hex if it exists
    if (selectedHex.value) {
        const selectedHexObj = Object.values(newHexes).find((hex) => Object.keys(hexes).some((oldKey) => hexes[oldKey] === hex));
        if (selectedHexObj) {
            selectedHex.value = `${selectedHexObj.coordinates.x},${selectedHexObj.coordinates.y}`;
        }
    }

    drawImpactBoard();
};

// Convert QR coordinates back to pixel coordinates
const convertQRToPixel = (q: number, r: number, hexSize: number = 129): { x: number; y: number } => {
    const rotation = ((missionForm.value.impact_board.rotation || 0) * Math.PI) / 180;

    // Convert QR to pixel coordinates (flat-top hexagons)
    const x = hexSize * (Math.sqrt(3) * q + (Math.sqrt(3) / 2) * r);
    const y = hexSize * ((3 / 2) * r);

    // Apply rotation
    const cos_r = Math.cos(-rotation); // Negative rotation to reverse
    const sin_r = Math.sin(-rotation);
    const rotated_x = x * cos_r - y * sin_r;
    const rotated_y = x * sin_r + y * cos_r;

    return { x: rotated_x, y: rotated_y };
};

// Generate hex grid overlay
const generateHexGrid = () => {
    if (!impactCanvas.value || !missionImage.value) return;

    const canvas = impactCanvas.value;
    const gridRadius = 8; // How many hex rings to generate
    const generatedHexes: Array<{ q: number; r: number; x: number; y: number }> = [];

    // Generate hexes in a radius around center
    for (let q = -gridRadius; q <= gridRadius; q++) {
        for (let r = Math.max(-gridRadius, -q - gridRadius); r <= Math.min(gridRadius, -q + gridRadius); r++) {
            // Use visual hex size (117) instead of the larger QR generation size to eliminate padding
            const pixel = convertQRToPixel(q, r, 117);

            // Offset to center of canvas
            const centerX = canvas.width / 2;
            const centerY = canvas.height / 2;

            generatedHexes.push({
                q,
                r,
                x: centerX + pixel.x,
                y: centerY + pixel.y,
            });
        }
    }

    gridHexes.value = generatedHexes;
    showHexGrid.value = true;
    drawImpactBoard();
};

// Set a hex as the origin (0,0) and recalculate all other coordinates relative to it
const setHexAsOrigin = (hexKey: string) => {
    const targetHex = missionForm.value.impact_board.hexes[hexKey];
    if (!targetHex || !targetHex.qr) return;

    const hexes = missionForm.value.impact_board.hexes;
    const originQ = targetHex.qr.q;
    const originR = targetHex.qr.r;
    const newHexes: { [key: string]: any } = {};

    // Recalculate all hex coordinates relative to the new origin and re-key them
    Object.entries(hexes).forEach(([oldKey, hex]) => {
        if (hex.qr) {
            hex.qr.q = hex.qr.q - originQ;
            hex.qr.r = hex.qr.r - originR;
            const newKey = `${hex.qr.q},${hex.qr.r}`;
            newHexes[newKey] = hex;
        }
    });

    // Replace the hexes object with the re-keyed version
    missionForm.value.impact_board.hexes = newHexes;

    // Update selected hex key if it was the origin hex
    if (selectedHex.value === hexKey) {
        selectedHex.value = '0,0';
    }

    sortHexesByQR();
    drawImpactBoard();
};

// Generate hex grid overlay centered on a specific pixel position
const generateHexGridFromOrigin = (originX: number, originY: number) => {
    if (!impactCanvas.value || !missionImage.value) return;

    const gridRadius = 8; // How many hex rings to generate
    const generatedHexes: Array<{ q: number; r: number; x: number; y: number }> = [];

    // Generate hexes in a radius around the new origin
    for (let q = -gridRadius; q <= gridRadius; q++) {
        for (let r = Math.max(-gridRadius, -q - gridRadius); r <= Math.min(gridRadius, -q + gridRadius); r++) {
            // Use visual hex size (117) instead of the larger QR generation size to eliminate padding
            const pixel = convertQRToPixel(q, r, 117);

            generatedHexes.push({
                q,
                r,
                x: originX + pixel.x,
                y: originY + pixel.y,
            });
        }
    }

    gridHexes.value = generatedHexes;
    showHexGrid.value = true;
};

// Sort hexes by QR coordinates starting at 0,0
const sortHexesByQR = () => {
    const hexes = missionForm.value.impact_board.hexes;
    const sortedEntries = Object.entries(hexes).sort(([keyA], [keyB]) => {
        const [qA, rA] = keyA.split(',').map(Number);
        const [qB, rB] = keyB.split(',').map(Number);

        // Sort by distance from origin (0,0), then by q, then by r
        const distanceA = Math.abs(qA) + Math.abs(rA) + Math.abs(-qA - rA);
        const distanceB = Math.abs(qB) + Math.abs(rB) + Math.abs(-qB - rB);

        if (distanceA !== distanceB) {
            return distanceA - distanceB;
        }

        // If same distance, sort by q coordinate
        if (qA !== qB) {
            return qA - qB;
        }

        // If same q, sort by r coordinate
        return rA - rB;
    });

    // Rebuild the hexes object with sorted keys
    missionForm.value.impact_board.hexes = Object.fromEntries(sortedEntries);
};

// Keyboard event handler
const handleKeyDown = (event: KeyboardEvent) => {
    if (editingMode.value !== 'impact' || !selectedHex.value) return;

    if (event.key === 'Delete' || event.key === 'Backspace') {
        event.preventDefault();
        deleteSelectedHex();
    }
};

// Window resize handler for responsive canvas
const handleWindowResize = () => {
    if (editingMode.value === 'impact' && missionImage.value) {
        resizeImpactCanvas();
        drawImpactBoard();
    }
};

// Initialize component
onMounted(async () => {
    await Promise.all([loadMissionsData(), loadOceanBoardsData()]);

    // Auto-select first mission if available
    if (missionsData.value.length > 0) {
        selectedMissionId.value = missionsData.value[0].id;
    }

    // Add window resize listener
    window.addEventListener('resize', handleWindowResize);

    // Add keyboard event listener
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    // Clean up resize listener
    window.removeEventListener('resize', handleWindowResize);

    // Clean up keyboard listener
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <Head title="Mission Editor" />

    <div class="container mx-auto space-y-6 py-8">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Mission Editor</h1>
                <p class="text-muted-foreground">Edit mission scenarios, goals, and impact boards</p>
            </div>

            <div class="flex items-center gap-4">
                <!-- Save Status -->
                <div
                    v-if="saveStatus"
                    class="text-sm"
                    :class="{
                        'text-green-600': saveStatus.includes('success'),
                        'text-red-600': saveStatus.includes('Error'),
                    }"
                >
                    {{ saveStatus }}
                </div>

                <!-- Save Button -->
                <Button @click="saveMission" :disabled="saving || !selectedMission || !hasUnsavedChanges" variant="default">
                    <span v-if="saving">Saving...</span>
                    <span v-else>Save Mission</span>
                </Button>
            </div>
        </div>

        <!-- Mission Selection -->
        <Card>
            <CardHeader>
                <CardTitle>Select Mission</CardTitle>
                <CardDescription>Choose a mission to edit</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid w-full max-w-sm items-center gap-1.5">
                    <Label for="mission-select">Mission:</Label>
                    <Select v-model="selectedMissionId" :disabled="loading">
                        <SelectTrigger id="mission-select">
                            <SelectValue placeholder="Select a mission..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="mission in availableMissions" :key="mission.id" :value="mission.id">
                                Mission {{ mission.id }}: {{ mission.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div v-if="loading" class="py-4 text-center">
                    <p class="text-muted-foreground">Loading missions...</p>
                </div>
            </CardContent>
        </Card>

        <!-- Main Editor Content -->
        <div v-if="selectedMission" class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            <!-- Left Sidebar - Editor Mode Tabs -->
            <div class="lg:col-span-1">
                <Card>
                    <CardHeader>
                        <CardTitle>Editor Modes</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-2">
                        <Button @click="editingMode = 'info'" :variant="editingMode === 'info' ? 'default' : 'outline'" class="w-full justify-start">
                            Mission Info
                        </Button>
                        <Button
                            @click="editingMode = 'goals'"
                            :variant="editingMode === 'goals' ? 'default' : 'outline'"
                            class="w-full justify-start"
                        >
                            Goals & Coop
                        </Button>
                        <Button
                            @click="editingMode = 'setup'"
                            :variant="editingMode === 'setup' ? 'default' : 'outline'"
                            class="w-full justify-start"
                        >
                            Board Setup
                        </Button>
                        <Button
                            @click="editingMode = 'impact'"
                            :variant="editingMode === 'impact' ? 'default' : 'outline'"
                            class="w-full justify-start"
                        >
                            Impact Board
                        </Button>
                    </CardContent>
                </Card>

                <!-- Mission Image Preview -->
                <Card class="mt-4">
                    <CardHeader>
                        <CardTitle>Mission Preview</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="missionForm.image_path" class="space-y-2">
                            <img :src="missionForm.image_path" :alt="missionForm.name" class="w-full rounded-md border" />
                        </div>
                        <div v-else class="py-8 text-center text-muted-foreground">No image available</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Content - Editor Panels -->
            <div class="lg:col-span-3">
                <!-- Mission Info Editor -->
                <Card v-if="editingMode === 'info'">
                    <CardHeader>
                        <CardTitle>Mission Information</CardTitle>
                        <CardDescription>Edit basic mission details</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid w-full items-center gap-1.5">
                            <Label for="mission-name">Mission Name:</Label>
                            <Input id="mission-name" v-model="missionForm.name" placeholder="Enter mission name..." />
                        </div>

                        <div class="grid w-full items-center gap-1.5">
                            <Label for="mission-description">Description:</Label>
                            <textarea
                                id="mission-description"
                                v-model="missionForm.description"
                                placeholder="Enter mission description..."
                                rows="4"
                                class="flex min-h-[60px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-sm placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                            />
                        </div>

                        <div class="grid w-full items-center gap-1.5">
                            <Label for="image-path">Image Path:</Label>
                            <Input id="image-path" v-model="missionForm.image_path" placeholder="/images/missions/mission-1.jpg" />
                        </div>

                        <div class="grid w-full items-center gap-1.5">
                            <Label>Player Count Support:</Label>
                            <div class="rounded-lg bg-muted/50 p-3">
                                <p class="text-sm text-muted-foreground">
                                    All boards automatically support 1-5 players. Player count configuration has been removed.
                                </p>
                                <div class="mt-2 flex gap-2">
                                    <Badge v-for="count in [1, 2, 3, 4, 5]" :key="count" variant="default">
                                        {{ count }} Player{{ count > 1 ? 's' : '' }}
                                    </Badge>
                                </div>
                            </div>
                        </div>

                        <!-- Max Depth and Max Columns Configuration -->
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="max-depth">Max Depth:</Label>
                                <Input id="max-depth" v-model.number="missionForm.setup.max_depth" type="number" min="1" max="10" placeholder="5" />
                                <p class="text-xs text-muted-foreground">Maximum zone depth for this mission (default: 5)</p>
                            </div>
                            <div class="space-y-2">
                                <Label for="max-columns">Max Columns:</Label>
                                <Input
                                    id="max-columns"
                                    v-model.number="missionForm.setup.max_columns"
                                    type="number"
                                    min="1"
                                    max="10"
                                    placeholder="5"
                                />
                                <p class="text-xs text-muted-foreground">Maximum column count for this mission (default: 5)</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Goals & Cooperative Editor -->
                <Card v-if="editingMode === 'goals'">
                    <CardHeader>
                        <CardTitle>Goals & Cooperative Play</CardTitle>
                        <CardDescription>Configure mission goals and cooperative thresholds</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Mission Goals Section -->
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold">Mission Goals</h3>
                                <Button @click="addNewGoal" variant="outline" size="sm"> Add Goal </Button>
                            </div>

                            <div
                                v-if="missionForm.goals.length === 0"
                                class="rounded-lg border-2 border-dashed py-8 text-center text-muted-foreground"
                            >
                                No goals configured. Click "Add Goal" to create one.
                            </div>

                            <div v-else class="space-y-4">
                                <Card v-for="(goal, index) in missionForm.goals" :key="goal.id" class="relative">
                                    <CardHeader class="pb-3">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <Badge variant="outline">Goal {{ index + 1 }}</Badge>
                                                <Button v-if="index > 0" @click="moveGoal(index, index - 1)" variant="ghost" size="sm"> ↑ </Button>
                                                <Button
                                                    v-if="index < missionForm.goals.length - 1"
                                                    @click="moveGoal(index, index + 1)"
                                                    variant="ghost"
                                                    size="sm"
                                                >
                                                    ↓
                                                </Button>
                                            </div>
                                            <Button @click="removeGoal(index)" variant="ghost" size="sm" class="text-red-500 hover:text-red-700">
                                                ✕
                                            </Button>
                                        </div>
                                    </CardHeader>
                                    <CardContent class="space-y-4">
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                            <div class="space-y-2">
                                                <Label :for="`goal-title-${index}`">Title:</Label>
                                                <Input :id="`goal-title-${index}`" v-model="goal.title" placeholder="Goal title..." />
                                            </div>
                                            <div class="space-y-2">
                                                <Label :for="`goal-type-${index}`">Type:</Label>
                                                <Select v-model="goal.type">
                                                    <SelectTrigger :id="`goal-type-${index}`">
                                                        <SelectValue placeholder="Select goal type..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="sonar_placement">Sonar Placement</SelectItem>
                                                        <SelectItem value="journal_placement">Journal Placement</SelectItem>
                                                        <SelectItem value="conservation_placement">Conservation Placement</SelectItem>
                                                        <SelectItem value="sonar_columns">Sonar in Columns</SelectItem>
                                                        <SelectItem value="vessel_columns">Vessel in Columns</SelectItem>
                                                        <SelectItem value="zone_columns">Zone in Columns</SelectItem>
                                                        <SelectItem value="custom">Custom</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label :for="`goal-description-${index}`">Description:</Label>
                                            <Input :id="`goal-description-${index}`" v-model="goal.description" placeholder="Goal description..." />
                                        </div>

                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-2">
                                                <Label :for="`goal-icon-${index}`">Icon:</Label>
                                                <Select v-model="goal.icon">
                                                    <SelectTrigger :id="`goal-icon-${index}`">
                                                        <SelectValue placeholder="Select icon..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="sonar">Sonar</SelectItem>
                                                        <SelectItem value="journal">Journal</SelectItem>
                                                        <SelectItem value="conserve">Conserve</SelectItem>
                                                        <SelectItem value="vessel">Vessel</SelectItem>
                                                        <SelectItem value="zone">Zone</SelectItem>
                                                        <SelectItem value="discover">Discover</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <Label>Points (1st, 2nd, etc.):</Label>
                                                    <div class="flex gap-1">
                                                        <Button @click="addGoalPoint(index)" variant="ghost" size="sm" type="button"> + </Button>
                                                        <Button
                                                            @click="removeGoalPoint(index, goal.points.length - 1)"
                                                            variant="ghost"
                                                            size="sm"
                                                            type="button"
                                                            :disabled="goal.points.length <= 1"
                                                        >
                                                            -
                                                        </Button>
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap gap-1">
                                                    <div v-for="(point, pointIndex) in goal.points" :key="pointIndex" class="flex items-center gap-1">
                                                        <Label class="text-xs whitespace-nowrap"
                                                            >{{ pointIndex + 1
                                                            }}{{
                                                                pointIndex === 0 ? 'st' : pointIndex === 1 ? 'nd' : pointIndex === 2 ? 'rd' : 'th'
                                                            }}:</Label
                                                        >
                                                        <Input v-model.number="goal.points[pointIndex]" type="number" min="0" class="w-16" />
                                                        <Button
                                                            v-if="goal.points.length > 1"
                                                            @click="removeGoalPoint(index, pointIndex)"
                                                            variant="ghost"
                                                            size="sm"
                                                            type="button"
                                                            class="h-auto p-1 text-red-500 hover:text-red-700"
                                                        >
                                                            ✕
                                                        </Button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cooperative Thresholds -->
                                        <div class="space-y-2">
                                            <Label>Cooperative Thresholds:</Label>
                                            <div class="grid grid-cols-5 gap-2">
                                                <div v-for="players in [1, 2, 3, 4, 5]" :key="players" class="space-y-1">
                                                    <Label class="text-xs">{{ players }}P:</Label>
                                                    <Input
                                                        v-model.number="goal.cooperative_thresholds[players.toString()]"
                                                        type="number"
                                                        min="0"
                                                        class="w-full"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>

                        <Separator />

                        <!-- Overall Cooperative Goals Section -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Overall Cooperative Goals</h3>

                            <div class="space-y-4">
                                <div class="space-y-2">
                                    <Label for="coop-description">Description:</Label>
                                    <Input
                                        id="coop-description"
                                        v-model="missionForm.cooperative_goals.description"
                                        placeholder="Impact Board Goal"
                                    />
                                </div>

                                <div class="space-y-2">
                                    <Label>Impact Board Thresholds:</Label>
                                    <div class="grid grid-cols-5 gap-2">
                                        <div v-for="players in [1, 2, 3, 4, 5]" :key="players" class="space-y-1">
                                            <Label class="text-xs">{{ players }} Player{{ players > 1 ? 's' : '' }}:</Label>
                                            <Input
                                                v-model.number="missionForm.cooperative_goals.impact_board[players.toString()]"
                                                type="number"
                                                min="0"
                                                class="w-full"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Board Setup Editor -->
                <Card v-if="editingMode === 'setup'">
                    <CardHeader>
                        <CardTitle>Ocean Board Setup</CardTitle>
                        <CardDescription>Configure initial board placement and special rules</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Ocean Boards Section -->
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold">Ocean Board Placement</h3>
                                <Button @click="addNewBoard" variant="outline" size="sm"> Add Board </Button>
                            </div>

                            <div
                                v-if="missionForm.setup.ocean_boards.length === 0"
                                class="rounded-lg border-2 border-dashed py-8 text-center text-muted-foreground"
                            >
                                No ocean boards configured. Click "Add Board" to place one.
                            </div>

                            <div v-else class="space-y-4">
                                <Card v-for="(board, index) in missionForm.setup.ocean_boards" :key="index" class="relative">
                                    <CardHeader class="pb-3">
                                        <div class="flex items-center justify-between">
                                            <Badge variant="outline">Board {{ index + 1 }}</Badge>
                                            <Button
                                                @click="removeBoardSetup(index)"
                                                variant="ghost"
                                                size="sm"
                                                class="text-red-500 hover:text-red-700"
                                            >
                                                ✕
                                            </Button>
                                        </div>
                                    </CardHeader>
                                    <CardContent class="space-y-4">
                                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-4">
                                            <!-- Zone Selection -->
                                            <div class="space-y-2">
                                                <Label :for="`board-zone-${index}`">Zone:</Label>
                                                <Select
                                                    v-model="board.zone"
                                                    @update:model-value="
                                                        () => {
                                                            board.id = null;
                                                            board.name = 'Select Board';
                                                        }
                                                    "
                                                >
                                                    <SelectTrigger :id="`board-zone-${index}`">
                                                        <SelectValue placeholder="Select zone..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem v-for="zone in availableZones" :key="zone" :value="zone">
                                                            Zone {{ zone }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <!-- Random Toggle -->
                                            <div class="space-y-2">
                                                <Label class="flex items-center gap-2">
                                                    <input
                                                        v-model="board.is_random"
                                                        type="checkbox"
                                                        class="rounded border-gray-300"
                                                        @change="
                                                            () => {
                                                                if (board.is_random) {
                                                                    board.id = null;
                                                                    board.name = 'Random Board';
                                                                }
                                                            }
                                                        "
                                                    />
                                                    Random Board from Zone {{ board.zone }}
                                                </Label>
                                            </div>

                                            <!-- Launch Board Toggle -->
                                            <div class="space-y-2">
                                                <Label class="flex items-center gap-2">
                                                    <input
                                                        v-model="board.is_launch_board"
                                                        type="checkbox"
                                                        class="rounded border-gray-300 text-green-600 focus:ring-green-500"
                                                        @change="
                                                            () => {
                                                                // Ensure only one launch board at a time
                                                                if (board.is_launch_board) {
                                                                    missionForm.setup.ocean_boards.forEach((otherBoard, otherIndex) => {
                                                                        if (otherIndex !== index) {
                                                                            otherBoard.is_launch_board = false;
                                                                        }
                                                                    });
                                                                }
                                                            }
                                                        "
                                                    />
                                                    <span :class="board.is_launch_board ? 'font-medium text-green-600' : ''"> Launch Board 🚀 </span>
                                                </Label>
                                            </div>

                                            <!-- Board Selection -->
                                            <div v-if="!board.is_random" class="space-y-2">
                                                <Label :for="`board-select-${index}`">Board:</Label>
                                                <Select
                                                    :model-value="board.id"
                                                    @update:model-value="
                                                        (value) => {
                                                            board.id = value;
                                                            updateBoardName(index, value);
                                                        }
                                                    "
                                                >
                                                    <SelectTrigger :id="`board-select-${index}`">
                                                        <SelectValue placeholder="Select board..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem
                                                            v-for="boardOption in boardsByZone[board.zone] || []"
                                                            :key="boardOption.id"
                                                            :value="boardOption.id"
                                                        >
                                                            {{ boardOption.name }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        <!-- Board Preview -->
                                        <div class="space-y-2">
                                            <Label>Preview:</Label>
                                            <div class="flex justify-center">
                                                <div
                                                    class="relative h-48 w-80 overflow-hidden rounded-lg border bg-gray-50 shadow-md dark:bg-gray-900"
                                                >
                                                    <div v-if="board.is_random" class="relative h-full w-full">
                                                        <img
                                                            :src="getBoardImage(null, true, board.zone)"
                                                            :alt="`Zone ${board.zone} Random`"
                                                            class="h-full w-full object-cover"
                                                        />
                                                        <div class="bg-opacity-50 absolute inset-0 flex items-center justify-center bg-black">
                                                            <div class="text-4xl font-bold text-white">?</div>
                                                        </div>
                                                        <div
                                                            class="bg-opacity-75 absolute bottom-2 left-2 rounded bg-black px-2 py-1 text-sm text-white"
                                                        >
                                                            Random Zone {{ board.zone }}
                                                        </div>
                                                    </div>
                                                    <div v-else-if="board.id" class="h-full w-full">
                                                        <img :src="getBoardImage(board.id)" :alt="board.name" class="h-full w-full object-cover" />
                                                        <div
                                                            class="bg-opacity-75 absolute bottom-2 left-2 rounded bg-black px-2 py-1 text-sm text-white"
                                                        >
                                                            {{ board.name }}
                                                        </div>
                                                    </div>
                                                    <div
                                                        v-else
                                                        class="flex h-full items-center justify-center p-4 text-center text-sm text-muted-foreground"
                                                    >
                                                        Select a board to see preview
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Position Controls -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-2">
                                                <Label :for="`board-column-${index}`">Column:</Label>
                                                <Select v-model="board.position.column">
                                                    <SelectTrigger :id="`board-column-${index}`">
                                                        <SelectValue placeholder="Select column..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem v-for="column in availableColumns" :key="column" :value="column">
                                                            Column {{ column }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <div class="space-y-2">
                                                <Label :for="`board-zone-pos-${index}`">Zone Position:</Label>
                                                <Select v-model="board.position.zone">
                                                    <SelectTrigger :id="`board-zone-pos-${index}`">
                                                        <SelectValue placeholder="Select zone..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem v-for="zone in availableZones" :key="zone" :value="zone">
                                                            Zone {{ zone }}
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>

                        <Separator />

                        <!-- Visual Board Layout Preview -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Board Layout Preview</h3>
                            <div class="w-full rounded-lg bg-gray-50 p-6 dark:bg-gray-900">
                                <div v-if="missionForm.setup.ocean_boards.length === 0" class="py-12 text-center text-muted-foreground">
                                    Add boards to see the layout preview
                                </div>
                                <div v-else class="w-full">
                                    <!-- CSS Grid Layout -->
                                    <div :style="previewGridStyles" class="border border-gray-300 dark:border-gray-600">
                                        <!-- Top-left empty cell -->
                                        <div class="bg-gray-200 dark:bg-gray-700"></div>

                                        <!-- Column Headers -->
                                        <div
                                            v-for="col in availableColumns"
                                            :key="col"
                                            class="flex items-center justify-center border-r border-gray-300 bg-gray-200 text-sm font-semibold last:border-r-0 dark:border-gray-600 dark:bg-gray-700"
                                        >
                                            {{ col }}
                                        </div>

                                        <!-- Zone rows -->
                                        <template v-for="zone in availableZones" :key="zone">
                                            <!-- Zone label -->
                                            <div
                                                class="flex items-center justify-center border-b border-gray-300 bg-gray-200 text-sm font-semibold last:border-b-0 dark:border-gray-600 dark:bg-gray-700"
                                            >
                                                {{ zone }}
                                            </div>

                                            <!-- Column cells for this zone -->
                                            <div
                                                v-for="col in availableColumns"
                                                :key="`${col}-${zone}`"
                                                class="relative aspect-[3/2] border-r border-b border-gray-300 bg-white last:border-r-0 last:border-b-0 dark:border-gray-600 dark:bg-gray-800"
                                            >
                                                <!-- Board if placed in this position -->
                                                <template v-for="(board, index) in missionForm.setup.ocean_boards" :key="index">
                                                    <div
                                                        v-if="board.position.column === col && board.position.zone === zone"
                                                        class="absolute inset-1 cursor-pointer rounded transition-all hover:scale-105 hover:shadow-lg"
                                                        @click="selectBoardInPreview(index)"
                                                    >
                                                        <div v-if="board.is_random" class="relative h-full w-full overflow-hidden rounded">
                                                            <img
                                                                :src="getBoardImage(null, true, board.zone)"
                                                                :alt="`Zone ${board.zone} Random`"
                                                                class="h-full w-full object-cover"
                                                            />
                                                            <div
                                                                class="bg-opacity-50 absolute inset-0 flex items-center justify-center rounded bg-black"
                                                            >
                                                                <div class="text-2xl font-bold text-white">?</div>
                                                            </div>
                                                            <div
                                                                class="bg-opacity-75 absolute bottom-1 left-1 rounded bg-black px-1 py-0.5 text-xs text-white"
                                                            >
                                                                Random Z{{ board.zone }}
                                                            </div>
                                                            <!-- Launch Board Indicator -->
                                                            <div
                                                                v-if="board.is_launch_board"
                                                                class="absolute top-1 left-1 rounded bg-green-600 px-1 py-0.5 text-xs font-bold text-white"
                                                            >
                                                                🚀 LAUNCH
                                                            </div>
                                                        </div>
                                                        <div v-else-if="board.id" class="relative h-full w-full overflow-hidden rounded">
                                                            <img
                                                                :src="getBoardImage(board.id)"
                                                                :alt="board.name"
                                                                class="h-full w-full object-cover"
                                                            />
                                                            <div
                                                                class="bg-opacity-75 absolute bottom-1 left-1 max-w-full truncate rounded bg-black px-1 py-0.5 text-xs text-white"
                                                            >
                                                                {{ board.name }}
                                                            </div>
                                                            <div
                                                                class="bg-opacity-75 absolute top-1 right-1 rounded bg-black px-1 py-0.5 text-xs text-white"
                                                            >
                                                                {{ board.position.column }}{{ board.position.zone }}
                                                            </div>
                                                            <!-- Launch Board Indicator -->
                                                            <div
                                                                v-if="board.is_launch_board"
                                                                class="absolute top-1 left-1 rounded bg-green-600 px-1 py-0.5 text-xs font-bold text-white"
                                                            >
                                                                🚀 LAUNCH
                                                            </div>
                                                        </div>
                                                        <div
                                                            v-else
                                                            class="flex h-full items-center justify-center rounded border-2 border-dashed border-gray-300 bg-gray-100 p-2 text-center text-xs text-muted-foreground dark:bg-gray-800"
                                                        >
                                                            Select Board
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <Separator />

                        <!-- Special Rules Section -->
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold">Special Rules</h3>
                                <Button @click="addSpecialRule" variant="outline" size="sm"> Add Rule </Button>
                            </div>

                            <div
                                v-if="missionForm.setup.special_rules.length === 0"
                                class="rounded-lg border-2 border-dashed py-8 text-center text-muted-foreground"
                            >
                                No special rules configured. Click "Add Rule" to create one.
                            </div>

                            <div v-else class="space-y-3">
                                <Card v-for="(rule, index) in missionForm.setup.special_rules" :key="index" class="relative">
                                    <CardContent class="pt-4">
                                        <div class="flex items-start gap-3">
                                            <Badge variant="outline" class="mt-1 min-w-fit">{{ index + 1 }}</Badge>
                                            <textarea
                                                v-model="missionForm.setup.special_rules[index]"
                                                placeholder="Enter special rule..."
                                                rows="2"
                                                class="min-h-[60px] w-full flex-1 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                            />
                                            <Button
                                                @click="removeSpecialRule(index)"
                                                variant="ghost"
                                                size="sm"
                                                class="mt-1 text-red-500 hover:text-red-700"
                                            >
                                                ✕
                                            </Button>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Impact Board Editor -->
                <Card v-if="editingMode === 'impact'">
                    <CardHeader>
                        <CardTitle>Impact Board</CardTitle>
                        <CardDescription>Design the hexagonal impact board layout</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <!-- Hex Controls -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-4">
                                <Button @click="addNewHex" variant="outline" size="sm"> Add Hex </Button>
                                <Button
                                    @click="deleteSelectedHex"
                                    variant="outline"
                                    size="sm"
                                    :disabled="!selectedHex"
                                    class="text-red-600 hover:text-red-700"
                                >
                                    Delete Selected
                                </Button>
                                <Button
                                    @click="isDraggingEnabled = !isDraggingEnabled"
                                    variant="outline"
                                    size="sm"
                                    :class="
                                        isDraggingEnabled ? 'border-green-300 bg-green-50 text-green-600' : 'border-red-300 bg-red-50 text-red-600'
                                    "
                                >
                                    {{ isDraggingEnabled ? 'Dragging: ON' : 'Dragging: OFF' }}
                                </Button>
                                <div v-if="selectedHex" class="text-sm text-muted-foreground">
                                    Selected: {{ selectedHex }}
                                    <span v-if="missionForm.impact_board.hexes[selectedHex]?.qr" class="ml-2 text-xs text-blue-600">
                                        (QR: {{ missionForm.impact_board.hexes[selectedHex].qr.q }},{{
                                            missionForm.impact_board.hexes[selectedHex].qr.r
                                        }})
                                    </span>
                                </div>
                            </div>

                            <!-- Global Hex Rotation -->
                            <div class="flex items-center gap-4 rounded-lg bg-muted/50 p-4">
                                <Label for="hex-rotation" class="text-sm font-medium">Global Hex Rotation:</Label>
                                <div class="flex items-center gap-2">
                                    <Input
                                        id="hex-rotation"
                                        v-model.number="missionForm.impact_board.rotation"
                                        type="number"
                                        min="0"
                                        max="360"
                                        step="15"
                                        class="w-20"
                                        @input="drawImpactBoard"
                                    />
                                    <span class="text-sm text-muted-foreground">degrees</span>
                                </div>
                                <div class="flex gap-1">
                                    <Button
                                        @click="
                                            missionForm.impact_board.rotation = 0;
                                            drawImpactBoard();
                                        "
                                        variant="outline"
                                        size="sm"
                                        :class="{ 'bg-primary text-primary-foreground': missionForm.impact_board.rotation === 0 }"
                                    >
                                        0°
                                    </Button>
                                    <Button
                                        @click="
                                            missionForm.impact_board.rotation = 30;
                                            drawImpactBoard();
                                        "
                                        variant="outline"
                                        size="sm"
                                        :class="{ 'bg-primary text-primary-foreground': missionForm.impact_board.rotation === 30 }"
                                    >
                                        30°
                                    </Button>
                                    <Button
                                        @click="
                                            missionForm.impact_board.rotation = 90;
                                            drawImpactBoard();
                                        "
                                        variant="outline"
                                        size="sm"
                                        :class="{ 'bg-primary text-primary-foreground': missionForm.impact_board.rotation === 90 }"
                                    >
                                        90°
                                    </Button>
                                    <Button
                                        @click="
                                            missionForm.impact_board.rotation = 150;
                                            drawImpactBoard();
                                        "
                                        variant="outline"
                                        size="sm"
                                        :class="{ 'bg-primary text-primary-foreground': missionForm.impact_board.rotation === 150 }"
                                    >
                                        150°
                                    </Button>
                                </div>
                            </div>

                            <!-- QR Coordinate System -->
                            <div
                                class="flex items-center gap-4 rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-950/20"
                            >
                                <Label class="text-sm font-medium">QR Pathfinding System:</Label>
                                <div class="flex gap-2">
                                    <Button
                                        @click="generateQRForAllHexes"
                                        variant="outline"
                                        size="sm"
                                        class="border-blue-300 text-blue-600 hover:bg-blue-50"
                                    >
                                        Generate QR
                                    </Button>
                                    <Button @click="clearAllQR" variant="outline" size="sm" class="border-red-300 text-red-600 hover:bg-red-50">
                                        Clear QR
                                    </Button>
                                </div>
                                <div class="text-xs text-muted-foreground">QR coordinates enable hex-by-hex progression validation</div>
                            </div>
                        </div>

                        <!-- Canvas Container -->
                        <div class="relative w-full overflow-hidden rounded-lg border bg-gray-100 dark:bg-gray-800">
                            <canvas
                                ref="impactCanvas"
                                @mousedown="handleCanvasMouseDown"
                                @mouseup="handleCanvasMouseUp"
                                @mousemove="handleCanvasMouseMove"
                                :class="{
                                    'h-auto max-w-full': true,
                                    'cursor-crosshair': !isDragging,
                                    'cursor-move': isDragging,
                                    'cursor-grab': dragHex && !isDragging,
                                    'cursor-grabbing': isDragging,
                                }"
                            />
                        </div>

                        <!-- Selected Hex Editor -->
                        <div v-if="selectedHex && missionForm.impact_board.hexes[selectedHex]" class="space-y-4">
                            <h3 class="text-lg font-semibold">Edit Selected Hex</h3>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div class="space-y-2">
                                    <Label>Type:</Label>
                                    <Select v-model="missionForm.impact_board.hexes[selectedHex].type" @update:model-value="drawImpactBoard">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select type..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="entry">Entry</SelectItem>
                                            <SelectItem value="standard">Standard</SelectItem>
                                            <SelectItem value="reward">Reward</SelectItem>
                                            <SelectItem value="special">Special</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="space-y-2">
                                    <Label>Points:</Label>
                                    <Input
                                        v-model.number="missionForm.impact_board.hexes[selectedHex].points"
                                        type="number"
                                        min="0"
                                        @input="drawImpactBoard"
                                    />
                                </div>

                                <div class="space-y-2">
                                    <Label>Color:</Label>
                                    <Select v-model="missionForm.impact_board.hexes[selectedHex].color" @update:model-value="drawImpactBoard">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select color..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="blue">Blue</SelectItem>
                                            <SelectItem value="green">Green</SelectItem>
                                            <SelectItem value="gold">Gold</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>X Coordinate:</Label>
                                    <Input
                                        v-model.number="missionForm.impact_board.hexes[selectedHex].coordinates.x"
                                        type="number"
                                        @input="drawImpactBoard"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label>Y Coordinate:</Label>
                                    <Input
                                        v-model.number="missionForm.impact_board.hexes[selectedHex].coordinates.y"
                                        type="number"
                                        @input="drawImpactBoard"
                                    />
                                </div>
                            </div>

                            <!-- QR Coordinates and Starter Status -->
                            <div
                                v-if="missionForm.impact_board.hexes[selectedHex].qr"
                                class="space-y-3 rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-950/20"
                            >
                                <div class="space-y-3">
                                    <Label class="text-sm font-medium">QR Coordinates:</Label>

                                    <!-- Manual QR Coordinate Editing -->
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="space-y-2">
                                            <Label for="qr-q" class="text-xs">Q:</Label>
                                            <Input
                                                id="qr-q"
                                                v-model.number="missionForm.impact_board.hexes[selectedHex].qr.q"
                                                type="number"
                                                class="h-8 text-sm"
                                                @input="drawImpactBoard"
                                            />
                                        </div>
                                        <div class="space-y-2">
                                            <Label for="qr-r" class="text-xs">R:</Label>
                                            <Input
                                                id="qr-r"
                                                v-model.number="missionForm.impact_board.hexes[selectedHex].qr.r"
                                                type="number"
                                                class="h-8 text-sm"
                                                @input="drawImpactBoard"
                                            />
                                        </div>
                                    </div>

                                    <!-- Display calculated S coordinate -->
                                    <div class="text-xs text-muted-foreground">
                                        S = {{ -missionForm.impact_board.hexes[selectedHex].qr.q - missionForm.impact_board.hexes[selectedHex].qr.r }}
                                        (Q + R + S = 0)
                                    </div>

                                    <!-- Auto-generate button -->
                                    <Button
                                        @click="
                                            missionForm.impact_board.hexes[selectedHex].qr = convertPixelToQR(
                                                missionForm.impact_board.hexes[selectedHex].coordinates.x,
                                                missionForm.impact_board.hexes[selectedHex].coordinates.y,
                                            );
                                            drawImpactBoard();
                                        "
                                        variant="outline"
                                        size="sm"
                                        class="text-xs"
                                    >
                                        Auto-Generate from Position
                                    </Button>

                                    <!-- Set as Origin button -->
                                    <Button
                                        @click="setHexAsOrigin(selectedHex)"
                                        variant="outline"
                                        size="sm"
                                        class="border-purple-300 bg-purple-50 text-xs text-purple-600 hover:bg-purple-100"
                                    >
                                        Set as Origin (0,0)
                                    </Button>
                                </div>

                                <div class="flex items-center gap-3">
                                    <input
                                        :id="`starter-${selectedHex}`"
                                        v-model="missionForm.impact_board.hexes[selectedHex].isStarter"
                                        type="checkbox"
                                        class="focus:ring-opacity-50 rounded border-gray-300 text-yellow-600 shadow-sm focus:border-yellow-300 focus:ring focus:ring-yellow-200"
                                        @change="drawImpactBoard"
                                    />
                                    <Label :for="`starter-${selectedHex}`" class="cursor-pointer text-sm">
                                        Starter Node ⭐ (Players can begin here)
                                    </Label>
                                </div>

                                <div
                                    v-if="!isHexReachable(missionForm.impact_board.hexes[selectedHex])"
                                    class="flex items-center gap-1 text-sm text-red-600"
                                >
                                    <span>❌</span>
                                    <span>This hex is not reachable from any starter node</span>
                                </div>

                                <div v-else class="flex items-center gap-1 text-sm text-green-600">
                                    <span>✅</span>
                                    <span>This hex is reachable via pathfinding</span>
                                </div>
                            </div>

                            <!-- Rewards Section -->
                            <div class="space-y-2">
                                <Label>Rewards:</Label>
                                <div v-if="missionForm.impact_board.hexes[selectedHex].rewards.length === 0" class="text-sm text-muted-foreground">
                                    No rewards configured
                                </div>
                                <div v-else class="space-y-2">
                                    <div
                                        v-for="(reward, index) in missionForm.impact_board.hexes[selectedHex].rewards"
                                        :key="index"
                                        class="flex items-center gap-2 rounded border p-2"
                                    >
                                        <div class="flex flex-1 items-center gap-2">
                                            <Select
                                                :model-value="reward"
                                                @update:model-value="(value) => (missionForm.impact_board.hexes[selectedHex].rewards[index] = value)"
                                            >
                                                <SelectTrigger class="w-48">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem v-for="rewardType in standardRewards" :key="rewardType.type" :value="rewardType.type">
                                                        {{ rewardType.label }}
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <Button
                                            @click="missionForm.impact_board.hexes[selectedHex].rewards.splice(index, 1)"
                                            variant="ghost"
                                            size="sm"
                                            class="text-red-500 hover:text-red-700"
                                        >
                                            ✕
                                        </Button>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Select v-model="newRewardType">
                                        <SelectTrigger class="w-48">
                                            <SelectValue placeholder="Select reward type..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="rewardType in standardRewards" :key="rewardType.type" :value="rewardType.type">
                                                {{ rewardType.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <Input v-model.number="newRewardQuantity" type="number" min="1" class="w-20" placeholder="1" />
                                    <Button @click="addReward" variant="outline" size="sm" :disabled="!newRewardType"> Add Reward </Button>
                                </div>
                            </div>
                        </div>

                        <!-- Instructions -->
                        <div class="space-y-1 text-sm text-muted-foreground">
                            <p><strong>Instructions:</strong></p>
                            <p>• Click on the mission image to place new hexes</p>
                            <p>• Click on existing hexes to select and edit them</p>
                            <p>• Drag selected hexes to move them around the board</p>
                            <p>• Press Delete or Backspace to remove the selected hex</p>
                            <p>• Use the global rotation setting to rotate all hexes at once</p>
                            <p>• Click "Generate QR" to create axial coordinates for pathfinding</p>
                            <p>• Manually edit Q/R coordinates if auto-generation needs adjustment</p>
                            <p>• Mark hexes as starter nodes (⭐) to define player entry points</p>
                            <p>• Red ✗ marks show unreachable hexes that need path connections</p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- No Mission Selected State -->
        <div v-else-if="!loading" class="py-12 text-center">
            <p class="text-muted-foreground">Select a mission to begin editing</p>
        </div>
    </div>
</template>
