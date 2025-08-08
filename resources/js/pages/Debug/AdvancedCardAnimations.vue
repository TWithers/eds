<template>
    <Head title="Debug: Advanced Card Animations" />

    <AppLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Debug: Advanced Card Animations (Konva.js)
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4">
                            <h3 class="text-lg font-medium mb-2">Konva.js Journal Card Animation</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                Click on cards in the deck to flip and move them to open spots. Click on dive tokens to flip them over. Features smooth 2D animations with lift, flip, translate, and settle phases.
                            </p>
                        </div>
                        
                        <!-- Konva.js Canvas Container -->
                        <div class="flex justify-center items-center">
                            <div 
                                ref="canvasContainer" 
                                class="w-full h-[600px] bg-gradient-to-b from-green-50 to-green-100 dark:from-green-900 dark:to-green-800 rounded-lg shadow-inner border-2 border-green-200 dark:border-green-700"
                                style="background: radial-gradient(ellipse at center, #22c55e 0%, #16a34a 50%, #15803d 100%);"
                            ></div>
                        </div>
                        
                        <div class="mt-4 flex justify-center gap-4">
                            <button 
                                @click="resetAllCards" 
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-200"
                                :disabled="isAnimating"
                            >
                                Reset All Cards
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
                                <p>Cards in deck: {{ cardsInDeck }}</p>
                                <p>Cards placed: {{ cardsPlaced }}</p>
                                <p>Dive tokens in deck: {{ diveTokensInDeck }}</p>
                                <p>Currently animating: {{ isAnimating ? 'Yes' : 'No' }}</p>
                                <p>Open slots available: {{ availableSlots }}</p>
                                <p>Mouse position: {{ mousePos.x }}, {{ mousePos.y }}</p>
                            </div>
                        </div>
                        
                        <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            <p><strong>Animation Features:</strong></p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Smooth 2D card physics with lift, flip, translate, and settle phases</li>
                                <li>Curved trajectories from deck to target positions using Konva animations</li>
                                <li>Click detection with hover effects</li>
                                <li>Card flip animation showing back/front textures</li>
                                <li>Stacked deck with proper card layering</li>
                                <li>10 unique journal cards with individual images</li>
                                <li>4 circular dive tokens with random front images and flip animations</li>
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
const cardsInDeck = ref(10);
const cardsPlaced = ref(0);
const availableSlots = ref(4);
const diveTokensInDeck = ref(4);
const mousePos = ref({ x: 0, y: 0 });

// Konva objects
let stage, layer, deckLayer, animationLayer;
let cards = [];
let diveTokens = [];
let cardImages = {};
let diveTokenImages = {};

// Canvas dimensions
const CANVAS_WIDTH = 1000;
const CANVAS_HEIGHT = 600;

// Card constants
const CARD_WIDTH = 120;
const CARD_HEIGHT = 180;
const TOKEN_SIZE = 100; // Circular dive tokens
const DECK_SPACING = 3;
const ANIMATION_DURATION = 1000; // milliseconds

// Positions
const DECK_POSITION = { x: 100, y: 250 };
const DIVE_TOKEN_POSITION = { x: 100, y: 400 };
const OPEN_SLOTS = [
    { x: 400, y: 200 }, { x: 550, y: 200 }, 
    { x: 400, y: 350 }, { x: 550, y: 350 }
];
const FLIPPED_TOKEN_POSITIONS = [
    { x: 700, y: 200 }, { x: 820, y: 200 },
    { x: 700, y: 320 }, { x: 820, y: 320 }
];

// Available journal cards (first 10)
const journalCards = [
    '1-organic-casing-for-deep-sea-exploration.jpg',
    '2-uncharted-deep-sea-organic-life.jpg',
    '3-optimizing-multi-team-discovery-announcements.jpg',
    '4-effective-communication-of-ecosystemic-risk.jpg',
    '5-extending-conservation-area-of-effectiveness.jpg',
    '6-mobile-techniques-for-underwater-exploration.jpg',
    '7-understanding-oceanic-shifts.jpg',
    '8-reef-photography-with-swarm-camera-systems.jpg',
    '9-improving-working-environments-for-marine-studies.jpg',
    '10-the-rising-tide-of-achievement.jpg'
];

// Available dive tokens
const diveTokenFronts = [
    'dive-token-1-2.jpg',
    'dive-token-2-2.jpg',
    'dive-token-3-6.jpg',
    'dive-token-4-2.jpg',
    'dive-token-5-2.jpg',
    'dive-token-6-4.jpg',
    'dive-token-7-2.jpg',
    'dive-token-8-4.jpg',
    'dive-token-9-4.jpg',
    'dive-token-10-4.jpg',
    'dive-token-11-2.jpg',
    'dive-token-12-2.jpg'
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
    layer = new Konva.Layer(); // Main layer for static elements
    deckLayer = new Konva.Layer(); // Layer for deck cards
    animationLayer = new Konva.Layer(); // Layer for animating cards
    
    stage.add(layer);
    stage.add(deckLayer);
    stage.add(animationLayer);

    // Load all card images
    await loadCardImages();
    
    // Load all dive token images
    await loadDiveTokenImages();
    
    // Create cards and dive tokens
    createCards();
    createDiveTokens();
    
    // Setup event listeners
    setupEventListeners();
    
    // Draw initial state
    deckLayer.draw();
};

const loadCardImages = async () => {
    // Load card back
    cardImages.back = await loadImage('/images/journals/journal-back.jpg');
    
    // Load individual card fronts
    for (let i = 0; i < journalCards.length; i++) {
        cardImages[`front_${i}`] = await loadImage(`/images/journals/${journalCards[i]}`);
    }
};

const loadDiveTokenImages = async () => {
    // Load dive token back
    diveTokenImages.back = await loadImage('/images/dive-tokens/dive-token.jpg');
    
    // Load individual dive token fronts
    for (let i = 0; i < diveTokenFronts.length; i++) {
        diveTokenImages[`front_${i}`] = await loadImage(`/images/dive-tokens/${diveTokenFronts[i]}`);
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

const createCards = () => {
    cards = [];
    
    for (let i = 0; i < 10; i++) {
        // Create card shape
        const card = new Konva.Image({
            x: DECK_POSITION.x,
            y: DECK_POSITION.y - (i * DECK_SPACING),
            width: CARD_WIDTH,
            height: CARD_HEIGHT,
            image: cardImages.back,
            cornerRadius: 8,
            shadowColor: 'black',
            shadowOpacity: 0.3,
            shadowOffsetX: 2,
            shadowOffsetY: 2,
            shadowBlur: 5,
        });

        // Card properties
        card.cardData = {
            id: i,
            cardNumber: i + 1,
            isInDeck: true,
            isAnimating: false,
            targetSlot: -1,
            frontImage: cardImages[`front_${i}`],
            backImage: cardImages.back,
            originalPosition: { x: DECK_POSITION.x, y: DECK_POSITION.y - (i * DECK_SPACING) }
        };

        // Add hover effects
        card.on('mouseenter', () => {
            if (!card.cardData.isAnimating && card.cardData.isInDeck) {
                stage.container().style.cursor = 'pointer';
                card.to({
                    scaleX: 1.05,
                    scaleY: 1.05,
                    duration: 0.1
                });
                deckLayer.draw();
            }
        });

        card.on('mouseleave', () => {
            if (!card.cardData.isAnimating && card.cardData.isInDeck) {
                stage.container().style.cursor = 'default';
                card.to({
                    scaleX: 1,
                    scaleY: 1,
                    duration: 0.1
                });
                deckLayer.draw();
            }
        });

        // Add click handler
        card.on('click', () => {
            if (!card.cardData.isAnimating && card.cardData.isInDeck) {
                animateCardToSlot(card);
            }
        });

        cards.push(card);
        deckLayer.add(card);
    }
    
    // Sort cards by z-index so top card is clickable (highest ID on top)
    deckLayer.children.sort((a, b) => a.cardData.id - b.cardData.id);
    
    // Make sure only the top card is clickable at any time
    updateDeckClickability();
};

const createDiveTokens = () => {
    diveTokens = [];
    
    for (let i = 0; i < 4; i++) {
        // Pick a random front image for each dive token
        const randomFrontIndex = Math.floor(Math.random() * diveTokenFronts.length);
        
        // Create dive token shape (circular)
        const token = new Konva.Image({
            x: DIVE_TOKEN_POSITION.x,
            y: DIVE_TOKEN_POSITION.y - (i * DECK_SPACING),
            width: TOKEN_SIZE,
            height: TOKEN_SIZE,
            image: diveTokenImages.back,
            cornerRadius: TOKEN_SIZE / 2, // Make it circular
            shadowColor: 'black',
            shadowOpacity: 0.3,
            shadowOffsetX: 2,
            shadowOffsetY: 2,
            shadowBlur: 5,
        });

        // Token properties
        token.tokenData = {
            id: i,
            tokenNumber: i + 1,
            isInDeck: true,
            isAnimating: false,
            frontImage: diveTokenImages[`front_${randomFrontIndex}`],
            backImage: diveTokenImages.back,
            originalPosition: { x: DIVE_TOKEN_POSITION.x, y: DIVE_TOKEN_POSITION.y - (i * DECK_SPACING) },
            isFlipped: false,
            targetSlot: -1
        };

        // Add hover effects
        token.on('mouseenter', () => {
            if (!token.tokenData.isAnimating && token.tokenData.isInDeck) {
                stage.container().style.cursor = 'pointer';
                token.to({
                    scaleX: 1.05,
                    scaleY: 1.05,
                    duration: 0.1
                });
                deckLayer.draw();
            }
        });

        token.on('mouseleave', () => {
            if (!token.tokenData.isAnimating && token.tokenData.isInDeck) {
                stage.container().style.cursor = 'default';
                token.to({
                    scaleX: 1,
                    scaleY: 1,
                    duration: 0.1
                });
                deckLayer.draw();
            }
        });

        // Add click handler
        token.on('click', () => {
            if (!token.tokenData.isAnimating && token.tokenData.isInDeck && !token.tokenData.isFlipped) {
                flipDiveToken(token);
            }
        });

        diveTokens.push(token);
        deckLayer.add(token);
    }
    
    // Sort tokens by z-index so top token is clickable
    updateDiveTokenClickability();
};

const updateDiveTokenClickability = () => {
    // Enable interaction only on the top unflipped token in deck
    const unflippedTokens = diveTokens.filter(token => token.tokenData.isInDeck && !token.tokenData.isFlipped);
    
    diveTokens.forEach(token => {
        token.listening(false); // Disable all interactions first
    });
    
    if (unflippedTokens.length > 0) {
        // Find the top token (highest Y position = lowest in stack)
        const topToken = unflippedTokens.reduce((top, token) => 
            token.y() < top.y() ? token : top
        );
        topToken.listening(true); // Enable interactions only on top token
    }
    
    deckLayer.draw();
};

const flipDiveToken = (token) => {
    if (token.tokenData.isAnimating || !token.tokenData.isInDeck || token.tokenData.isFlipped) return;
    
    // Find next available position for flipped token
    const flippedTokens = diveTokens.filter(t => t.tokenData.isFlipped && t.tokenData.targetSlot !== -1);
    const availableSlotIndex = FLIPPED_TOKEN_POSITIONS.findIndex((slot, index) => 
        !diveTokens.some(t => t.tokenData.targetSlot === index)
    );
    
    if (availableSlotIndex === -1) {
        // No slots available - token should just flip in place
        console.log('No available slots for flipped tokens');
        return;
    }
    
    const targetPosition = FLIPPED_TOKEN_POSITIONS[availableSlotIndex];
    
    // Update token state
    token.tokenData.isAnimating = true;
    token.tokenData.isFlipped = true;
    token.tokenData.isInDeck = false;
    token.tokenData.targetSlot = availableSlotIndex;
    diveTokensInDeck.value--;
    isAnimating.value = true;
    
    // Move token to animation layer for proper z-index
    token.moveTo(animationLayer);
    
    // Reset any hover effects
    token.scaleX(1);
    token.scaleY(1);
    
    // Animation sequence similar to cards
    const startPos = { x: token.x(), y: token.y() };
    const liftHeight = 20;
    
    // Phase 1: Lift up
    token.to({
        y: startPos.y - liftHeight,
        scaleX: 1.1,
        scaleY: 1.1,
        duration: 0.15,
        onFinish: () => {
            // Phase 2: Flip and translate
            const flipAnimation = new Konva.Animation((frame) => {
                const progress = Math.min(frame.time / (ANIMATION_DURATION * 0.5), 1);
                
                // Flip effect using scaleX
                const scaleX = Math.cos(progress * Math.PI);
                token.scaleX(1.1 * Math.abs(scaleX));
                
                // Change image halfway through flip
                if (progress > 0.5 && token.image() === token.tokenData.backImage) {
                    token.image(token.tokenData.frontImage);
                }
                
                // Translate position
                token.x(startPos.x + (targetPosition.x - startPos.x) * progress);
                token.y((startPos.y - liftHeight) + (targetPosition.y - liftHeight - startPos.y) * progress);
                
                if (progress >= 1) {
                    flipAnimation.stop();
                    
                    // Phase 3: Settle down
                    token.to({
                        y: targetPosition.y,
                        scaleX: 1,
                        scaleY: 1,
                        duration: 0.25,
                        easing: Konva.Easings.BounceEaseOut,
                        onFinish: () => {
                            // Animation complete
                            token.tokenData.isAnimating = false;
                            isAnimating.value = false;
                            
                            // Move back to main layer
                            token.moveTo(layer);
                            layer.draw();
                            
                            // Update dive token clickability for next token
                            updateDiveTokenClickability();
                        }
                    });
                }
            }, animationLayer);
            
            flipAnimation.start();
        }
    });
    
    deckLayer.draw();
    animationLayer.draw();
};

const updateDeckClickability = () => {
    // Enable interaction only on the top card in deck
    const deckCards = cards.filter(card => card.cardData.isInDeck);
    deckCards.forEach(card => {
        card.listening(false); // Disable all interactions first
    });
    
    if (deckCards.length > 0) {
        // Find the top card (highest Y position = lowest in stack)
        const topCard = deckCards.reduce((top, card) => 
            card.y() < top.y() ? card : top
        );
        topCard.listening(true); // Enable interactions only on top card
    }
    
    deckLayer.draw();
};

const setupEventListeners = () => {
    stage.on('mousemove', (e) => {
        const pos = stage.getPointerPosition();
        mousePos.value = { x: Math.round(pos.x), y: Math.round(pos.y) };
    });
};

const shakeDeck = () => {
    const deckCards = cards.filter(card => card.cardData.isInDeck);
    if (deckCards.length === 0) return;
    
    deckCards.forEach(card => {
        const originalX = card.x();
        card.to({
            x: originalX + 10,
            duration: 0.1,
            onFinish: () => {
                card.to({
                    x: originalX - 10,
                    duration: 0.1,
                    onFinish: () => {
                        card.to({
                            x: originalX,
                            duration: 0.1
                        });
                    }
                });
            }
        });
    });
    deckLayer.draw();
};

const animateCardToSlot = (card) => {
    // Check if we already have 4 cards placed
    const placedCards = cards.filter(c => !c.cardData.isInDeck && c.cardData.targetSlot !== -1);
    if (placedCards.length >= 4) {
        shakeDeck();
        return;
    }
    
    // Find next available slot
    const availableSlotIndex = OPEN_SLOTS.findIndex((slot, index) => 
        !cards.some(c => c.cardData.targetSlot === index)
    );
    
    if (availableSlotIndex === -1) {
        shakeDeck();
        return;
    }
    
    const targetSlot = OPEN_SLOTS[availableSlotIndex];
    
    // Update card state
    card.cardData.isAnimating = true;
    card.cardData.isInDeck = false;
    card.cardData.targetSlot = availableSlotIndex;
    isAnimating.value = true;
    
    // Move card to animation layer for proper z-index
    card.moveTo(animationLayer);
    
    // Reset any hover effects
    card.scaleX(1);
    card.scaleY(1);
    
    // Animation sequence
    const startPos = { x: card.x(), y: card.y() };
    const liftHeight = 30;
    
    // Phase 1: Lift up
    card.to({
        y: startPos.y - liftHeight,
        scaleX: 1.1,
        scaleY: 1.1,
        duration: 0.15,
        onFinish: () => {
            // Phase 2: Flip and translate
            const flipAnimation = new Konva.Animation((frame) => {
                const progress = Math.min(frame.time / (ANIMATION_DURATION * 0.5), 1);
                
                // Flip effect using scaleX
                const scaleX = Math.cos(progress * Math.PI);
                card.scaleX(1.1 * Math.abs(scaleX));
                
                // Change image halfway through flip
                if (progress > 0.5 && card.image() === card.cardData.backImage) {
                    card.image(card.cardData.frontImage);
                }
                
                // Translate position
                card.x(startPos.x + (targetSlot.x - startPos.x) * progress);
                card.y((startPos.y - liftHeight) + (targetSlot.y - liftHeight - startPos.y) * progress);
                
                if (progress >= 1) {
                    flipAnimation.stop();
                    
                    // Phase 3: Settle down
                    card.to({
                        y: targetSlot.y,
                        scaleX: 1,
                        scaleY: 1,
                        duration: 0.25,
                        easing: Konva.Easings.BounceEaseOut,
                        onFinish: () => {
                            // Animation complete
                            card.cardData.isAnimating = false;
                            isAnimating.value = false;
                            
                            // Update counters
                            cardsInDeck.value--;
                            cardsPlaced.value++;
                            availableSlots.value--;
                            
                            // Move back to main layer and add click handler for placed cards
                            card.moveTo(layer);
                            
                            // Add click handler for placed cards to move to hand
                            card.off('click'); // Remove deck click handler
                            card.on('click', () => {
                                if (!card.cardData.isAnimating) {
                                    moveCardToHand(card);
                                }
                            });
                            
                            // Add hover effect for placed cards
                            card.on('mouseenter', () => {
                                if (!card.cardData.isAnimating) {
                                    stage.container().style.cursor = 'pointer';
                                    card.to({
                                        scaleX: 1.05,
                                        scaleY: 1.05,
                                        duration: 0.1
                                    });
                                    layer.draw();
                                }
                            });
                            
                            card.on('mouseleave', () => {
                                if (!card.cardData.isAnimating) {
                                    stage.container().style.cursor = 'default';
                                    card.to({
                                        scaleX: 1,
                                        scaleY: 1,
                                        duration: 0.1
                                    });
                                    layer.draw();
                                }
                            });
                            
                            layer.draw();
                            
                            // Update deck clickability for next card
                            updateDeckClickability();
                        }
                    });
                }
            }, animationLayer);
            
            flipAnimation.start();
        }
    });
    
    deckLayer.draw();
    animationLayer.draw();
};

const moveCardToHand = (card) => {
    if (card.cardData.isAnimating) return;
    
    card.cardData.isAnimating = true;
    isAnimating.value = true;
    
    // Move card to animation layer for proper layering
    card.moveTo(animationLayer);
    
    // Animate card off screen (to the bottom)
    card.to({
        y: CANVAS_HEIGHT + 100, // Move off screen
        x: card.x() + 50, // Slight angle
        rotation: 0.2, // Slight rotation
        scaleX: 0.8,
        scaleY: 0.8,
        duration: 0.5,
        easing: Konva.Easings.EaseIn,
        onFinish: () => {
            // Remove card from play
            card.destroy();
            
            // Update card tracking
            card.cardData.isAnimating = false;
            card.cardData.targetSlot = -1;
            
            // Update counters
            cardsPlaced.value--;
            availableSlots.value++;
            isAnimating.value = false;
            
            // Automatically deal a new card if deck has cards
            const deckCards = cards.filter(c => c.cardData.isInDeck && !c.cardData.isAnimating);
            if (deckCards.length > 0) {
                setTimeout(() => {
                    const topCard = deckCards.reduce((top, c) => 
                        c.y() < top.y() ? c : top
                    );
                    animateCardToSlot(topCard);
                }, 300); // Short delay before dealing
            }
        }
    });
    
    animationLayer.draw();
};

const resetAllCards = () => {
    if (isAnimating.value) return;
    
    // Stop all animations
    stage.stopAllAnimations();
    
    // Clear all layers
    layer.removeChildren();
    deckLayer.removeChildren();
    animationLayer.removeChildren();
    
    // Clear arrays
    cards = [];
    diveTokens = [];
    
    // Recreate cards and dive tokens
    createCards();
    createDiveTokens();
    
    // Reset counters
    cardsInDeck.value = 10;
    cardsPlaced.value = 0;
    availableSlots.value = 4;
    diveTokensInDeck.value = 4;
    
    deckLayer.draw();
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