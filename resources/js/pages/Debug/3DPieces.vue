<template>
    <Head title="Debug: 3D Pieces" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: 3D Pieces
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Three.js 3D Game Pieces</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                All 4 purple game pieces: disc (texture on top only), STL submarine, impact token, and cube.
                            </p>
                        </div>
                        
                        <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                            <div ref="canvasContainer" class="w-full h-[600px] bg-gray-100 dark:bg-gray-900"></div>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>3D Pieces:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Purple player disc: Thicker cylinder with texture on top only</li>
                                <li>Purple submarine: STL model, 25% larger than disc</li>
                                <li>Purple impact token: Hexagonal prism with rotated texture</li>
                                <li>Purple cube: 0.25" solid purple cube</li>
                            </ul>
                            <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                                <p><strong>Controls:</strong></p>
                                <ul class="list-disc list-inside mt-2 space-y-1">
                                    <li>WASD: Pan camera left/right/forward/back</li>
                                    <li>Q/E: Rotate camera around pieces</li>
                                    <li>Arrow Up/Down: Zoom in/out</li>
                                </ul>
                            </div>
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
import * as THREE from 'three';
import { STLLoader } from 'three/examples/jsm/loaders/STLLoader.js';

const canvasContainer = ref(null);

let scene = null;
let camera = null;
let renderer = null;
let animationId = null;

// Camera controls
const keys = {
    w: false, a: false, s: false, d: false,
    q: false, e: false,
    ArrowUp: false, ArrowDown: false
};
const cameraSpeed = 0.1;
const zoomSpeed = 0.1;
const rotationSpeed = 0.02;

// Game piece dimensions (converted from inches to scene units)
const DISC_DIAMETER = 1;
const DISC_THICKNESS = 0.35;
const CUBE_SIZE = 0.25;

// Focus on a single player color for now
const PLAYER_COLOR = 'purple';

// Loaders
const textureLoader = new THREE.TextureLoader();
const stlLoader = new STLLoader();

const initializeThreeJS = () => {
    if (!canvasContainer.value) return;
    
    const containerWidth = canvasContainer.value.offsetWidth;
    const containerHeight = canvasContainer.value.offsetHeight;
    
    // Create scene
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf5f5f5);
    
    // Create camera
    camera = new THREE.PerspectiveCamera(
        75,
        containerWidth / containerHeight,
        0.1,
        1000
    );
    // Zoom in closer to see all 4 pieces in the row
    camera.position.set(0, 3, 5);
    camera.lookAt(0, 0, 0);
    
    // Create renderer
    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(containerWidth, containerHeight);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    canvasContainer.value.appendChild(renderer.domElement);
    
    // Add lighting
    addLighting();
    
    // Create game pieces
    createGamePieces();
    
    // Start animation loop
    animate();
};

const addLighting = () => {
    // Ambient light for overall illumination
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.4);
    scene.add(ambientLight);
    
    // Directional light for shadows and depth
    const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
    directionalLight.position.set(5, 10, 5);
    directionalLight.castShadow = true;
    directionalLight.shadow.mapSize.width = 2048;
    directionalLight.shadow.mapSize.height = 2048;
    directionalLight.shadow.camera.near = 0.5;
    directionalLight.shadow.camera.far = 50;
    directionalLight.shadow.camera.left = -10;
    directionalLight.shadow.camera.right = 10;
    directionalLight.shadow.camera.top = 10;
    directionalLight.shadow.camera.bottom = -10;
    scene.add(directionalLight);
    
    // Point light for additional highlighting
    const pointLight = new THREE.PointLight(0xffffff, 0.3, 100);
    pointLight.position.set(-5, 5, 3);
    scene.add(pointLight);
};

const createGamePieces = () => {
    // Arrange pieces in a single row, evenly spaced
    const spacing = 2;
    let xOffset = -3; // Start position for 4 pieces centered
    
    // Create all piece types for the single player color
    createPlayerDisc(xOffset, 0, 0, PLAYER_COLOR);
    xOffset += spacing;
    
    createSubmarinePiece(xOffset, 0, 0, PLAYER_COLOR);
    xOffset += spacing;
    
    createImpactPiece(xOffset, 0, 0, PLAYER_COLOR);
    xOffset += spacing;
    
    createCube(xOffset, 0, 0, PLAYER_COLOR);
};

const createPlayerDisc = (x, y, z, color) => {
    const geometry = new THREE.CylinderGeometry(
        DISC_DIAMETER / 2,
        DISC_DIAMETER / 2,
        DISC_THICKNESS,
        32
    );
    
    // Load the disc texture
    const texture = textureLoader.load(`/images/player/${color}/disc-${color}.png`);
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;
    
    // Create materials array for different faces of the cylinder
    const materials = [
        new THREE.MeshPhongMaterial({ color: 0x8b5cf6, shininess: 0, specular: 0x000000 }), // side face - purple (matte)
        new THREE.MeshPhongMaterial({ map: texture, shininess: 0, specular: 0x000000 }),    // top face - texture (matte)
        new THREE.MeshPhongMaterial({ color: 0x8b5cf6, shininess: 0, specular: 0x000000 })  // bottom face - purple (matte)
    ];
    
    const disc = new THREE.Mesh(geometry, materials);
    disc.position.set(x, y, z);
    disc.castShadow = true;
    disc.receiveShadow = true;
    
    // Keep pieces flat for now (no rotation)
    
    scene.add(disc);
};

const createSubmarinePiece = (x, y, z, color) => {
    // Load the STL file and create purple submarine
    stlLoader.load('/images/Red Submarine Player.stl', function (geometry) {
        // Center the geometry
        geometry.center();
        
        // Calculate the geometry bounds to determine current size
        geometry.computeBoundingBox();
        const bbox = geometry.boundingBox;
        const currentWidth = bbox.max.x - bbox.min.x;
        
        // Scale to match player disc diameter (1") + 25% bigger
        const targetWidth = DISC_DIAMETER * 1.25;
        const scale = targetWidth / currentWidth;
        geometry.scale(scale, scale, scale);
        
        // Create purple material
        const material = new THREE.MeshPhongMaterial({
            color: 0x8b5cf6, // Purple color
            shininess: 0,
            specular: 0x000000
        });
        
        const submarine = new THREE.Mesh(geometry, material);
        submarine.position.set(x, y, z);
        submarine.castShadow = true;
        submarine.receiveShadow = true;
        
        // Rotate 90 degrees clockwise around X axis
        submarine.rotation.x = -Math.PI / 2;
        
        scene.add(submarine);
    }, function (progress) {
        console.log('STL loading progress:', progress);
    }, function (error) {
        console.error('Error loading STL:', error);
        // Fallback to basic geometry if STL fails to load
        createBasicSubmarine(x, y, z, color);
    });
};

// Fallback function in case STL loading fails
const createBasicSubmarine = (x, y, z, color) => {
    const geometry = new THREE.BoxGeometry(DISC_DIAMETER * 0.8, DISC_THICKNESS, DISC_DIAMETER * 0.3);
    const material = new THREE.MeshPhongMaterial({ color: 0x8b5cf6 });
    const submarine = new THREE.Mesh(geometry, material);
    submarine.position.set(x, y, z);
    submarine.castShadow = true;
    submarine.receiveShadow = true;
    scene.add(submarine);
};

const createImpactPiece = (x, y, z, color) => {
    // Create hexagonal prism using BufferGeometry
    const geometry = createHexagonalPrism(DISC_DIAMETER / 2.5, DISC_THICKNESS);
    
    // Load the impact texture
    const texture = textureLoader.load(`/images/player/${color}/impact-${color}.png`);
    
    // Create materials array: [sides/bottom, top]
    const materials = [
        new THREE.MeshPhongMaterial({ color: 0x8b5cf6, shininess: 0, specular: 0x000000 }), // Purple for sides and bottom (matte)
        new THREE.MeshPhongMaterial({ map: texture, shininess: 0, specular: 0x000000 }) // Texture for top (matte)
    ];
    
    const impact = new THREE.Mesh(geometry, materials);
    impact.position.set(x, y, z);
    impact.castShadow = true;
    impact.receiveShadow = true;
    
    scene.add(impact);
};

const createHexagonalPrism = (radius, height) => {
    const geometry = new THREE.BufferGeometry();
    
    // Create vertices for hexagonal prism
    const vertices = [];
    const indices = [];
    const uvs = [];
    
    const halfHeight = height / 2;
    
    // Generate hexagon vertices for top and bottom
    const hexVertices = [];
    for (let i = 0; i < 6; i++) {
        const angle = (i * Math.PI * 2) / 6;
        hexVertices.push({
            x: Math.cos(angle) * radius,
            z: Math.sin(angle) * radius
        });
    }
    
    // Add center vertices for top and bottom
    vertices.push(0, halfHeight, 0);  // Top center (index 0)
    vertices.push(0, -halfHeight, 0); // Bottom center (index 1)
    
    // Add hexagon vertices for top face (indices 2-7)
    for (let i = 0; i < 6; i++) {
        vertices.push(hexVertices[i].x, halfHeight, hexVertices[i].z);
    }
    
    // Add hexagon vertices for bottom face (indices 8-13)
    for (let i = 0; i < 6; i++) {
        vertices.push(hexVertices[i].x, -halfHeight, hexVertices[i].z);
    }
    
    // Create top face triangles (center + edges) - Material group 1 (texture)
    // Fixed winding order for upward-facing triangles
    const topFaceStart = indices.length / 3;
    for (let i = 0; i < 6; i++) {
        const next = (i + 1) % 6;
        indices.push(0, 2 + next, 2 + i); // Reversed winding for correct normal direction
    }
    const topFaceCount = (indices.length / 3) - topFaceStart;
    
    // Create bottom face triangles (center + edges) - Material group 0 (purple)
    const bottomFaceStart = indices.length / 3;
    for (let i = 0; i < 6; i++) {
        const next = (i + 1) % 6;
        indices.push(1, 8 + next, 8 + i);
    }
    const bottomFaceCount = (indices.length / 3) - bottomFaceStart;
    
    // Create side faces (quads made of two triangles each) - Material group 0 (purple)
    const sideFaceStart = indices.length / 3;
    for (let i = 0; i < 6; i++) {
        const next = (i + 1) % 6;
        const topCurrent = 2 + i;
        const topNext = 2 + next;
        const bottomCurrent = 8 + i;
        const bottomNext = 8 + next;
        
        // Two triangles per side face (fixed winding for outward-facing normals)
        indices.push(topCurrent, topNext, bottomCurrent);
        indices.push(topNext, bottomNext, bottomCurrent);
    }
    const sideFaceCount = (indices.length / 3) - sideFaceStart;
    
    // Create proper UV coordinates for texture mapping
    // Top center (index 0)
    uvs.push(0.5, 0.5);
    // Bottom center (index 1)
    uvs.push(0.5, 0.5);
    
    // Top hexagon vertices (indices 2-7) - map to texture properly
    for (let i = 0; i < 6; i++) {
        const angle = (i * Math.PI * 2) / 6;
        const u = 0.5 + Math.cos(angle) * 0.4;
        const v = 0.5 + Math.sin(angle) * 0.4;
        uvs.push(u, v);
    }
    
    // Bottom hexagon vertices (indices 8-13) - simple mapping
    for (let i = 0; i < 6; i++) {
        uvs.push(0.5, 0.5);
    }
    
    // Set geometry attributes
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(vertices, 3));
    geometry.setIndex(indices);
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    
    // Add material groups for different faces
    geometry.addGroup(bottomFaceStart * 3, bottomFaceCount * 3, 0); // Bottom face uses material 0 (purple)
    geometry.addGroup(sideFaceStart * 3, sideFaceCount * 3, 0);     // Side faces use material 0 (purple)  
    geometry.addGroup(topFaceStart * 3, topFaceCount * 3, 1);       // Top face uses material 1 (texture)
    
    // Compute normals for proper lighting
    geometry.computeVertexNormals();
    
    return geometry;
};

const createCube = (x, y, z, color) => {
    const geometry = new THREE.BoxGeometry(CUBE_SIZE, CUBE_SIZE, CUBE_SIZE);
    
    // Use solid colors for cubes based on player color
    const colorMap = {
        purple: 0x8b5cf6,
        red: 0xef4444,
        white: 0xf8fafc,
        yellow: 0xeab308
    };
    
    const material = new THREE.MeshPhongMaterial({
        color: colorMap[color],
        shininess: 0,
        specular: 0x000000
    });
    
    const cube = new THREE.Mesh(geometry, material);
    cube.position.set(x, y, z);
    cube.castShadow = true;
    cube.receiveShadow = true;
    
    // Keep pieces flat for now (no rotation)
    
    scene.add(cube);
};

const animate = () => {
    animationId = requestAnimationFrame(animate);
    
    // Handle camera controls
    updateCameraControls();
    
    // Render the scene
    renderer.render(scene, camera);
};

const updateCameraControls = () => {
    if (!camera) return;
    
    // WASD panning
    if (keys.w) camera.position.z -= cameraSpeed;
    if (keys.s) camera.position.z += cameraSpeed;
    if (keys.a) camera.position.x -= cameraSpeed;
    if (keys.d) camera.position.x += cameraSpeed;
    
    // QE rotation around Y axis
    if (keys.q) {
        const x = camera.position.x;
        const z = camera.position.z;
        camera.position.x = x * Math.cos(rotationSpeed) - z * Math.sin(rotationSpeed);
        camera.position.z = x * Math.sin(rotationSpeed) + z * Math.cos(rotationSpeed);
    }
    if (keys.e) {
        const x = camera.position.x;
        const z = camera.position.z;
        camera.position.x = x * Math.cos(-rotationSpeed) - z * Math.sin(-rotationSpeed);
        camera.position.z = x * Math.sin(-rotationSpeed) + z * Math.cos(-rotationSpeed);
    }
    
    // Arrow keys for zoom (move camera closer/farther)
    if (keys.ArrowUp) {
        const direction = new THREE.Vector3();
        camera.getWorldDirection(direction);
        camera.position.add(direction.multiplyScalar(zoomSpeed));
    }
    if (keys.ArrowDown) {
        const direction = new THREE.Vector3();
        camera.getWorldDirection(direction);
        camera.position.add(direction.multiplyScalar(-zoomSpeed));
    }
    
    // Always look at the center
    camera.lookAt(0, 0, 0);
};

const handleKeyDown = (event) => {
    if (keys.hasOwnProperty(event.key)) {
        keys[event.key] = true;
        event.preventDefault();
    }
};

const handleKeyUp = (event) => {
    if (keys.hasOwnProperty(event.key)) {
        keys[event.key] = false;
        event.preventDefault();
    }
};

const handleResize = () => {
    if (camera && renderer && canvasContainer.value) {
        const containerWidth = canvasContainer.value.offsetWidth;
        const containerHeight = canvasContainer.value.offsetHeight;
        
        camera.aspect = containerWidth / containerHeight;
        camera.updateProjectionMatrix();
        
        renderer.setSize(containerWidth, containerHeight);
    }
};

onMounted(() => {
    initializeThreeJS();
    window.addEventListener('resize', handleResize);
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('keyup', handleKeyUp);
});

onUnmounted(() => {
    if (animationId) {
        cancelAnimationFrame(animationId);
    }
    
    if (renderer) {
        renderer.dispose();
    }
    
    window.removeEventListener('resize', handleResize);
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('keyup', handleKeyUp);
});
</script>