# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Endeavor: Deep Sea (EDS)** is a digital implementation of a board game designed for 1-4 players with a deep-sea exploration theme. The game features 3 modes (Solo, Cooperative, Competitive) across 10 unique missions, combining resource management, deck building, and machine building mechanics.

### Technology Stack

**Backend:**
- **Framework**: Laravel 12 with PHP 8.2+
- **Event Sourcing**: Laravel Verbs for game state management
- **Authentication**: Laravel WorkOS for seamless user authentication
- **Database**: MySQL (production), SQLite (development/testing)
- **Data Models**: Sushi for default game components (ocean boards, specialists, journals, dive tokens)
- **Testing**: Pest PHP for backend testing

**Frontend:**
- **Framework**: Vue 3 with TypeScript and Composition API
- **Navigation**: Inertia.js for SPA-like experience
- **Styling**: Tailwind CSS 4 with custom design system
- **UI Components**: Reka UI with custom extensions
- **Canvas/Graphics**: Konva.js for interactive game board rendering
- **State Management**: Vue composables and Pinia-style patterns
- **Testing**: Vitest for frontend component and unit testing

**Build Tools:**
- **Primary**: Vite for fast development and optimized builds
- **Package Management**: Composer (PHP), npm (Node.js)
- **Code Quality**: Laravel Pint (PHP), ESLint + Prettier (TypeScript/Vue)

## Development Commands

### Unified Development Environment
Development server is constantly running at `https://eds.test`. There is never a need to run `php artisan serve` or `php artisan dev`.

```bash
# Start the Vite development server if not already running
npm run dev
```

### Testing
```bash
# Backend testing
composer test               # Run all PHP tests with config cleanup
php artisan test           # Run PHP tests directly
vendor/bin/pest            # Run Pest tests directly

# Frontend testing
npm test                   # Run Vitest in watch mode
npm run test:run          # Run Vitest once
npm run test:ui           # Run Vitest with UI interface
```

### Code Quality
```bash
# PHP formatting and linting
vendor/bin/pint --parallel # Format with parallel processing (faster)

# Frontend formatting and linting
npm run format             # Format TypeScript/Vue code with Prettier
npm run format:check       # Check formatting without writing changes
npm run lint              # Lint and auto-fix with ESLint
```

### Build and Production
```bash
# Frontend builds
npm run build              # Standard production build
npm run build:ssr         # Build with Server-Side Rendering support

# Database operations
php artisan migrate        # Run database migrations
php artisan migrate:rollback # Rollback migrations
php artisan db:seed       # Run database seeders
php artisan schema:dump # Create a dump of the current database structure
```

## Architecture Overview

### Game Logic Architecture
The game uses **Laravel Verbs** for event sourcing instead of traditional Controller-Service-Repository patterns:

- **Events**: Located in `app/Events/` - represent game actions and state changes
- **States**: Located in `app/States/` - represent current game and player states
- **Verbs Integration**: Uses `verb_events`, `verb_snapshots`, `verb_state_events` tables
- **Game Commands**: Artisan commands in `app/Console/Commands/` for game operations

### Frontend Architecture
```
resources/js/
├── app.ts              # Inertia.js application entry point
├── ssr.ts             # Server-side rendering entry point
├── components/        # Reusable Vue components
│   └── ui/           # Reka UI-based design system components
├── composables/      # Vue composition functions and state management
├── layouts/          # Page layout components (app, settings)
├── pages/           # Route-based page components
│   ├── games/       # Game-related pages (lobby, play, board editor)
│   ├── settings/    # User settings pages
│   └── Debug/       # Development and debugging pages
├── lib/             # Utility functions and helpers
└── types/           # TypeScript type definitions
```

### Backend Architecture
```
app/
├── Console/Commands/     # Artisan commands for game operations
├── Enums/              # Game-related enumerations
├── Events/             # Verbs events for game state changes
├── Game/               # Core game logic and services
├── Http/Controllers/   # HTTP request handlers
├── Missions/          # Mission-specific logic and configurations
├── Models/            # Eloquent models and Sushi models
├── Services/          # Business logic services
├── States/            # Verbs state classes
└── ValueObjects/      # Domain value objects
```

### Key Features Implementation

**Authentication & Session Management:**
- WorkOS integration via `ValidateSessionWithWorkOS` middleware
- Session-based authentication with automatic validation
- User profile management in settings pages

**Theme System:**
- Dark/light mode support with system preference detection
- Theme persistence using `useAppearance` composable
- Automatic initialization via `initializeTheme()` function

**Game Board Rendering:**
- Konva.js canvas for interactive ocean boards
- Coordinate system for precise game piece positioning
- Zoom, pan, and interaction capabilities
- Row/Column grid system for board layouts
- Hex grid system for impact tokens on mission boards

**Game State Management:**
- Event-driven architecture using Laravel Verbs
- Immutable state changes through events
- Real-time game state synchronization
- Player action validation and processing

## Database Schema

**Core Game Tables:**
- `games` - Game metadata (UUID, mission, mode, status, current phase/round)
- `game_players` - Game players (resources, color, turn order, active status)
- `ocean_boards` - Placed ocean board tiles
- `specialists` - Recruited specialists
- `journals` - Journal assignments and state
- `vessels` - Player vessel positions

**Verbs Tables:**
- `verb_events` - Event sourcing events
- `verb_snapshots` - State snapshots for performance
- `verb_state_events` - State change tracking

**Important Schema Notes:**
- All models use UUIDs as primary keys
- Game state is managed by Verbs, not direct database manipulation. Any database transactions should be implemented in the `handle` method of the Verbs event.
- Resource tracking is handled by the PlayerState and GameState classes, but records are kept in `games` and `game_players` tables.
- Use GameState and PlayerState classes for game logic

## Game Data Resources

**Sushi Models (JSON-backed):**
- `DefaultOceanBoard` ← `resources/data/ocean-boards.json`
- `DefaultSpecialist` ← `resources/data/specialists.json` 
- `DefaultJournal` ← `resources/data/journals.json`
- `DefaultDiveToken` ← `resources/data/dive-tokens.json`

**Coordinate System:**
- `resources/data/coordinates.json` - Component positioning and sizing
- Hex-based coordinate system for board layouts
- Pixel-to-percentage conversion for responsive layouts

**Game Assets:**
- `resources/images/` - All game component images
- `public/images/` - Public-facing game assets
- Organized by component type (specialists, journals, ocean-boards, etc.)

## Development Environment

**Local Development:**
- **Development URL**: `https://eds.test` is always available. Never run `php artisan serve` or `php artisan dev`.
- **Vite Dev Server**: Auto-detected and required for frontend development
- **Queue Processing**: Queues in development are handled by the `sync` driver so no additional setup is needed.
- **Log Monitoring**: Real-time via Laravel Pail included in `php artisan pail:tail` 

**Database:**
- **Development**: SQLite (`database/database.sqlite`)
- **Testing**: In-memory SQLite (`:memory:`)
- **Production**: MySQL (configurable)

## Testing Strategy

**Backend Testing (Pest):**
- **Unit Tests**: `tests/Unit/` - Model and service testing
- **Feature Tests**: `tests/Feature/` - HTTP and game flow testing  
- **Integration Tests**: Complete game scenarios and event flows
- **Database**: Uses in-memory SQLite for fast, isolated tests

**Frontend Testing (Vitest):**
- **Component Tests**: Vue component behavior and rendering
- **Integration Tests**: Canvas interactions and coordinate systems
- **Utility Tests**: Helper functions and composables
- **Environment**: happy-dom for DOM simulation

## Important Development Guidelines

### Game Logic Development
1. **Use Verbs Events**: Fire events (`GameCreated`, `PlayerJoined`, etc.) instead of direct database manipulation
2. **State Classes**: Use `GameState` and `PlayerState` for game logic, not database models directly
3. **Command Pattern**: Game operations should be implemented as Artisan commands first
4. **Validation**: When possible, use Verbs Events validation inside the event itself. Otherwise, use existing `ActionValidator` classes for player action validation

### Frontend Development
1. **Canvas Interactions**: Use Konva.js for all game board rendering and interactions
2. **State Management**: Prefer composables over complex state management libraries
3. **Component Architecture**: Follow existing UI component patterns from `components/ui/`
4. **TypeScript**: Maintain strict typing throughout the application

### Development Workflow
1. **Always commit unstaged changes** before starting new tasks
2. **Don't change branches** unless explicitly instructed
3. **Use available models** instead of JSON files for game data
4. **Run quality tools** after making changes:
   - `vendor/bin/pint --parallel` for PHP formatting
   - `npm run lint` for frontend linting

### Code Quality Standards
- **PHP**: Follow Laravel conventions and PSR-12 standards
- **TypeScript/Vue**: Use Composition API with `<script setup>` syntax
- **CSS**: Use Tailwind CSS classes, avoid custom CSS when possible
- **Testing**: Write tests for new features, especially game logic

## Debugging and Development Tools

**Debug Pages** (available in development):
- `/debug/2d-pieces` - 2D game component visualization
- `/debug/card-animations` - Animation system testing
- `/debug/canvas-test` - Canvas rendering and interaction tests
- `/debug/hex-grid` - Hex grid system visualization
- `/debug/impact-board` - Mission impact board testing

**Artisan Commands** for development:
```bash
php artisan game:create {mission} {mode}    # Create new game
php artisan game:join {gameId} {userId}     # Join player to game
php artisan game:start {gameId}             # Start game
php artisan game:view {gameId}              # View game state
php artisan player:view {gameId} {userId}   # View player state
```

## Documentation References

**Game Rules:**
- `docs/rules/rules.md` - Text-based game rules
- `docs/rules/Rules-*.jpg` - Official visual rulebook (16 pages)
- `docs/help/` - Reference images for special rules and graphics

**Mission Information:**
- `docs/help/Mission-Scenarios.jpg` - Visual mission reference
- `resources/data/missions.json` - Mission configuration data

**Development Notes:**
- Use WorkOS for all authentication - sessions are automatically validated
- Prefer event-driven updates over direct database manipulation
- All game assets are pre-loaded and available via Sushi models
- Canvas coordinate system uses hex-based positioning with pixel conversion

- After completing a task, commit all changes so we can roll back if necessary.
- Do not ever use the json files stored in the resources/data directory. Any interaction with those files should be through the Sushi models. Mission data should be loaded via the Mission objects.