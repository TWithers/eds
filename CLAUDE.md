# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel application with a Vue.js frontend using Inertia.js for seamless SPA-like navigation. The stack includes:

- **Backend**: Laravel 12 with PHP 8.2+
- **Frontend**: Vue 3 with TypeScript, Inertia.js, and Tailwind CSS 4
- **UI Components**: Reka UI components with custom extensions
- **Authentication**: Laravel WorkOS integration
- **Database**: SQLite (development), configurable for production
- **Testing**: Pest PHP for backend tests
- **Build**: Vite for frontend bundling

## Development Commands

### Backend (Laravel)
```bash
# Start development server (all services)
composer dev

# Start development server with SSR
composer dev:ssr

# Run tests
composer test
# Alternative: php artisan test

# Code formatting and linting
vendor/bin/pint --parallel  # Laravel Pint for PHP formatting (with parallel processing)
```

### Frontend (Node.js)
```bash
# Start development server
npm run dev

# Build for production
npm run build

# Build with SSR
npm run build:ssr

# Code formatting and linting
npm run format        # Format code
npm run format:check  # Check formatting
npm run lint         # Lint and fix issues
```

### Database
```bash
# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Seed database
php artisan db:seed
```

## Architecture

### Frontend Structure
- **Entry Point**: `resources/js/app.ts` - Inertia.js app initialization
- **Pages**: `resources/js/pages/` - Vue components for routes
- **Components**: `resources/js/components/` - Reusable Vue components
- **UI Components**: `resources/js/components/ui/` - Reka UI-based components
- **Layouts**: `resources/js/layouts/` - Page layout components
- **Composables**: `resources/js/composables/` - Vue composition functions
- **Types**: `resources/js/types/` - TypeScript definitions

### Backend Structure
- **Controllers**: `app/Http/Controllers/` - Request handlers
- **Models**: `app/Models/` - Eloquent models
- **Middleware**: `app/Http/Middleware/` - Request middleware
- **Routes**: `routes/` - Route definitions (web.php, auth.php, settings.php)
- **Config**: `config/` - Laravel configuration files
- **Database**: `database/` - Migrations, factories, seeders

### Key Features
- **Theme System**: Dark/light mode with persistence (`useAppearance` composable)
- **Authentication**: WorkOS integration with session validation
- **Settings**: User profile management with dedicated settings routes
- **Inertia Integration**: Shared data via `HandleInertiaRequests` middleware

### Testing
- **Framework**: Pest PHP for backend testing
- **Structure**: Feature tests in `tests/Feature/`, Unit tests in `tests/Unit/`
- **Database**: Uses in-memory SQLite for testing
- **Configuration**: `tests/Pest.php` for test setup and helpers

### File Organization
- Frontend assets in `resources/`
- Public assets compiled to `public/build/`
- Laravel follows standard directory structure
- TypeScript configuration in `tsconfig.json`
- Vite configuration in `vite.config.ts`

## Important Notes

- Uses WorkOS for authentication - sessions are validated via `ValidateSessionWithWorkOS` middleware
- Theme persistence handled by `initializeTheme()` function called on app load
- Inertia.js provides SPA-like navigation without API endpoints
- UI components extend Reka UI with custom styling and behavior
- All routes require authentication except welcome page
- Database uses SQLite for development, easily configurable for production

## Development Environment Notes

- **Development HTTP Server**: ALWAYS running at https://eds.test
- **Vite Server**: MUST be running. If not detected, alert the user and have them run `npm run dev`
- **Laravel Dev Server**: Do NOT run Laravel's dev server, and do NOT manually run npm run dev commands

## Development Workflow Guidelines

- Before starting any new task, always commit any unstaged changes to the current git branch. Do not change branches unless instructed to do so.

## Workflow Principles

- When reaching to load specialists, boards, journals, goals, setbacks, or dive tokens, always use the available model and don't use the JSON files.