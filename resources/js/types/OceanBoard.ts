import { BonusType, FeatureType, JournalSymbols, OceanBoardSpecialRules } from '@/types/enums';

export interface OceanBoard {
  id: string;                    // UUID of the placed ocean board instance
  game_id: string;              // UUID of the game this board belongs to
  ocean_board_id: number;       // ID of the default ocean board template (1-8 for zone 1, etc.)
  column: number;               // Grid column position (1-based, e.g., 2, 3, 4)
  depth: number;                // Grid depth/row position (1-based, e.g., 1, 2)
  created_at: string;           // Timestamp when board was placed
  updated_at: string;           // Timestamp when board was last updated
  is_mission_launch_zone: boolean; // Whether this board is the mission launch zone (only one per game)
  default_ocean_board: DefaultOceanBoard;
  current_state: OceanBoardState; // Current state of the board with dive tokens and features
  activation_discs: string[]; // Array of UUIDs for activation discs placed on this board
}

export interface OceanBoardState {
    dive_token_stacks: null[][]; // 2D array of stacks of dive tokens with all values as null to prevent peaking
    features: FeatureState[];     // Array of feature states on the board
}

export interface FeatureState {
    id: number;                // Unique ID of the feature (1-8 for zone 1, etc.) for the default ocean board
    disc_id: null|string;           // Uuid of the activation disc used to activate this feature
    actionable: boolean;         // Whether this feature can be activated by a player at the current time
}

export interface DefaultOceanBoard {
    // arrival bonus is an array of app/Enums/Reward.php
    arrival_bonus: BonusType[]; // Rewards given when the board is placed
    board_type: string; // Type of board (e.g., "sea_star", "coral_garden")
    discovery_bonus: BonusType[]; // Rewards given when a discovery token is placed on the board
    features: Feature[];
    id: number; // Unique ID of the default ocean board (1-8 for zone 1, etc.)
    image_path: string; // Relative path to the board image
    links: FeatureLink[];
    name: string; // Name of the board (e.g., "Sea Star", "Coral Garden")
    sonar_groups: number[][]; // Array of each sonar group feature ids, in the order they must be activated
    special: null|OceanBoardSpecialRules;
    zone: number; // Zone number/Depth (1-5)
}

export interface Feature{
    id: number;                // Unique ID of the feature (1-8 for zone 1, etc.) for the default ocean board
    bonus: BonusType[];         // Rewards given when this feature is activated
    dive_tokens: null|number; // Number of dive tokens in initial starting stack for this feature, or null if it is not a dive site
    journal_type: JournalSymbols; // Journal symbol type for this feature
    research: number;           // Research cost to activate this feature
    coordinates: {
        x: number; // X coordinate on the board (1-4 for zone 1, etc.)
        y: number; // Y coordinate on the board (1-4 for zone 1
    }
    sonar_draw: number[]; // which ocean board zones can be drawn from this feature when it is a sonar feature
    type: FeatureType;
}

export interface FeatureLink {
    feature_ids: number[]; // Array of feature IDs that are linked together
    bonus: BonusType[]; // Rewards given when this link is activated
}
