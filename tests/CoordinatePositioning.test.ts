import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import BoardEditor from '@/pages/Game/BoardEditor.vue'
import { nextTick } from 'vue'

// Mock zone data with both single and array coordinates
const mockZoneData = {
  zone_depth: 1,
  boards: [
    {
      id: 1,
      name: 'Test Board',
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

describe('Coordinate Positioning Tests', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  describe('Image Click Coordinate Placement', () => {
    it('should place coordinates at exact mouse click position', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select the journal site feature
      wrapper.vm.selectedFeatureIndex = 0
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

      // Test clicking at specific coordinates
      const testCases = [
        { clickX: 100, clickY: 150, expectedX: 100, expectedY: 150 },
        { clickX: 500, clickY: 300, expectedX: 500, expectedY: 300 },
        { clickX: 1000, clickY: 700, expectedX: 1000, expectedY: 700 }
      ]

      for (const testCase of testCases) {
        await image.trigger('click', {
          clientX: testCase.clickX,
          clientY: testCase.clickY
        })

        const feature = wrapper.vm.boardForm.features[0]
        expect(feature.coordinates.x).toBe(testCase.expectedX)
        expect(feature.coordinates.y).toBe(testCase.expectedY)
      }

      wrapper.unmount()
    })

    it('should place sonar track coordinates correctly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select the sonar track feature and first coordinate
      wrapper.vm.selectedFeatureIndex = 1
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

      // Click to place first coordinate
      await image.trigger('click', {
        clientX: 200,
        clientY: 300
      })

      const feature = wrapper.vm.boardForm.features[1]
      expect(feature.coordinates[0].x).toBe(200)
      expect(feature.coordinates[0].y).toBe(300)

      // Select second coordinate and place it
      wrapper.vm.selectedCoordinateIndex = 1
      await image.trigger('click', {
        clientX: 400,
        clientY: 300
      })

      expect(feature.coordinates[1].x).toBe(400)
      expect(feature.coordinates[1].y).toBe(300)

      wrapper.unmount()
    })
  })

  describe('Coordinate Marker Positioning', () => {
    it('should position single coordinate markers correctly on image', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set coordinates for journal site
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 575  // Center X
      journalSite.coordinates.y = 396  // Center Y
      await nextTick()
      await wrapper.vm.$nextTick()

      // Debug: Check the actual coordinates
      console.log('Journal site coordinates after setting:', journalSite.coordinates)
      console.log('Selected board dimensions:', wrapper.vm.selectedBoard?.dimensions)
      
      // Find the coordinate marker
      const markers = wrapper.findAll('.coordinate-marker')
      console.log('Found markers after setting coordinates:', markers.length)
      
      // Should have at least one marker now
      expect(markers.length).toBeGreaterThan(0)

      // Check positioning calculation
      const expectedLeftPercent = (575 / 1151) * 100
      const expectedTopPercent = (396 / 793) * 100

      const marker = markers[0]
      const style = marker.attributes('style')
      
      expect(style).toContain(`left: ${expectedLeftPercent}%`)
      expect(style).toContain(`top: ${expectedTopPercent}%`)

      wrapper.unmount()
    })

    it('should position array coordinate markers correctly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set coordinates for sonar track
      const sonarTrack = wrapper.vm.boardForm.features[1]
      sonarTrack.coordinates[0].x = 100
      sonarTrack.coordinates[0].y = 200
      sonarTrack.coordinates[1].x = 300
      sonarTrack.coordinates[1].y = 200
      await nextTick()
      await wrapper.vm.$nextTick()

      // Find the coordinate markers
      const markers = wrapper.findAll('.coordinate-marker')
      
      // Should have markers for the sonar track coordinates
      const sonarMarkers = markers.filter(marker => 
        marker.text().includes('S1')
      )
      
      expect(sonarMarkers.length).toBe(2)

      // Check first marker positioning
      const expectedLeft1 = (100 / 1151) * 100
      const expectedTop1 = (200 / 793) * 100
      
      const marker1Style = sonarMarkers[0].attributes('style')
      expect(marker1Style).toContain(`left: ${expectedLeft1}%`)
      expect(marker1Style).toContain(`top: ${expectedTop1}%`)

      // Check second marker positioning
      const expectedLeft2 = (300 / 1151) * 100
      const expectedTop2 = (200 / 793) * 100
      
      const marker2Style = sonarMarkers[1].attributes('style')
      expect(marker2Style).toContain(`left: ${expectedLeft2}%`)
      expect(marker2Style).toContain(`top: ${expectedTop2}%`)

      wrapper.unmount()
    })
  })

  describe('Coordinate Marker Visibility', () => {
    it('should not show markers for null coordinates', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Debug: Check what coordinates actually look like
      console.log('Journal site coordinates:', wrapper.vm.boardForm.features[0].coordinates)
      console.log('Sonar track coordinates:', wrapper.vm.boardForm.features[1].coordinates)

      // Initially, no markers should be visible (all coordinates are null)
      const markers = wrapper.findAll('.coordinate-marker')
      console.log('Found markers:', markers.length)
      markers.forEach((marker, i) => {
        console.log(`Marker ${i} style:`, marker.attributes('style'))
        console.log(`Marker ${i} display:`, marker.isVisible())
      })
      
      expect(markers.length).toBe(0)

      wrapper.unmount()
    })

    it('should show markers only after coordinates are set', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set coordinates for journal site
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 500
      journalSite.coordinates.y = 400
      await nextTick()
      await wrapper.vm.$nextTick()

      // Now should have one marker
      const markers = wrapper.findAll('.coordinate-marker')
      expect(markers.length).toBe(1)

      // Set one sonar track coordinate
      const sonarTrack = wrapper.vm.boardForm.features[1]
      sonarTrack.coordinates[0].x = 200
      sonarTrack.coordinates[0].y = 300
      await nextTick()
      await wrapper.vm.$nextTick()

      // Now should have two markers
      const markersAfter = wrapper.findAll('.coordinate-marker')
      expect(markersAfter.length).toBe(2)

      wrapper.unmount()
    })
  })

  describe('Image Container Structure', () => {
    it('should have correct container structure for positioning', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Check image container exists and has correct positioning
      const imageContainer = wrapper.find('.image-container')
      expect(imageContainer.exists()).toBe(true)
      
      // Check coordinate overlays container
      const overlays = wrapper.find('.coordinate-overlays')
      expect(overlays.exists()).toBe(true)

      // Image should exist within container
      const image = wrapper.find('.board-image')
      expect(image.exists()).toBe(true)

      wrapper.unmount()
    })
  })
})