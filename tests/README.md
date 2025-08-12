# Frontend Testing Structure

This directory contains focused, incremental tests for the Endeavor: Deep Sea frontend application.

## Current Test Coverage

### ✅ Main Menu (`Welcome.test.ts`)
- **Component**: `resources/js/pages/Welcome.vue`
- **Coverage**: 7/7 tests passing
- **Tests**:
  - Component rendering with authentication states
  - Navigation links (Dashboard/Login) based on user status
  - Main content display
  - Global route function usage

### ✅ Game Loading (`GameLoading.test.ts`) 
- **Component**: `resources/js/pages/games/GameLoading.vue`
- **Coverage**: 12/13 tests passing (1 minor visual test pending)
- **Tests**:
  - Component rendering with props (gameId, mission, playerColor)
  - Team name mapping based on player colors
  - Mission information display
  - Visual elements (SVG texture, gradient background)
  - Component lifecycle
  - Route function integration

## Testing Philosophy

**Incremental Approach**: Add tests as features are built or modified, focusing on:
1. **Core functionality** over visual details
2. **Component behavior** over implementation details
3. **User interactions** over internal state
4. **Props and data flow** over styling

## Testing Setup

### Global Mocks (`setup.ts`)
- **Inertia.js**: Head, Link, router, usePage
- **Axios**: API call mocking for components
- **Route function**: Global route generation
- **$page object**: Authentication and page props

### Test Helpers
- `createMountOptions()`: Standard component mounting configuration
- Mock functions for external dependencies
- Consistent prop defaults for testing

## Adding New Tests

When adding new components, follow this pattern:

```typescript
import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import YourComponent from '@/path/to/YourComponent.vue'

// Helper for mounting with standard options
const createMountOptions = (props = {}) => ({
  props: {
    // Default props
    ...props
  },
  global: {
    mocks: {
      route: global.route,
      // Add other mocks as needed
    }
  }
})

describe('YourComponent', () => {
  describe('component rendering', () => {
    it('renders successfully', () => {
      const wrapper = mount(YourComponent, createMountOptions())
      expect(wrapper.exists()).toBe(true)
    })
  })
  
  // Add more test groups as needed
})
```

## Component Priority for Future Testing

When building out the frontend, prioritize testing for:

1. **Game Creation Flow** - Dashboard → Game Setup → Loading
2. **Game Board Components** - Ocean boards, piece placement, interactions
3. **User Interface Components** - Forms, modals, navigation
4. **Game State Management** - Data flow, state updates, persistence

## Running Tests

```bash
# Run all frontend tests
npm test

# Run specific test file
npm test tests/Welcome.test.ts

# Run tests in watch mode
npm test -- --watch
```

## Notes

- Backend tests remain unchanged and continue to use Pest PHP
- Focus on testing component behavior, not implementation details
- Mock external dependencies (APIs, routing) consistently
- Keep tests focused and readable
- Add tests incrementally as features are developed