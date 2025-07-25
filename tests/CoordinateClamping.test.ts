import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import BoardEditor from '@/pages/Game/BoardEditor.vue'
import { nextTick } from 'vue'

// Mock zone data with The Sea Star board
const mockZoneData = {
  zone_depth: 1,
  boards: [
    {
      id: 1,
      name: 'The Sea Star',
      board_type: 'starting',
      depth: 1,
      image_path: '/images/ocean-boards/zone-1/zone-1-board-1.jpg',
      dimensions: {
        width: 1151,
        height: 793
      },
      discovery_bonus: {},
      arrival_bonus: {},
      special_rules: [],
      features: [
        {
          type: 'journal_site',
          position: 1,
          field_symbol: 'YELLOW_HEX_DIAMOND',
          coordinates: { x: null, y: null, radius: 30 },
          linked_to: null
        },
        {
          type: 'journal_site',
          position: 2,
          field_symbol: 'BROWN_HEX_WHITE_X',
          coordinates: { x: null, y: null, radius: 30 },
          linked_to: null
        },
        {
          type: 'sonar_track',
          position: 1,
          spaces: 3,
          coordinates: [
            { space: 1, x: null, y: null, radius: 25 },
            { space: 2, x: null, y: null, radius: 25 },
            { space: 3, x: null, y: null, radius: 25 }
          ],
          linked_to: null
        }
      ],
      links: [],
      notes: ''
    }
  ]
}

describe('Coordinate Clamping Tests', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  describe('Click Coordinate Clamping', () => {
    it('should clamp coordinates that exceed image dimensions on click', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select journal site 2 (the one from user report)
      wrapper.vm.selectedFeatureIndex = 1
      wrapper.vm.selectedCoordinateIndex = null
      await nextTick()

      const image = wrapper.find('.board-image')
      
      // Mock image properties for realistic testing
      Object.defineProperty(image.element, 'naturalWidth', { value: 1151, writable: true })
      Object.defineProperty(image.element, 'naturalHeight', { value: 793, writable: true })
      Object.defineProperty(image.element, 'getBoundingClientRect', {
        value: () => ({
          left: 0,
          top: 0,
          width: 1151,
          height: 793
        }),
        writable: true
      })

      // Test clicking at coordinates that would exceed image bounds
      // This simulates the user's reported case: 1220, 427
      await image.trigger('click', {
        clientX: 1220,
        clientY: 427
      })

      const feature = wrapper.vm.boardForm.features[1]
      
      // Coordinates should be clamped to image bounds
      expect(feature.coordinates.x).toBe(1151) // Clamped to image width
      expect(feature.coordinates.y).toBe(427)  // Within bounds, unchanged

      wrapper.unmount()
    })

    it('should clamp Y coordinates that exceed image height', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select sonar track first coordinate
      wrapper.vm.selectedFeatureIndex = 2
      wrapper.vm.selectedCoordinateIndex = 0
      await nextTick()

      const image = wrapper.find('.board-image')
      
      // Mock image properties
      Object.defineProperty(image.element, 'naturalWidth', { value: 1151, writable: true })
      Object.defineProperty(image.element, 'naturalHeight', { value: 793, writable: true })
      Object.defineProperty(image.element, 'getBoundingClientRect', {
        value: () => ({
          left: 0,
          top: 0,
          width: 1151,
          height: 793
        }),
        writable: true
      })

      // Test clicking at coordinates that exceed Y bounds
      // This simulates the user's reported case: 325, 913
      await image.trigger('click', {
        clientX: 325,
        clientY: 913
      })

      const feature = wrapper.vm.boardForm.features[2]
      
      // Y coordinate should be clamped to image height
      expect(feature.coordinates[0].x).toBe(325) // Within bounds, unchanged
      expect(feature.coordinates[0].y).toBe(793) // Clamped to image height

      wrapper.unmount()
    })

    it('should leave valid coordinates unchanged', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select journal site 1
      wrapper.vm.selectedFeatureIndex = 0
      wrapper.vm.selectedCoordinateIndex = null
      await nextTick()

      const image = wrapper.find('.board-image')
      
      // Mock image properties
      Object.defineProperty(image.element, 'naturalWidth', { value: 1151, writable: true })
      Object.defineProperty(image.element, 'naturalHeight', { value: 793, writable: true })
      Object.defineProperty(image.element, 'getBoundingClientRect', {
        value: () => ({
          left: 0,
          top: 0,
          width: 1151,
          height: 793
        }),
        writable: true
      })

      // Test clicking at valid coordinates
      await image.trigger('click', {
        clientX: 575,
        clientY: 396
      })

      const feature = wrapper.vm.boardForm.features[0]
      
      // Coordinates should remain unchanged
      expect(feature.coordinates.x).toBe(575)
      expect(feature.coordinates.y).toBe(396)

      wrapper.unmount()
    })
  })

  describe('Marker Style Clamping', () => {
    it('should generate styles within 0-100% bounds for problematic coordinates', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Manually set problematic coordinates to test style generation
      const journalSite = wrapper.vm.boardForm.features[1]
      journalSite.coordinates.x = 1220  // Exceeds image width
      journalSite.coordinates.y = 427   // Within bounds

      const sonarTrack = wrapper.vm.boardForm.features[2]
      sonarTrack.coordinates[0].x = 325  // Within bounds
      sonarTrack.coordinates[0].y = 913  // Exceeds image height

      await nextTick()
      await wrapper.vm.$nextTick()

      // Test the getMarkerStyle function directly
      const journalStyle = wrapper.vm.getMarkerStyle(journalSite.coordinates)
      const sonarStyle = wrapper.vm.getMarkerStyle(sonarTrack.coordinates[0])

      // Journal site: X should be clamped to 100%
      expect(journalStyle.left).toBe('100%')  // Clamped from 106%
      expect(parseFloat(journalStyle.top)).toBeLessThan(100)  // Y within bounds

      // Sonar track: Y should be clamped to 100%
      expect(parseFloat(sonarStyle.left)).toBeLessThan(100)  // X within bounds  
      expect(sonarStyle.top).toBe('100%')  // Clamped from 115%

      wrapper.unmount()
    })

    it('should generate correct styles for valid coordinates', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set valid coordinates
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 575  // Center X
      journalSite.coordinates.y = 396  // Center Y

      await nextTick()
      await wrapper.vm.$nextTick()

      const style = wrapper.vm.getMarkerStyle(journalSite.coordinates)

      // Should be approximately 50% for center coordinates
      expect(parseFloat(style.left)).toBeCloseTo(49.96, 1)
      expect(parseFloat(style.top)).toBeCloseTo(49.94, 1)
      
      // Width and height should be reasonable
      expect(parseFloat(style.width)).toBeGreaterThan(0)
      expect(parseFloat(style.height)).toBeGreaterThan(0)
      expect(parseFloat(style.width)).toBeLessThan(20)  // Should be small relative to image
      expect(parseFloat(style.height)).toBeLessThan(20)

      wrapper.unmount()
    })

    it('should hide markers for invalid coordinates', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Test with null coordinates
      const nullCoords = { x: null, y: null, radius: 30 }
      const style1 = wrapper.vm.getMarkerStyle(nullCoords)
      expect(style1.display).toBe('none')

      // Test with undefined coordinates
      const style2 = wrapper.vm.getMarkerStyle(undefined)
      expect(style2.display).toBe('none')

      // Test with partial coordinates
      const partialCoords = { x: 100, y: null, radius: 30 }
      const style3 = wrapper.vm.getMarkerStyle(partialCoords)
      expect(style3.display).toBe('none')

      wrapper.unmount()
    })
  })

  describe('Console Warning Tests', () => {
    it('should warn when coordinates are clamped', async () => {
      const consoleSpy = vi.spyOn(console, 'warn').mockImplementation(() => {})
      
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select journal site and trigger a click that will require clamping
      wrapper.vm.selectedFeatureIndex = 1
      wrapper.vm.selectedCoordinateIndex = null
      await nextTick()

      const image = wrapper.find('.board-image')
      
      // Mock image properties
      Object.defineProperty(image.element, 'naturalWidth', { value: 1151, writable: true })
      Object.defineProperty(image.element, 'naturalHeight', { value: 793, writable: true })
      Object.defineProperty(image.element, 'getBoundingClientRect', {
        value: () => ({
          left: 0,
          top: 0,
          width: 1151,
          height: 793
        }),
        writable: true
      })

      // Click at coordinates that exceed bounds
      await image.trigger('click', {
        clientX: 1300,  // Way beyond image width
        clientY: 900    // Way beyond image height
      })

      // Should have logged a warning about clamping
      expect(consoleSpy).toHaveBeenCalledWith(
        expect.stringContaining('Coordinates clamped')
      )

      consoleSpy.mockRestore()
      wrapper.unmount()
    })
  })
})