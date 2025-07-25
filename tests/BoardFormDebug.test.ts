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

describe('Board Form Debug Test', () => {
  const fetchMock = vi.fn()

  beforeEach(() => {
    fetchMock.mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(realSeaStarZoneData)
    })
    global.fetch = fetchMock
    vi.clearAllMocks()
  })

  it('should debug the board form state when loading The Sea Star', async () => {
    const wrapper = mount(BoardEditor, {
      global: { stubs: { Head: true } }
    })

    // Wait for initial zone data load
    await nextTick()
    await wrapper.vm.$nextTick()

    console.log('=== BEFORE BOARD SELECTION ===')
    console.log('selectedBoardId:', wrapper.vm.selectedBoardId)
    console.log('selectedBoard:', wrapper.vm.selectedBoard)
    console.log('boardForm:', wrapper.vm.boardForm)
    console.log('boardForm.features length:', wrapper.vm.boardForm.features ? wrapper.vm.boardForm.features.length : 'undefined')

    // Select The Sea Star
    wrapper.vm.selectedBoardId = 1
    await nextTick()

    console.log('=== AFTER BOARD SELECTION ===')
    console.log('selectedBoardId:', wrapper.vm.selectedBoardId)
    console.log('selectedBoard:', wrapper.vm.selectedBoard)
    console.log('selectedBoard name:', wrapper.vm.selectedBoard?.name)
    console.log('boardForm:', JSON.stringify(wrapper.vm.boardForm, null, 2))
    
    if (wrapper.vm.boardForm.features) {
      console.log('=== FEATURES ANALYSIS ===')
      wrapper.vm.boardForm.features.forEach((feature: any, index: number) => {
        console.log(`Feature ${index}:`, {
          type: feature?.type,
          hasCoordinates: !!feature?.coordinates,
          coordinatesType: Array.isArray(feature?.coordinates) ? 'array' : typeof feature?.coordinates,
          coordinates: feature?.coordinates
        })
      })
    }

    expect(wrapper.vm.selectedBoard).not.toBeNull()
    expect(wrapper.vm.boardForm.features).toBeDefined()
    
    wrapper.unmount()
  })
})