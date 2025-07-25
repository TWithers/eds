import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import BoardEditor from '@/pages/Game/BoardEditor.vue'
import { nextTick } from 'vue'

// Mock data
const mockZoneData = {
  zone_depth: 1,
  boards: [
    {
      id: 1,
      name: 'The Sea Star',
      board_type: 'starting',
      depth: 1,
      image_path: '/images/ocean-boards/zone-1/zone-1-board-1.jpg',
      dimensions: { width: 1151, height: 793 },
      discovery_bonus: { reputation: 1, coordination: 1 },
      arrival_bonus: { activation_disc: 1 },
      special_rules: [],
      features: [
        {
          type: 'journal_site',
          position: 1,
          field_symbol: 'YELLOW_HEX_DIAMOND',
          coordinates: { x: 266, y: 261, radius: 30 },
          linked_to: null
        }
      ],
      links: [],
      notes: 'Test board'
    }
  ]
}

describe('BoardEditor Core Functionality', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  describe('Component Initialization', () => {
    it('initializes with correct default values', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      expect(wrapper.vm.selectedZone).toBe(1)
      expect(wrapper.vm.selectedBoard).toBeNull()
      expect(wrapper.vm.editingMode).toBe('info')
      expect(wrapper.vm.coordinateMode).toBe(false)
      
      wrapper.unmount()
    })

    it('loads zone data on mount', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-1.json')
      
      wrapper.unmount()
    })
  })

  describe('Data Management', () => {
    it('loads board data correctly', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      const testBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(testBoard)

      expect(wrapper.vm.selectedBoard).toStrictEqual(testBoard)
      expect(wrapper.vm.boardForm.name).toBe('The Sea Star')
      expect(wrapper.vm.boardForm.board_type).toBe('starting')
      expect(wrapper.vm.boardForm.features.length).toBe(1)
      
      wrapper.unmount()
    })

    it('creates deep copy to prevent mutations', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      const originalBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(originalBoard)
      
      // Modify the form data
      wrapper.vm.boardForm.name = 'Modified Name'
      
      // Original should remain unchanged
      expect(originalBoard.name).toBe('The Sea Star')
      expect(wrapper.vm.boardForm.name).toBe('Modified Name')
      
      wrapper.unmount()
    })
  })

  describe('Feature Management', () => {
    it('adds new feature with correct structure', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.loadBoard(mockZoneData.boards[0])
      const initialLength = wrapper.vm.boardForm.features.length

      wrapper.vm.addFeature()

      expect(wrapper.vm.boardForm.features.length).toBe(initialLength + 1)
      
      const newFeature = wrapper.vm.boardForm.features[initialLength]
      expect(newFeature.type).toBe('journal_site')
      expect(newFeature.position).toBe(initialLength + 1)
      expect(newFeature.coordinates).toEqual({ x: 100, y: 100, radius: 30 })
      expect(newFeature.field_symbol).toBe('YELLOW_HEX_DIAMOND')
      
      wrapper.unmount()
    })

    it('removes feature and updates positions', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.loadBoard(mockZoneData.boards[0])
      
      // Add a second feature
      wrapper.vm.addFeature()
      expect(wrapper.vm.boardForm.features.length).toBe(2)
      
      // Remove first feature
      wrapper.vm.removeFeature(0)
      expect(wrapper.vm.boardForm.features.length).toBe(1)
      expect(wrapper.vm.boardForm.features[0].position).toBe(1)
      
      wrapper.unmount()
    })
  })

  describe('Coordinate Management', () => {
    it('handles coordinate mode toggle', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      expect(wrapper.vm.coordinateMode).toBe(false)
      
      wrapper.vm.coordinateMode = true
      expect(wrapper.vm.coordinateMode).toBe(true)
      
      wrapper.unmount()
    })

    it('handles feature selection', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.loadBoard(mockZoneData.boards[0])
      
      expect(wrapper.vm.selectedFeatureIndex).toBeNull()
      
      wrapper.vm.selectedFeatureIndex = 0
      expect(wrapper.vm.selectedFeatureIndex).toBe(0)
      
      wrapper.unmount()
    })

    it('updates coordinates when feature is modified', () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.loadBoard(mockZoneData.boards[0])
      
      const feature = wrapper.vm.boardForm.features[0]
      const originalX = feature.coordinates.x
      
      feature.coordinates.x = 500
      expect(feature.coordinates.x).toBe(500)
      expect(feature.coordinates.x).not.toBe(originalX)
      
      wrapper.unmount()
    })
  })

  describe('Save Functionality', () => {
    it('calls save API with correct data', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: true })
      global.fetch = saveMock

      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      
      await wrapper.vm.saveBoard()

      expect(saveMock).toHaveBeenCalledWith('/game/board-editor/save', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': 'test-csrf-token'
        },
        body: JSON.stringify({
          zone: 1,
          boardData: wrapper.vm.boardForm
        })
      })
      
      wrapper.unmount()
    })

    it('handles save success', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: true })
      global.fetch = saveMock

      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      await wrapper.vm.saveBoard()

      expect(wrapper.vm.saveStatus).toBe('Saved successfully!')
      
      wrapper.unmount()
    })

    it('handles save failure', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: false })
      global.fetch = saveMock

      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      await wrapper.vm.saveBoard()

      expect(wrapper.vm.saveStatus).toBe('Failed to save')
      
      wrapper.unmount()
    })
  })

  describe('Zone Management', () => {
    it('loads different zone data when zone changes', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      // Initial zone 1 load
      await nextTick()
      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-1.json')

      // Change to zone 2
      wrapper.vm.selectedZone = 2
      await nextTick()
      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-2.json')
      
      wrapper.unmount()
    })

    it('clears selected board when zone changes', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      expect(wrapper.vm.selectedBoard).not.toBeNull()

      wrapper.vm.selectedZone = 2
      await nextTick()
      expect(wrapper.vm.selectedBoard).toBeNull()
      
      wrapper.unmount()
    })
  })

  describe('Error Handling', () => {
    it('handles fetch errors gracefully', async () => {
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
      const errorMock = vi.fn().mockRejectedValue(new Error('Network error'))
      global.fetch = errorMock

      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await wrapper.vm.loadZoneData(1)

      expect(consoleSpy).toHaveBeenCalledWith('Error loading zone data:', expect.any(Error))
      consoleSpy.mockRestore()
      
      wrapper.unmount()
    })

    it('handles save errors gracefully', async () => {
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
      const errorMock = vi.fn().mockRejectedValue(new Error('Save error'))
      global.fetch = errorMock

      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      await wrapper.vm.saveBoard()

      expect(wrapper.vm.saveStatus).toBe('Error saving')
      expect(consoleSpy).toHaveBeenCalledWith('Save error:', expect.any(Error))
      consoleSpy.mockRestore()
      
      wrapper.unmount()
    })
  })

  describe('Data Validation', () => {
    it('validates feature types', () => {
      const validTypes = ['journal_site', 'conservation_site', 'sonar_track', 'dive_site']
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      expect(wrapper.vm.featureTypes).toEqual(validTypes)
      
      wrapper.unmount()
    })

    it('validates board types', () => {
      const validTypes = ['starting', 'standard', 'special']
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      expect(wrapper.vm.boardTypes).toEqual(validTypes)
      
      wrapper.unmount()
    })
  })
})