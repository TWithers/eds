import { vi } from 'vitest'
import { ref } from 'vue'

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

// Mock Inertia.js for component testing
vi.mock('@inertiajs/vue3', () => ({
  Head: { 
    name: 'Head',
    template: '<head><slot /></head>' 
  },
  Link: {
    name: 'Link',
    template: '<a :href="href" v-bind="$attrs"><slot /></a>',
    props: ['href']
  },
  router: {
    visit: vi.fn(),
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    reload: vi.fn(),
  },
  usePage: vi.fn(() => ({
    component: ref('TestComponent'),
    props: ref({
      auth: { user: null }
    }),
    url: ref('/test'),
    version: ref('1.0.0'),
  })),
}))

// Mock axios for API calls
vi.mock('axios', () => ({
  default: {
    post: vi.fn(() => Promise.resolve({ data: { success: true } })),
    get: vi.fn(() => Promise.resolve({ data: {} })),
  },
  post: vi.fn(() => Promise.resolve({ data: { success: true } })),
  get: vi.fn(() => Promise.resolve({ data: {} })),
}))

// Mock global route function (available in Inertia apps)
global.route = vi.fn((name: string, params?: any) => {
  // Simple mock implementation for testing
  const routes = {
    'dashboard': '/dashboard',
    'login': '/login',
    'games.create': '/games/create',
    'games.loading': (params: any) => `/games/${params.game || params}/loading`,
    'games.explore': (params: any) => `/games/${params.game || params}/explore`,
  }
  
  if (typeof routes[name] === 'function') {
    return routes[name](params)
  }
  
  return routes[name] || `/${name}`
})

// Mock $page global (used in templates like $page.props.auth.user)
global.$page = vi.fn(() => ({
  props: {
    auth: { user: null }
  }
}))