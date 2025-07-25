import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import BoardEditor from '@/pages/Game/BoardEditor.vue'
import { nextTick } from 'vue'

// Mock HTMLCanvasElement and CanvasRenderingContext2D
class MockCanvasRenderingContext2D {
  fillStyle = ''
  strokeStyle = ''
  lineWidth = 1
  font = ''
  textAlign = ''
  textBaseline = ''
  
  clearRect = vi.fn()
  drawImage = vi.fn()
  beginPath = vi.fn()
  arc = vi.fn()
  fill = vi.fn()
  stroke = vi.fn()
  fillText = vi.fn()
}

const mockCanvas = {
  getContext: vi.fn(() => new MockCanvasRenderingContext2D()),
  width: 0,
  height: 0,
  clientWidth: 800,
  clientHeight: 600,
  parentElement: {
    clientWidth: 800,
    clientHeight: 600
  },
  getBoundingClientRect: () => ({
    left: 0,
    top: 0,
    width: 800,
    height: 600
  })
}

// Mock Image
global.Image = class MockImage {
  onload: (() => void) | null = null
  src = ''
  width = 1151
  height = 793
  
  constructor() {
    // Simulate image load after next tick
    setTimeout(() => {
      if (this.onload) {
        this.onload()
      }
    }, 0)
  }
} as any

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

describe('Canvas Coordinate Rendering Tests', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  describe('Canvas Initialization', () => {
    it('should initialize canvas when board is selected', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas element
      const mockCanvasElement = mockCanvas
      wrapper.vm.boardCanvas = mockCanvasElement as any

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Should have initialized canvas context
      expect(wrapper.vm.canvasContext).toBeTruthy()

      wrapper.unmount()
    })

    it('should handle canvas click events and place coordinates', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas element and load board
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.canvasContext = new MockCanvasRenderingContext2D() as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true
      wrapper.vm.canvasScale = 0.8 // 80% scale

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select journal site
      wrapper.vm.selectedFeatureIndex = 0
      wrapper.vm.selectedCoordinateIndex = null
      await nextTick()

      // Simulate canvas click
      await wrapper.vm.onCanvasClick({
        clientX: 400, // Canvas coordinates
        clientY: 300
      } as MouseEvent)

      const feature = wrapper.vm.boardForm.features[0]
      
      // Should convert canvas coordinates to image coordinates
      // 400 / 0.8 = 500, 300 / 0.8 = 375
      expect(feature.coordinates.x).toBe(500)
      expect(feature.coordinates.y).toBe(375)

      wrapper.unmount()
    })

    it('should handle coordinate clamping in canvas context', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas element and load board
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.canvasContext = new MockCanvasRenderingContext2D() as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true
      wrapper.vm.canvasScale = 1.0

      // Load the board
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Select journal site
      wrapper.vm.selectedFeatureIndex = 0
      wrapper.vm.selectedCoordinateIndex = null
      await nextTick()

      // Simulate canvas click beyond image bounds
      await wrapper.vm.onCanvasClick({
        clientX: 1300, // Beyond image width
        clientY: 900   // Beyond image height
      } as MouseEvent)

      const feature = wrapper.vm.boardForm.features[0]
      
      // Coordinates should be clamped to image bounds
      expect(feature.coordinates.x).toBe(1151) // Clamped to image width
      expect(feature.coordinates.y).toBe(793)  // Clamped to image height

      wrapper.unmount()
    })
  })

  describe('Canvas Drawing Functions', () => {
    it('should draw coordinate markers on canvas', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas setup
      const mockContext = new MockCanvasRenderingContext2D()
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.canvasContext = mockContext as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true
      wrapper.vm.canvasScale = 1.0

      // Load the board and set coordinates
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set valid coordinates
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 575
      journalSite.coordinates.y = 396

      const sonarTrack = wrapper.vm.boardForm.features[1]
      sonarTrack.coordinates[0].x = 200
      sonarTrack.coordinates[0].y = 300

      // Draw canvas
      wrapper.vm.drawCanvas()

      // Should have called drawing methods
      expect(mockContext.clearRect).toHaveBeenCalled()
      expect(mockContext.drawImage).toHaveBeenCalled()
      expect(mockContext.beginPath).toHaveBeenCalled()
      expect(mockContext.arc).toHaveBeenCalled()
      expect(mockContext.fill).toHaveBeenCalled()
      expect(mockContext.stroke).toHaveBeenCalled()
      expect(mockContext.fillText).toHaveBeenCalled()

      wrapper.unmount()
    })

    it('should apply correct styling for selected and hovered markers', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas setup
      const mockContext = new MockCanvasRenderingContext2D()
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.canvasContext = mockContext as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true
      wrapper.vm.canvasScale = 1.0

      // Load the board and set coordinates
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set valid coordinates
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 575
      journalSite.coordinates.y = 396

      // Select the feature
      wrapper.vm.selectedFeatureIndex = 0
      wrapper.vm.selectedCoordinateIndex = null

      // Draw canvas
      wrapper.vm.drawCanvas()

      // Should have applied selected styling (blue)
      expect(mockContext.fillStyle).toContain('123, 255') // Blue color
      expect(mockContext.strokeStyle).toBe('#007bff')
      expect(mockContext.lineWidth).toBe(3)

      wrapper.unmount()
    })

    it('should handle canvas resize correctly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas element
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true

      // Test resize function
      wrapper.vm.resizeCanvas()

      // Should have calculated canvas scale
      expect(wrapper.vm.canvasScale).toBeGreaterThan(0)
      expect(wrapper.vm.canvasScale).toBeLessThanOrEqual(1)

      wrapper.unmount()
    })
  })

  describe('Mouse Interaction', () => {
    it('should detect hover over coordinate markers', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Mock canvas setup
      wrapper.vm.boardCanvas = mockCanvas as any
      wrapper.vm.canvasContext = new MockCanvasRenderingContext2D() as any
      wrapper.vm.boardImage = new Image() as any
      wrapper.vm.imageLoaded = true
      wrapper.vm.canvasScale = 1.0

      // Load the board and set coordinates
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Set coordinates for journal site
      const journalSite = wrapper.vm.boardForm.features[0]
      journalSite.coordinates.x = 400
      journalSite.coordinates.y = 300

      // Simulate mouse move over the marker
      wrapper.vm.onCanvasMouseMove({
        clientX: 400, // Directly over marker
        clientY: 300
      } as MouseEvent)

      // Should detect hover
      expect(wrapper.vm.hoveredFeatureIndex).toBe(0)

      // Simulate mouse move away from marker
      wrapper.vm.onCanvasMouseMove({
        clientX: 100, // Far from marker
        clientY: 100
      } as MouseEvent)

      // Should clear hover
      expect(wrapper.vm.hoveredFeatureIndex).toBeNull()

      wrapper.unmount()
    })

    it('should clear hover on mouse leave', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Set hover state
      wrapper.vm.hoveredFeatureIndex = 0

      // Simulate mouse leave
      wrapper.vm.onCanvasMouseLeave()

      // Should clear hover
      expect(wrapper.vm.hoveredFeatureIndex).toBeNull()

      wrapper.unmount()
    })
  })
})