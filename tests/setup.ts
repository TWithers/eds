import { vi } from 'vitest'

// Mock fetch globally
global.fetch = vi.fn()

// Mock CSRF token meta tag
Object.defineProperty(document, 'querySelector', {
  value: vi.fn((selector: string) => {
    if (selector === 'meta[name="csrf-token"]') {
      return { getAttribute: vi.fn(() => 'test-csrf-token') }
    }
    return null
  }),
  writable: true,
})

// Mock console methods to reduce noise in tests
global.console = {
  ...console,
  log: vi.fn(),
  error: vi.fn(),
  warn: vi.fn(),
}

// Mock router for Inertia.js
vi.mock('@inertiajs/vue3', () => ({
  Head: { template: '<head />' },
  router: {
    visit: vi.fn(),
    get: vi.fn(),
    post: vi.fn(),
  },
}))