# App Pieces
These are a series of pieces that we will use in our application to build the front end of the app itself.
Each piece should be on a separate page. Routing should be configured to allow easy access to view each piece.
Before starting on a piece, read through the requirements, think through the implementation, and ask for clarification on any point that isn't completely, 100% clear.
After clarification, create the todos, and stop after completing each of the pieces below so we can review the implementation and make any necessary adjustments before moving on to the next piece.

## Implementation Plan

### Technical Stack
- **Canvas Library**: Konva.js for interactive canvas with built-in zoom/pan
- **3D Library**: Three.js for 3D rendering effects
- **Animation**: CSS animations or JavaScript for card effects
- **Sound**: Card flip audio effects
- **Routes**: Debug routes (development environment only) in `routes/debug.php`

### Implementation Order
1. Set up routing for all 4 pieces with development environment check
2. Install Konva.js and Three.js dependencies
3. Copy ocean tile images to public directory
4. Implement pieces sequentially (1 → 2 → 3 → 4) with review between each

## 1. Main Canvas
- Should be a canvas element contained within a div.
- Scrollable + Zoomable canvas
- Should respond to mouse wheel as well as pinch zoom
- Should respond to drag to pan the canvas
- Default test should show a 5x5 grid of Ocean tiles. Use 5 random tiles from Zone 1, 5 random tiles from Zone 2, etc.
- The grid spaces should be the same ratio as the tiles themselves.
- Scrolling outside the grid (mouse no longer over the canvas) should not scroll the canvas.
- **Initial Zoom**: Entire 5x5 grid visible on screen
- **Zoom Limits**: Initial zoom = min zoom, max zoom = single card view
- **Tiles**: Use actual ocean tile images from resources/images

## 2. 3D rendering of pieces
- This will be a test page that uses a canvas to render each of the pieces in 3D.
- Player discs, subs, and impact pieces should all be rendered in 3D. Each piece should be skewed away from the camera to give a 3D effect, with thickness added to the shape.
- In real life, the discs are about 1 inch in diameter and about 0.25 inches thick. The sub and impact tokens are the same.
- Use @resources/images/player/purple/disc-purple.png and other player pieces and other colors for this test.
- Additionally, a cube should be rendered in the player color that is about 0.25 inches per side.
- **Library**: Three.js for 3D rendering
- **Interaction**: Pieces don't need to be rotatable at this point

## 3. Card animations
- This page will have show a deck of Zone 1 cards upside down (zone-1.jpg for the card backing) 
- When I click on the deck, it should animate flipping over to the front of the card.
- It should also animate by scaling larger slightly to give the impression of it being picked up as it is flipped.
- **Animation**: CSS animations or JavaScript
- **Sound**: Card flip sound effect (500-1000ms timing)

## 4. Additional Card animation
- This page will showcase the Journal card deck.
- It will feature the same flipping animation as the Zone 1 cards.
- The deck of cards will be set up next to 4 individual journal cards (random).
- When I click on a card, it should lift up slightly and move down toward me and off the canvas.
- After the journal card is off the canvas, the deck should automatically flip over a new card and place it in the spot that was just vacated by the journal card.
- **Movement**: Cards slide off canvas edge, no fade effects




