import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest'
import { mount, VueWrapper } from '@vue/test-utils'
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
        },
        {
          type: 'conservation_site',
          position: 1,
          research_cost: 2,
          coordinates: { x: 400, y: 300, radius: 25 },
          linked_to: null
        }
      ],
      links: [],
      notes: 'Test board'
    },
    {
      id: 2,
      name: 'Test Board 2',
      board_type: 'standard',
      depth: 1,
      image_path: '/images/ocean-boards/zone-1/zone-1-board-2.jpg',
      dimensions: { width: 1151, height: 793 },
      discovery_bonus: {},
      arrival_bonus: {},
      special_rules: [],
      features: [
        {
          type: 'dive_site',
          position: 1,
          dive_token_count: 2,
          coordinates: { x: 500, y: 400, radius: 40 },
          linked_to: null
        }
      ],
      links: [],
      notes: ''
    }
  ]
}

describe('BoardEditor', () => {
  let wrapper: VueWrapper<any>
  const fetchMock = vi.fn()

  beforeEach(() => {
    // Setup fetch mock
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockZoneData)
    })
    global.fetch = fetchMock

    wrapper = mount(BoardEditor, {
      global: {
        stubs: {
          Head: true
        }
      }
    })
  })

  afterEach(() => {
    wrapper.unmount()
    vi.clearAllMocks()
  })

  describe('Initial State', () => {
    it('renders the editor with correct title', () => {
      expect(wrapper.find('.editor-title').text()).toBe('Ocean Board Editor')
    })

    it('shows zone selector with all 5 zones', () => {
      const zoneSelect = wrapper.find('select').element as HTMLSelectElement
      expect(zoneSelect.options.length).toBe(5)
      expect(zoneSelect.options[0].textContent).toBe('Zone 1')
      expect(zoneSelect.options[4].textContent).toBe('Zone 5')
    })

    it('has default zone 1 selected', () => {
      expect(wrapper.vm.selectedZone).toBe(1)
    })

    it('shows no-selection message when no board is selected', () => {
      expect(wrapper.find('.no-selection').text()).toContain('Select a zone and board to start editing')
    })
  })

  describe('Zone Data Loading', () => {
    it('loads zone data on mount', async () => {
      await nextTick()
      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-1.json')
    })

    it('shows loading state during data fetch', async () => {
      const pendingWrapper = mount(BoardEditor)
      expect(pendingWrapper.find('.loading-state').exists()).toBe(true)
      pendingWrapper.unmount()
    })

    it('populates board selector after data loads', async () => {
      await nextTick()
      await wrapper.vm.$nextTick()
      
      const boardSelect = wrapper.findAll('select')[1]
      const options = boardSelect.findAll('option')
      expect(options.length).toBe(3) // 1 default + 2 boards
      expect(options[1].text()).toContain('The Sea Star (ID: 1)')
      expect(options[2].text()).toContain('Test Board 2 (ID: 2)')
    })
  })

  describe('Board Selection', () => {
    beforeEach(async () => {
      await nextTick()
      await wrapper.vm.$nextTick()
    })

    it('loads board data when board is selected', async () => {
      // Simulate board selection
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      await nextTick()

      expect(wrapper.vm.boardForm.name).toBe('The Sea Star')
      expect(wrapper.vm.boardForm.board_type).toBe('starting')
      expect(wrapper.vm.boardForm.features.length).toBe(2)
    })

    it('shows editor main area when board is selected', async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      await nextTick()

      expect(wrapper.find('.editor-main').exists()).toBe(true)
      expect(wrapper.find('.no-selection').exists()).toBe(false)
    })
  })

  describe('Tab Navigation', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      await nextTick()
    })

    it('has three mode tabs', () => {
      const tabs = wrapper.findAll('.tab-btn')
      expect(tabs.length).toBe(3)
      expect(tabs[0].text()).toBe('Board Info')
      expect(tabs[1].text()).toBe('Features')
      expect(tabs[2].text()).toBe('Coordinates')
    })

    it('shows board info panel by default', () => {
      expect(wrapper.vm.editingMode).toBe('info')
      expect(wrapper.find('.editor-panel').exists()).toBe(true)
    })

    it('switches to features panel when tab is clicked', async () => {
      const featuresTab = wrapper.findAll('.tab-btn')[1]
      await featuresTab.trigger('click')
      
      expect(wrapper.vm.editingMode).toBe('features')
      expect(wrapper.find('.features-list').exists()).toBe(true)
    })

    it('switches to coordinates panel when tab is clicked', async () => {
      const coordinatesTab = wrapper.findAll('.tab-btn')[2]
      await coordinatesTab.trigger('click')
      
      expect(wrapper.vm.editingMode).toBe('coordinates')
      expect(wrapper.find('.coordinates-list').exists()).toBe(true)
    })
  })

  describe('Board Info Editing', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      await nextTick()
    })

    it('shows board name input with current value', () => {
      const nameInput = wrapper.find('input[type="text"]')
      expect((nameInput.element as HTMLInputElement).value).toBe('The Sea Star')
    })

    it('updates board name when input changes', async () => {
      const nameInput = wrapper.find('input[type="text"]')
      await nameInput.setValue('New Board Name')
      
      expect(wrapper.vm.boardForm.name).toBe('New Board Name')
    })

    it('shows board type selector', () => {
      const typeSelect = wrapper.find('select')
      expect(typeSelect.exists()).toBe(true)
      expect((typeSelect.element as HTMLSelectElement).value).toBe('starting')
    })

    it('shows depth input', () => {
      const depthInput = wrapper.find('input[type="number"]')
      expect((depthInput.element as HTMLInputElement).value).toBe('1')
    })
  })

  describe('Features Management', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      wrapper.vm.editingMode = 'features'
      await nextTick()
    })

    it('displays existing features', () => {
      const featureItems = wrapper.findAll('.feature-item')
      expect(featureItems.length).toBe(2)
    })

    it('shows feature details correctly', () => {
      const firstFeature = wrapper.findAll('.feature-item')[0]
      expect(firstFeature.find('.feature-title').text()).toBe('journal_site 1')
    })

    it('adds new feature when add button is clicked', async () => {
      const addButton = wrapper.find('.btn-primary')
      await addButton.trigger('click')
      
      expect(wrapper.vm.boardForm.features.length).toBe(3)
      expect(wrapper.vm.boardForm.features[2].type).toBe('journal_site')
    })

    it('removes feature when remove button is clicked', async () => {
      const removeButton = wrapper.find('.btn-danger')
      await removeButton.trigger('click')
      
      expect(wrapper.vm.boardForm.features.length).toBe(1)
    })

    it('updates feature positions after removal', async () => {
      // Remove first feature
      const removeButton = wrapper.find('.btn-danger')
      await removeButton.trigger('click')
      
      expect(wrapper.vm.boardForm.features[0].position).toBe(1)
    })
  })

  describe('Coordinate Editing', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      wrapper.vm.editingMode = 'coordinates'
      await nextTick()
    })

    it('shows coordinate editing mode toggle', () => {
      const editModeBtn = wrapper.find('.btn-primary')
      expect(editModeBtn.text()).toBe('Edit Mode')
    })

    it('toggles coordinate mode when button is clicked', async () => {
      const editModeBtn = wrapper.find('.btn-primary')
      await editModeBtn.trigger('click')
      
      expect(wrapper.vm.coordinateMode).toBe(true)
      expect(editModeBtn.text()).toBe('Exit Edit Mode')
    })

    it('shows coordinate list for features', () => {
      const coordinateItems = wrapper.findAll('.coordinate-item')
      expect(coordinateItems.length).toBe(2)
    })

    it('allows manual coordinate input', async () => {
      const coordInput = wrapper.find('.coord-input')
      await coordInput.setValue('500')
      
      expect(wrapper.vm.boardForm.features[0].coordinates.x).toBe(500)
    })
  })

  describe('Image Interaction', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      wrapper.vm.editingMode = 'coordinates'
      wrapper.vm.coordinateMode = true
      wrapper.vm.selectedFeatureIndex = 0
      await nextTick()
    })

    it('shows crosshair cursor in coordinate mode', () => {
      const image = wrapper.find('.board-image')
      expect(image.attributes('style')).toContain('cursor: crosshair')
    })

    it('updates coordinates when image is clicked', async () => {
      const image = wrapper.find('.board-image')
      
      // Mock image dimensions and click event
      Object.defineProperty(image.element, 'naturalWidth', { value: 1151 })
      Object.defineProperty(image.element, 'naturalHeight', { value: 793 })
      Object.defineProperty(image.element, 'getBoundingClientRect', {
        value: () => ({ left: 0, top: 0, width: 1151, height: 793 })
      })
      
      await image.trigger('click', {
        clientX: 575,  // Half width
        clientY: 396   // Half height
      })
      
      expect(wrapper.vm.boardForm.features[0].coordinates.x).toBe(575)
      expect(wrapper.vm.boardForm.features[0].coordinates.y).toBe(396)
    })
  })

  describe('Coordinate Markers', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      await nextTick()
    })

    it('displays coordinate markers for features', () => {
      const markers = wrapper.findAll('.coordinate-marker')
      expect(markers.length).toBe(2)
    })

    it('applies correct styling for different feature types', () => {
      const markers = wrapper.findAll('.coordinate-marker')
      expect(markers[0].classes()).toContain('journal_site')
      expect(markers[1].classes()).toContain('conservation_site')
    })

    it('shows active marker when feature is selected', async () => {
      wrapper.vm.selectedFeatureIndex = 0
      await nextTick()
      
      const activeMarker = wrapper.find('.coordinate-marker.active')
      expect(activeMarker.exists()).toBe(true)
    })
  })

  describe('Save Functionality', () => {
    beforeEach(async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      await nextTick()
    })

    it('shows save button', () => {
      const saveButton = wrapper.find('.btn-success')
      expect(saveButton.text()).toBe('Save Changes')
    })

    it('calls save API when save button is clicked', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: true })
      global.fetch = saveMock
      
      const saveButton = wrapper.find('.btn-success')
      await saveButton.trigger('click')
      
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
    })

    it('shows saving state during save', async () => {
      wrapper.vm.saving = true
      await nextTick()
      
      const saveButton = wrapper.find('.btn-success')
      expect(saveButton.text()).toBe('Saving...')
      expect(saveButton.attributes('disabled')).toBeDefined()
    })

    it('shows success message after successful save', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: true })
      global.fetch = saveMock
      
      await wrapper.vm.saveBoard()
      
      expect(wrapper.vm.saveStatus).toBe('Saved successfully!')
    })

    it('shows error message on save failure', async () => {
      const saveMock = vi.fn().mockResolvedValue({ ok: false })
      global.fetch = saveMock
      
      await wrapper.vm.saveBoard()
      
      expect(wrapper.vm.saveStatus).toBe('Failed to save')
    })
  })

  describe('Zone Switching', () => {
    it('loads new zone data when zone is changed', async () => {
      wrapper.vm.selectedZone = 2
      await nextTick()
      
      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-2.json')
    })

    it('clears selected board when zone changes', async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.selectedZone = 3
      await nextTick()
      
      expect(wrapper.vm.selectedBoard).toBeNull()
    })
  })

  describe('Error Handling', () => {
    it('handles fetch errors gracefully', async () => {
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
      fetchMock.mockRejectedValue(new Error('Network error'))
      
      await wrapper.vm.loadZoneData(1)
      
      expect(consoleSpy).toHaveBeenCalledWith('Error loading zone data:', expect.any(Error))
      consoleSpy.mockRestore()
    })

    it('handles save errors gracefully', async () => {
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {})
      global.fetch = vi.fn().mockRejectedValue(new Error('Save error'))
      
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      await wrapper.vm.saveBoard()
      
      expect(wrapper.vm.saveStatus).toBe('Error saving')
      expect(consoleSpy).toHaveBeenCalledWith('Save error:', expect.any(Error))
      consoleSpy.mockRestore()
    })
  })

  describe('Data Integrity', () => {
    it('creates deep copy of board data to avoid mutations', async () => {
      const originalBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(originalBoard)
      
      // Modify the form data
      wrapper.vm.boardForm.name = 'Modified Name'
      
      // Original should remain unchanged
      expect(originalBoard.name).toBe('The Sea Star')
      expect(wrapper.vm.boardForm.name).toBe('Modified Name')
    })

    it('maintains feature array integrity during operations', async () => {
      wrapper.vm.selectedBoard = mockZoneData.boards[0]
      wrapper.vm.loadBoard(mockZoneData.boards[0])
      
      const originalLength = wrapper.vm.boardForm.features.length
      wrapper.vm.addFeature()
      expect(wrapper.vm.boardForm.features.length).toBe(originalLength + 1)
      
      wrapper.vm.removeFeature(0)
      expect(wrapper.vm.boardForm.features.length).toBe(originalLength)
    })
  })
})