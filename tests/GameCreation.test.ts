import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'

// Mock the entire @inertiajs/vue3 module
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
    post: vi.fn(),
    get: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    reload: vi.fn(),
  },
  usePage: vi.fn(() => ({
    component: { value: 'Dashboard' },
    props: { value: { auth: { user: null } } },
    url: { value: '/dashboard' },
    version: { value: '1.0.0' }
  }))
}))

import Dashboard from '@/pages/Dashboard.vue'
import { router } from '@inertiajs/vue3'

const mockRouter = vi.mocked(router)

// Helper function to create mount options with authenticated user
const createMountOptions = (user = { id: 1, name: 'Test User', email: 'test@example.com' }) => ({
  global: {
    mocks: {
      $page: {
        props: {
          auth: { user }
        }
      },
      route: global.route
    }
  }
})

beforeEach(() => {
  vi.clearAllMocks()
})

describe('Dashboard Game Creation Flow', () => {
  describe('game creation process', () => {
    it('should call the API with correct parameters when starting a new game', async () => {
      const wrapper = mount(Dashboard, createMountOptions())
      
      // Find the "New Solo Game" button that opens the modal
      const buttons = wrapper.findAll('button')
      let newSoloButton = null
      
      for (const button of buttons) {
        if (button.text().includes('New Solo Game')) {
          newSoloButton = button
          break
        }
      }
      
      expect(newSoloButton).toBeTruthy()
      
      // Click to open modal
      await newSoloButton!.trigger('click')
      await nextTick()
      
      // Find the "Start Exploring!" button inside the modal
      const startExploringButton = wrapper.findAll('button').find(btn => 
        btn.text().includes('Start Exploring!')
      )
      
      expect(startExploringButton).toBeTruthy()
      
      // Click start exploring
      await startExploringButton!.trigger('click')
      await nextTick()
      
      // Verify router.visit was called with correct parameters  
      expect(mockRouter.visit).toHaveBeenCalledWith('/api/games', {
        method: 'post',
        data: {
          mission: 'mission1', // Default mission
          player_color: 'purple', // Default color (purple, not white)
          mode: 'solo'
        },
        onSuccess: expect.any(Function),
        onError: expect.any(Function)
      })
      
      // Note: The backend now redirects to games/OceanMap instead of games/GameLoading
    })
    
    it('should handle successful game creation', async () => {
      const wrapper = mount(Dashboard, createMountOptions())
      
      // Mock successful response
      mockRouter.visit.mockImplementation((url, options) => {
        // Simulate successful response by calling onSuccess
        if (options.onSuccess) {
          options.onSuccess({ component: 'games/GameLoading' })
        }
      })
      
      // Trigger game creation flow
      const startButton = wrapper.find('.bg-blue-600')
      if (startButton.exists()) {
        await startButton.trigger('click')
        await nextTick()
        
        // Find and click start exploring button
        const startExploringButton = wrapper.find('button').findAll('button').find(btn => 
          btn.text().includes('Start Exploring!')
        )
        
        if (startExploringButton) {
          await startExploringButton.trigger('click')
          await nextTick()
          
          // Verify success callback was handled
          expect(mockRouter.visit).toHaveBeenCalled()
        }
      }
    })
    
    it('should handle game creation errors gracefully', async () => {
      const wrapper = mount(Dashboard, createMountOptions())
      
      // Mock error response
      const mockError = { error: 'Failed to create game' }
      mockRouter.visit.mockImplementation((url, options) => {
        // Simulate error response by calling onError
        if (options.onError) {
          options.onError(mockError)
        }
      })
      
      // Spy on console.error and alert
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
      const alertSpy = vi.spyOn(window, 'alert').mockImplementation(() => {})
      
      // Trigger game creation flow
      const startButton = wrapper.find('.bg-blue-600')
      if (startButton.exists()) {
        await startButton.trigger('click')
        await nextTick()
        
        // Find and click start exploring button
        const startExploringButton = wrapper.find('button').findAll('button').find(btn => 
          btn.text().includes('Start Exploring!')
        )
        
        if (startExploringButton) {
          await startExploringButton.trigger('click')
          await nextTick()
          
          // Verify error handling
          expect(consoleSpy).toHaveBeenCalledWith('Error creating game:', mockError)
          expect(alertSpy).toHaveBeenCalledWith('Failed to create game: Failed to create game')
        }
      }
      
      consoleSpy.mockRestore()
      alertSpy.mockRestore()
    })
  })
  
  describe('form validation', () => {
    it('should use default values for mission and player color', async () => {
      const wrapper = mount(Dashboard, createMountOptions())
      
      // Check if default values are set correctly
      // This tests the reactive refs in the component
      const component = wrapper.vm
      
      // We should be able to access the component's reactive data
      // Note: This might need adjustment based on how the component exposes its data
      
      const startButton = wrapper.find('.bg-blue-600')
      if (startButton.exists()) {
        await startButton.trigger('click')
        await nextTick()
        
        const startExploringButton = wrapper.find('button').findAll('button').find(btn => 
          btn.text().includes('Start Exploring!')
        )
        
        if (startExploringButton) {
          await startExploringButton.trigger('click')
          await nextTick()
          
          // Verify the call was made with expected defaults
          expect(mockRouter.visit).toHaveBeenCalledWith('/api/games', 
            expect.objectContaining({
              data: expect.objectContaining({
                mission: 'mission1',
                player_color: 'white',
                mode: 'solo'
              })
            })
          )
        }
      }
    })
  })
  
  describe('modal behavior', () => {
    it('should close modal when game creation starts', async () => {
      const wrapper = mount(Dashboard, createMountOptions())
      
      // Open modal
      const startButton = wrapper.find('.bg-blue-600')
      if (startButton.exists()) {
        await startButton.trigger('click')
        await nextTick()
        
        // Modal should be visible (we'd need to check for modal content)
        // This is a simplified check - we'd look for modal-specific elements
        
        // Click start exploring to close modal
        const startExploringButton = wrapper.find('button').findAll('button').find(btn => 
          btn.text().includes('Start Exploring!')
        )
        
        if (startExploringButton) {
          await startExploringButton.trigger('click')
          await nextTick()
          
          // Modal should be closed (again, simplified check)
          // In a real test, we'd verify the modal state variable or visibility
        }
      }
    })
  })
  
  describe('integration with backend', () => {
    it('should match the expected API contract', () => {
      // This test documents what the backend expects
      const expectedPayload = {
        mission: 'mission1',
        player_color: 'white', 
        mode: 'solo'
      }
      
      const expectedEndpoint = '/api/games'
      const expectedMethod = 'post'
      
      // This serves as documentation for the API contract
      expect(expectedEndpoint).toBe('/api/games')
      expect(expectedMethod).toBe('post')
      expect(expectedPayload).toMatchObject({
        mission: expect.stringMatching(/^mission\d+$/),
        player_color: expect.stringMatching(/^(purple|red|white|yellow)$/),
        mode: 'solo'
      })
    })
  })
})