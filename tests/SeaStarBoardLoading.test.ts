import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import BoardEditor from '@/pages/Game/BoardEditor.vue'
import { nextTick } from 'vue'

// Real Sea Star data from ocean-boards-zone-1.json
const realSeaStarZoneData = {
  zone_depth: 1,
  description: "Zone 1 ocean boards - shallow water depth with single gear symbol indicator",
  boards: [
    {
      id: 1,
      name: "The Sea Star",
      board_type: "starting",
      depth: 1,
      image_path: "/images/ocean-boards/zone-1/zone-1-board-1.jpg",
      dimensions: {
        width: 1151,
        height: 793
      },
      discovery_bonus: {
        reputation: 1,
        coordination: 1,
        dive_tokens: 4
      },
      arrival_bonus: {
        activation_disc: 1
      },
      special_rules: [],
      features: [
        {
          type: "journal_site",
          position: 1,
          field_symbol: "YELLOW_HEX_DIAMOND",
          coordinates: {
            x: 266,
            y: 261,
            radius: 30
          },
          linked_to: null
        },
        {
          type: "journal_site", 
          position: 2,
          field_symbol: "BROWN_HEX_WHITE_X",
          coordinates: {
            x: 889,
            y: 291,
            radius: 30
          },
          linked_to: null
        },
        {
          type: "sonar_track",
          position: 1,
          spaces: 3,
          discovery_options: ["1-2", "1-2", "1-2"],
          coordinates: [
            {
              space: 1,
              x: 122,
              y: 680,
              radius: 25
            },
            {
              space: 2, 
              x: 227,
              y: 680,
              radius: 25
            },
            {
              space: 3,
              x: 332,
              y: 680,
              radius: 25
            }
          ],
          linked_to: null
        },
        {
          type: "dive_site",
          position: 1,
          dive_token_count: 4,
          research_values: [2, 2, 3, 4],
          coordinates: {
            x: 969,
            y: 651,
            radius: 40,
            token_stack_offset: {
              x: 0,
              y: -5
            }
          },
          linked_to: null
        }
      ],
      links: [],
      notes: "Starting zone for Mission 1. Industrial oil rig platform with multiple dive sites. Large sonar array structure visible."
    }
  ]
}

describe('Sea Star Board Loading Test', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(realSeaStarZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  describe('Real Sea Star Data Loading', () => {
    it('should load zone data and make boards available', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      // Wait for initial zone data load
      await nextTick()
      await wrapper.vm.$nextTick()

      expect(fetchMock).toHaveBeenCalledWith('/ocean-boards-zone-1.json')
      expect(wrapper.vm.zoneData).toEqual(realSeaStarZoneData)
      expect(wrapper.vm.availableBoards).toHaveLength(1)
      expect(wrapper.vm.availableBoards[0].name).toBe('The Sea Star')
      
      wrapper.unmount()
    })

    it('should show The Sea Star in board selector dropdown', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Check that board selector shows the board
      const boardSelects = wrapper.findAll('select')
      const boardSelect = boardSelects[1] // Second select is for boards
      const options = boardSelect.findAll('option')
      
      expect(options.length).toBe(2) // 1 default + 1 board
      expect(options[1].text()).toBe('The Sea Star (ID: 1)')
      expect(options[1].element.value).toBe('1')
      
      wrapper.unmount()
    })

    it('should load The Sea Star board when selected by ID', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Simulate selecting The Sea Star by setting the board ID
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Check that the board was loaded
      expect(wrapper.vm.selectedBoard).not.toBeNull()
      expect(wrapper.vm.selectedBoard.name).toBe('The Sea Star')
      expect(wrapper.vm.selectedBoard.id).toBe(1)
      
      // Check that form data was populated
      expect(wrapper.vm.boardForm.name).toBe('The Sea Star')
      expect(wrapper.vm.boardForm.board_type).toBe('starting')
      expect(wrapper.vm.boardForm.features).toHaveLength(4)
      
      wrapper.unmount()
    })

    it('should show editor interface when Sea Star is loaded', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Initially should show no-selection
      expect(wrapper.find('.no-selection').exists()).toBe(true)
      expect(wrapper.find('.editor-main').exists()).toBe(false)

      // Select The Sea Star
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      // Should now show editor interface
      expect(wrapper.find('.no-selection').exists()).toBe(false)
      expect(wrapper.find('.editor-main').exists()).toBe(true)
      
      wrapper.unmount()
    })

    it('should handle Sea Star features correctly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      wrapper.vm.selectedBoardId = 1
      await nextTick()

      const features = wrapper.vm.boardForm.features
      expect(features).toHaveLength(4)
      
      // Check journal sites
      const journalSites = features.filter((f: any) => f.type === 'journal_site')
      expect(journalSites).toHaveLength(2)
      expect(journalSites[0].field_symbol).toBe('YELLOW_HEX_DIAMOND')
      expect(journalSites[1].field_symbol).toBe('BROWN_HEX_WHITE_X')
      
      // Check sonar track
      const sonarTracks = features.filter((f: any) => f.type === 'sonar_track')
      expect(sonarTracks).toHaveLength(1)
      expect(sonarTracks[0].spaces).toBe(3)
      expect(sonarTracks[0].coordinates).toHaveLength(3)
      
      // Check dive site
      const diveSites = features.filter((f: any) => f.type === 'dive_site')
      expect(diveSites).toHaveLength(1)
      expect(diveSites[0].dive_token_count).toBe(4)
      expect(diveSites[0].research_values).toEqual([2, 2, 3, 4])
      
      wrapper.unmount()
    })

    it('should handle sonar track coordinates array properly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      wrapper.vm.selectedBoardId = 1
      await nextTick()

      const sonarTrack = wrapper.vm.boardForm.features.find((f: any) => f.type === 'sonar_track')
      expect(sonarTrack).toBeDefined()
      expect(Array.isArray(sonarTrack.coordinates)).toBe(true)
      expect(sonarTrack.coordinates).toHaveLength(3)
      
      sonarTrack.coordinates.forEach((coord: any, index: number) => {
        expect(coord).toHaveProperty('space')
        expect(coord).toHaveProperty('x')
        expect(coord).toHaveProperty('y')
        expect(coord).toHaveProperty('radius')
        expect(coord.space).toBe(index + 1)
      })
      
      wrapper.unmount()
    })

    it('should test watcher functionality directly', async () => {
      const wrapper = mount(BoardEditor, {
        global: { stubs: { Head: true } }
      })

      await nextTick()
      await wrapper.vm.$nextTick()

      // Log initial state
      console.log('Initial selectedBoardId:', wrapper.vm.selectedBoardId)
      console.log('Initial selectedBoard:', wrapper.vm.selectedBoard)
      console.log('Zone data loaded:', !!wrapper.vm.zoneData)
      console.log('Available boards:', wrapper.vm.zoneData?.boards?.length)

      // Test the watcher by changing selectedBoardId
      wrapper.vm.selectedBoardId = 1
      await nextTick()

      console.log('After setting ID to 1:')
      console.log('selectedBoardId:', wrapper.vm.selectedBoardId)
      console.log('selectedBoard:', wrapper.vm.selectedBoard?.name)
      console.log('boardForm.name:', wrapper.vm.boardForm.name)

      expect(wrapper.vm.selectedBoardId).toBe(1)
      expect(wrapper.vm.selectedBoard).not.toBeNull()
      expect(wrapper.vm.selectedBoard.name).toBe('The Sea Star')
      
      wrapper.unmount()
    })
  })
})