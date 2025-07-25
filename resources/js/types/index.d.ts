import type { LucideIcon } from 'lucide-vue-next';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
};

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

// Ocean Board Types
export interface Coordinates {
    x: number;
    y: number;
}

export interface BoardFeature {
    id: number;
    type: 'journal' | 'sonar' | 'dive' | 'conserve';
    coordinates: Coordinates;
    research: number;
    journal_type: string | null;
    bonus: string[];
    sonar_draw: string[] | null;
    dive_tokens: number | null;
}

export interface BoardLink {
    feature_ids: number[];
    bonus: string[];
}

export interface OceanBoard {
    id: number;
    zone: number;
    name: string;
    board_type: 'starting' | 'standard' | 'special';
    discovery_bonus: string[];
    arrival_bonus: string[];
    features: BoardFeature[];
    links: BoardLink[];
    sonar_groups: any[];
    image_path: string;
    special?: string;
}

// Mission Types
export interface MissionGoal {
    id: number;
    title: string;
    description: string;
    icon: string;
    points: number[];
    type: string;
    cooperative_thresholds: {
        [players: string]: number;
    };
}

export interface MissionOceanBoardSetup {
    id: number | null;
    name: string;
    position: {
        column: string; // A-E
        zone: number; // 1-5
    };
    zone: number;
    is_random?: boolean;
    random_zone?: number;
    is_launch_board?: boolean; // Whether players launch from this board
}

export interface MissionSetup {
    ocean_boards: MissionOceanBoardSetup[];
    special_rules: string[];
    max_depth?: number; // Maximum zone depth (default: 5)
    max_columns?: number; // Maximum column count (default: 5)
}

export interface ImpactHex {
    type: 'entry' | 'standard' | 'reward' | 'special';
    points: number;
    color: 'blue' | 'green' | 'gold';
    rewards: string[]; // Array of reward type strings
    coordinates: Coordinates;
    qr?: {
        q: number;
        r: number;
    };
    isStarter?: boolean; // Identifies starter nodes for pathfinding
}

export interface MissionImpactBoard {
    hexes: {
        [coordinates: string]: ImpactHex;
    };
    rotation?: number; // Rotation in degrees for all hexes
}

export interface MissionCooperativeGoals {
    impact_board: {
        [players: string]: number;
    };
    description: string;
}

export interface Mission {
    id: number;
    name: string;
    description: string;
    player_count: number[];
    setup: MissionSetup;
    impact_board: MissionImpactBoard;
    goals: MissionGoal[];
    cooperative_goals: MissionCooperativeGoals;
    image_path: string;
}
