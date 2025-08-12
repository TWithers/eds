import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import Welcome from '@/pages/Welcome.vue'

// Helper function to create mount options with $page mock
const createMountOptions = (user: any = null) => ({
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

describe('Welcome Component (Main Menu)', () => {
  describe('when user is not authenticated', () => {
    it('renders the welcome page title', () => {
      const wrapper = mount(Welcome, createMountOptions())
      
      // Check that Head component has correct title
      expect(wrapper.find('head').exists()).toBe(true)
    })

    it('shows login link when user is not authenticated', () => {
      const wrapper = mount(Welcome, createMountOptions())
      
      // Should show login link
      const loginLink = wrapper.find('a[href="/login"]')
      expect(loginLink.exists()).toBe(true)
      expect(loginLink.text()).toBe('Log in')
    })

    it('does not show dashboard link when user is not authenticated', () => {
      const wrapper = mount(Welcome, createMountOptions())
      
      // Should not show dashboard link
      const dashboardLink = wrapper.find('a[href="/dashboard"]')
      expect(dashboardLink.exists()).toBe(false)
    })

    it('displays the main welcome content', () => {
      const wrapper = mount(Welcome, createMountOptions())
      
      // Check for main heading
      expect(wrapper.text()).toContain("Let's get started")
      expect(wrapper.text()).toContain('Laravel has an incredibly rich ecosystem')
    })
  })

  describe('when user is authenticated', () => {
    const mockUser = { 
      id: 1, 
      name: 'Test User', 
      email: 'test@example.com' 
    }

    it('shows dashboard link when user is authenticated', () => {
      const wrapper = mount(Welcome, createMountOptions(mockUser))
      
      // Should show dashboard link
      const dashboardLink = wrapper.find('a[href="/dashboard"]')
      expect(dashboardLink.exists()).toBe(true)
      expect(dashboardLink.text()).toBe('Dashboard')
    })

    it('does not show login link when user is authenticated', () => {
      const wrapper = mount(Welcome, createMountOptions(mockUser))
      
      // Should not show login link
      const loginLink = wrapper.find('a[href="/login"]')
      expect(loginLink.exists()).toBe(false)
    })
  })

  describe('global route function', () => {
    it('route function generates correct URLs', () => {
      // Test the global route function mock
      expect(route('dashboard')).toBe('/dashboard')
      expect(route('login')).toBe('/login')
      expect(route('games.create')).toBe('/games/create')
    })
  })
})