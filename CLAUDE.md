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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context
This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4.11
- inertiajs/inertia-laravel (INERTIA) - v2
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/wayfinder (WAYFINDER) - v0
- livewire/flux (FLUXUI_FREE) - v2
- livewire/flux-pro (FLUXUI_PRO) - v2
- livewire/livewire (LIVEWIRE) - v3
- tightenco/ziggy (ZIGGY) - v2
- laravel/pint (PINT) - v1
- pestphp/pest (PEST) - v3
- @inertiajs/vue3 (INERTIA) - v2
- tailwindcss (TAILWINDCSS) - v4
- vue (VUE) - v3
- @laravel/vite-plugin-wayfinder (WAYFINDER) - v0


## Conventions
- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts
- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture
- Stick to existing directory structure - don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling
- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files
- You must only create documentation files if explicitly requested by the user.


=== boost rules ===

## Laravel Boost
- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan
- Use the `list-artisan-commands` tool when you need to call an Artisan command to double check the available parameters.

## URLs
- Whenever you share a project URL with the user you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain / IP, and port.

## Tinker / Debugging
- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool
- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)
- Boost comes with a powerful `search-docs` tool you should use before any other approaches. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation specific for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The 'search-docs' tool is perfect for all Laravel related packages, including Laravel, Inertia, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel-ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries - package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax
- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit"
3. Quoted Phrases (Exact Position) - query="infinite scroll" - Words must be adjacent and in that order
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit"
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms


=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors
- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function __construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters.

### Type Declarations
- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Comments
- Prefer PHPDoc blocks over comments. Never use comments within the code itself unless there is something _very_ complex going on.

## PHPDoc Blocks
- Add useful array shape type definitions for arrays when appropriate.

## Enums
- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.


=== herd rules ===

## Laravel Herd

- The application is served by Laravel Herd and will be available at: https?://[kebab-case-project-dir].test. Use the `get-absolute-url` tool to generate URLs for the user to ensure valid URLs.
- You must not run any commands to make the site available via HTTP(s). It is _always_ available through Laravel Herd.


=== inertia-laravel/core rules ===

## Inertia Core

- Inertia.js components should be placed in the `resources/js/Pages` directory unless specified differently in the JS bundler (vite.config.js).
- Use `Inertia::render()` for server-side routing instead of traditional Blade views.

<code-snippet lang="php" name="Inertia::render Example">
// routes/web.php example
Route::get('/users', function () {
    return Inertia::render('Users/Index', [
        'users' => User::all()
    ]);
});
</code-snippet>


=== inertia-laravel/v2 rules ===

## Inertia v2

- Make use of all Inertia features from v1 & v2. Check the documentation before making any changes to ensure we are taking the correct approach.

### Inertia v2 New Features
- Polling
- Prefetching
- Deferred props
- Infinite scrolling using merging props and `WhenVisible`
- Lazy loading data on scroll

### Deferred Props & Empty States
- When using deferred props on the frontend, you should add a nice empty state with pulsing / animated skeleton.


=== laravel/core rules ===

## Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources
- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation
- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] <name>` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.


=== laravel/v12 rules ===

## Laravel 12

- Use the `search-docs` tool to get version specific documentation.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

### Laravel 12 Structure
- No middleware files in `app/Http/Middleware/`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- **No app\Console\Kernel.php** - use `bootstrap/app.php` or `routes/console.php` for console configuration.
- **Commands auto-register** - files in `app/Console/Commands/` are automatically available and do not require manual registration.

### Database
- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 11 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models
- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.


=== fluxui-free/core rules ===

## Flux UI Free

- This project is using the free edition of Flux UI. It has full access to the free components and variants, but does not have access to the Pro components.
- Flux UI is a component library for Livewire. Flux is a robust, hand-crafted, UI component library for your Livewire applications. It's built using Tailwind CSS and provides a set of components that are easy to use and customize.
- You should use Flux UI components when available.
- Fallback to standard Blade components if Flux is unavailable.
- If available, use Laravel Boost's `search-docs` tool to get the exact documentation and code snippets available for this project.
- Flux UI components look like this:

<code-snippet name="Flux UI Component Usage Example" lang="blade">
    <flux:button variant="primary"/>
</code-snippet>


### Available Components
This is correct as of Boost installation, but there may be additional components within the codebase.

<available-flux-components>
avatar, badge, brand, breadcrumbs, button, callout, checkbox, dropdown, field, heading, icon, input, modal, navbar, profile, radio, select, separator, switch, text, textarea, tooltip
</available-flux-components>


=== fluxui-pro/core rules ===

## Flux UI Pro

- This project is using the Pro version of Flux UI. It has full access to the free components and variants, as well as full access to the Pro components and variants.
- Flux UI is a component library for Livewire. Flux is a robust, hand-crafted, UI component library for your Livewire applications. It's built using Tailwind CSS and provides a set of components that are easy to use and customize.
- You should use Flux UI components when available.
- Fallback to standard Blade components if Flux is unavailable.
- If available, use Laravel Boost's `search-docs` tool to get the exact documentation and code snippets available for this project.
- Flux UI components look like this:

<code-snippet name="Flux UI component usage example" lang="blade">
    <flux:button variant="primary"/>
</code-snippet>


### Available Components
This is correct as of Boost installation, but there may be additional components within the codebase.

<available-flux-components>
accordion, autocomplete, avatar, badge, brand, breadcrumbs, button, calendar, callout, card, chart, checkbox, command, context, date-picker, dropdown, editor, field, heading, icon, input, modal, navbar, pagination, popover, profile, radio, select, separator, switch, table, tabs, text, textarea, toast, tooltip
</available-flux-components>


=== livewire/core rules ===

## Livewire Core
- Use the `search-docs` tool to find exact version specific documentation for how to write Livewire & Livewire tests.
- Use the `php artisan make:livewire [Posts\\CreatePost]` artisan command to create new components
- State should live on the server, with the UI reflecting it.
- All Livewire requests hit the Laravel backend, they're like regular HTTP requests. Always validate form data, and run authorization checks in Livewire actions.

## Livewire Best Practices
- Livewire components require a single root element.
- Use `wire:loading` and `wire:dirty` for delightful loading states.
- Add `wire:key` in loops:

    ```blade
    @foreach ($items as $item)
        <div wire:key="item-{{ $item->id }}">
            {{ $item->name }}
        </div>
    @endforeach
    ```

- Prefer lifecycle hooks like `mount()`, `updatedFoo()`) for initialization and reactive side effects:

<code-snippet name="Lifecycle hook examples" lang="php">
    public function mount(User $user) { $this->user = $user; }
    public function updatedSearch() { $this->resetPage(); }
</code-snippet>


## Testing Livewire

<code-snippet name="Example Livewire component test" lang="php">
    Livewire::test(Counter::class)
        ->assertSet('count', 0)
        ->call('increment')
        ->assertSet('count', 1)
        ->assertSee(1)
        ->assertStatus(200);
</code-snippet>


    <code-snippet name="Testing a Livewire component exists within a page" lang="php">
        $this->get('/posts/create')
        ->assertSeeLivewire(CreatePost::class);
    </code-snippet>


=== livewire/v3 rules ===

## Livewire 3

### Key Changes From Livewire 2
- These things changed in Livewire 2, but may not have been updated in this application. Verify this application's setup to ensure you conform with application conventions.
    - Use `wire:model.live` for real-time updates, `wire:model` is now deferred by default.
    - Components now use the `App\Livewire` namespace (not `App\Http\Livewire`).
    - Use `$this->dispatch()` to dispatch events (not `emit` or `dispatchBrowserEvent`).
    - Use the `components.layouts.app` view as the typical layout path (not `layouts.app`).

### New Directives
- `wire:show`, `wire:transition`, `wire:cloak`, `wire:offline`, `wire:target` are available for use. Use the documentation to find usage examples.

### Alpine
- Alpine is now included with Livewire, don't manually include Alpine.js.
- Plugins included with Alpine: persist, intersect, collapse, and focus.

### Lifecycle Hooks
- You can listen for `livewire:init` to hook into Livewire initialization, and `fail.status === 419` for the page expiring:

<code-snippet name="livewire:load example" lang="js">
document.addEventListener('livewire:init', function () {
    Livewire.hook('request', ({ fail }) => {
        if (fail && fail.status === 419) {
            alert('Your session expired');
        }
    });

    Livewire.hook('message.failed', (message, component) => {
        console.error(message);
    });
});
</code-snippet>


=== pint/core rules ===

## Laravel Pint Code Formatter

- You must run `vendor/bin/pint --dirty` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test`, simply run `vendor/bin/pint` to fix any formatting issues.


=== pest/core rules ===

## Pest

### Testing
- If you need to verify a feature is working, write or update a Unit / Feature test.

### Pest Tests
- All tests must be written using Pest. Use `php artisan make:test --pest <name>`.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files - these are core to the application.
- Tests should test all of the happy paths, failure paths, and weird paths.
- Tests live in the `tests/Feature` and `tests/Unit` directories.
- Pest tests look and behave like this:
<code-snippet name="Basic Pest Test Example" lang="php">
it('is true', function () {
    expect(true)->toBeTrue();
});
</code-snippet>

### Running Tests
- Run the minimal number of tests using an appropriate filter before finalizing code edits.
- To run all tests: `php artisan test`.
- To run all tests in a file: `php artisan test tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --filter=testName` (recommended after making a change to a related file).
- When the tests relating to your changes are passing, ask the user if they would like to run the entire test suite to ensure everything is still passing.

### Pest Assertions
- When asserting status codes on a response, use the specific method like `assertForbidden` and `assertNotFound` instead of using `assertStatus(403)` or similar, e.g.:
<code-snippet name="Pest Example Asserting postJson Response" lang="php">
it('returns all', function () {
    $response = $this->postJson('/api/docs', []);

    $response->assertSuccessful();
});
</code-snippet>

### Mocking
- Mocking can be very helpful when appropriate.
- When mocking, you can use the `Pest\Laravel\mock` Pest function, but always import it via `use function Pest\Laravel\mock;` before using it. Alternatively, you can use `$this->mock()` if existing tests do.
- You can also create partial mocks using the same import or self method.

### Datasets
- Use datasets in Pest to simplify tests which have a lot of duplicated data. This is often the case when testing validation rules, so consider going with this solution when writing tests for validation rules.

<code-snippet name="Pest Dataset Example" lang="php">
it('has emails', function (string $email) {
    expect($email)->not->toBeEmpty();
})->with([
    'james' => 'james@laravel.com',
    'taylor' => 'taylor@laravel.com',
]);
</code-snippet>


=== inertia-vue/core rules ===

## Inertia + Vue

- Vue components must have a single root element.
- Use `router.visit()` or `<Link>` for navigation instead of traditional links.

<code-snippet lang="vue" name="Inertia Client Navigation">
    import { Link } from '@inertiajs/vue3'

    <Link href="/">Home</Link>
</code-snippet>

- For form handling, use `router.post` and related methods. Do not use regular forms.


<code-snippet lang="vue" name="Inertia Vue Form Example">
    <script setup>
    import { reactive } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { usePage } from '@inertiajs/vue3'

    const page = usePage()

    const form = reactive({
      first_name: null,
      last_name: null,
      email: null,
    })

    function submit() {
      router.post('/users', form)
    }
    </script>

    <template>
        <h1>Create {{ page.modelName }}</h1>
        <form @submit.prevent="submit">
            <label for="first_name">First name:</label>
            <input id="first_name" v-model="form.first_name" />
            <label for="last_name">Last name:</label>
            <input id="last_name" v-model="form.last_name" />
            <label for="email">Email:</label>
            <input id="email" v-model="form.email" />
            <button type="submit">Submit</button>
        </form>
    </template>
</code-snippet>


=== tailwindcss/core rules ===

## Tailwind Core

- Use Tailwind CSS classes to style HTML, check and use existing tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into components that match the project's conventions (i.e. Blade, JSX, Vue, etc..)
- Think through class placement, order, priority, and defaults - remove redundant classes, add classes to parent or child carefully to limit repetition, group elements logically
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing
- When listing items, use gap utilities for spacing, don't use margins.

    <code-snippet name="Valid Flex Gap Spacing Example" lang="html">
        <div class="flex gap-8">
            <div>Superior</div>
            <div>Michigan</div>
            <div>Erie</div>
        </div>
    </code-snippet>


### Dark Mode
- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.


=== tailwindcss/v4 rules ===

## Tailwind 4

- Always use Tailwind CSS v4 - do not use the deprecated utilities.
- `corePlugins` is not supported in Tailwind v4.
- In Tailwind v4, you import Tailwind using a regular CSS `@import` statement, not using the `@tailwind` directives used in v3:

<code-snippet name="Tailwind v4 Import Tailwind Diff" lang="diff"
   - @tailwind base;
   - @tailwind components;
   - @tailwind utilities;
   + @import "tailwindcss";
</code-snippet>


### Replaced Utilities
- Tailwind v4 removed deprecated utilities. Do not use the deprecated option - use the replacement.
- Opacity values are still numeric.

| Deprecated |	Replacement |
|------------+--------------|
| bg-opacity-* | bg-black/* |
| text-opacity-* | text-black/* |
| border-opacity-* | border-black/* |
| divide-opacity-* | divide-black/* |
| ring-opacity-* | ring-black/* |
| placeholder-opacity-* | placeholder-black/* |
| flex-shrink-* | shrink-* |
| flex-grow-* | grow-* |
| overflow-ellipsis | text-ellipsis |
| decoration-slice | box-decoration-slice |
| decoration-clone | box-decoration-clone |


=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test` with a specific filename or filter.
</laravel-boost-guidelines>