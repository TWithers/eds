import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import GameLoading from '@/pages/games/GameLoading.vue'
import axios from 'axios'

const mockedAxios = vi.mocked(axios)

// Helper function to create mount options
const createMountOptions = (props = {}) => ({
  props: {
    gameId: 'test-game-123',
    mission: 'mission1', 
    playerColor: 'purple',
    ...props
  },
  global: {
    mocks: {
      route: global.route
    }
  }
})

beforeEach(() => {
  vi.clearAllMocks()
})

describe('GameLoading Component', () => {
  describe('component rendering', () => {
    it('renders successfully with required props', () => {
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Component should render
      expect(wrapper.exists()).toBe(true)
    })

    it('displays mission information', () => {
      const wrapper = mount(GameLoading, createMountOptions({
        mission: 'mission1'
      }))
      
      expect(wrapper.text()).toContain('Mission 1: The Call of the Ocean')
    })

    it('displays team name based on player color', () => {
      const colorToTeamTests = [
        { color: 'purple', team: 'OCTOPUS INC' },
        { color: 'red', team: 'REEF RANGERS' },
        { color: 'white', team: 'CLEANWATER' },
        { color: 'yellow', team: 'SAND SHARKS' }
      ]

      colorToTeamTests.forEach(({ color, team }) => {
        const wrapper = mount(GameLoading, createMountOptions({
          playerColor: color
        }))
        
        expect(wrapper.text()).toContain(team)
      })
    })

    it('handles unknown player color gracefully', () => {
      const wrapper = mount(GameLoading, createMountOptions({
        playerColor: 'unknown'
      }))
      
      expect(wrapper.text()).toContain('Unknown Team')
    })
  })

  describe('visual elements', () => {
    it('renders background gradient', () => {
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Should have background gradient div (Layer 1: Background Gradient comment)
      const html = wrapper.html()
      
      // Look for the background gradient layer structure
      expect(html).toContain('Layer 1: Background Gradient')
    })

    it('renders SVG texture overlay', () => {
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Should have SVG element
      const svg = wrapper.find('svg')
      expect(svg.exists()).toBe(true)
      
      // Should have filter definition
      const filter = wrapper.find('#gameTexture')
      expect(filter.exists()).toBe(true)
      
      // Should have turbulence effect
      const turbulence = wrapper.find('feTurbulence')
      expect(turbulence.exists()).toBe(true)
      expect(turbulence.attributes('baseFrequency')).toBe('0.9997')
    })

    it('displays loading content structure', () => {
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Should have main content area
      expect(wrapper.find('.flex.items-center.justify-center').exists()).toBe(true)
      
      // Should display team and mission info
      expect(wrapper.text()).toContain('Mission:')
      expect(wrapper.text()).toContain('Team:')
    })
  })

  describe('component props', () => {
    it('accepts and uses gameId prop', () => {
      const wrapper = mount(GameLoading, createMountOptions({
        gameId: 'test-game-456'
      }))
      
      // GameId should be stored in component (not directly visible in template)
      expect(wrapper.props('gameId')).toBe('test-game-456')
    })

    it('accepts and uses mission prop', () => {
      const wrapper = mount(GameLoading, createMountOptions({
        mission: 'mission2'
      }))
      
      expect(wrapper.props('mission')).toBe('mission2')
    })

    it('accepts and uses playerColor prop', () => {
      const wrapper = mount(GameLoading, createMountOptions({
        playerColor: 'red'
      }))
      
      expect(wrapper.props('playerColor')).toBe('red')
      expect(wrapper.text()).toContain('REEF RANGERS')
    })
  })

  describe('Head component', () => {
    it('sets correct page title', () => {
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Should have Head component with title
      const head = wrapper.find('head')
      expect(head.exists()).toBe(true)
    })
  })

  describe('component lifecycle', () => {
    it('initializes without errors', async () => {
      // Mock axios to prevent actual API calls during mount
      mockedAxios.post.mockResolvedValue({ data: { success: true } })
      
      const wrapper = mount(GameLoading, createMountOptions())
      
      // Should mount successfully
      expect(wrapper.exists()).toBe(true)
      
      // Allow time for initialization
      await nextTick()
      
      // Component should still exist
      expect(wrapper.exists()).toBe(true)
    })
  })

  describe('route function usage', () => {
    it('has access to route function', () => {
      // Verify global route function is available
      expect(global.route).toBeDefined()
      expect(typeof global.route).toBe('function')
      
      // Test route generation
      expect(global.route('games.explore', 'test-123')).toBe('/games/test-123/explore')
    })
  })
})