# Database Design - Revised Architecture

## Overview

This database schema is designed for **game state persistence only**. All static game data (specialists, journals, ocean boards, dive tokens) is stored in JSON files under `resources/data/` for better performance and maintainability.

## Static Data (JSON Files)
- `specialists.json` - All specialist cards with promotion data
- `journals.json` - All journal cards with rewards and actions  
- `ocean-boards/` - Ocean board configurations by zone
- `dive-tokens.json` - Dive token configurations and bonuses
- `missions/` - Mission-specific data and goals

## Event Sourcing with Verbs

The application uses the Verbs package for event sourcing, enabling:
- Complete game action history and replay
- Reliable state reconstruction from events
- Audit trails for debugging and analysis
- Rollback capabilities

## Core Database Tables

### games
- `id` (Primary Key)
- `mission` (Integer) - Mission number (1-10)
- `current_players` (Integer) - Current player count
- `status` (Enum) - setup, playing, completed, abandoned
- `current_round` (Integer) - 1-6 (1-7 for solo)
- `current_phase` (Enum) - preparation, staging
- `current_player_id` (Foreign Key) - Who has the wave marker
- `game_state` (JSON) - Current phase state and context
- `ended_at` (Timestamp)
- `created_at` / `updated_at` (Timestamps)

### game_players  
- `id` (Primary Key)
- `game_id` (Foreign Key to games)
- `user_id` (Foreign Key to users)
- `player_color` (Enum) - red, blue, yellow, purple
- `turn_order` (Integer) - 1-4
- `is_active` (Boolean) - Currently connected
- `staging_discs` (Integer) - Discs in staging area
- `research` (Integer) - Current research points
- `reputation` (Integer) - Reputation track level
- `coordination` (Integer) - Coordination track level  
- `inspiration` (Integer) - Inspiration track level
- `ingenuity` (Integer) - Ingenuity track level
- `dive_token_id` (Integer, nullable) - Current unused dive token

### ocean_boards
- `id` (Primary Key)
- `game_id` (Foreign Key to games)
- `ocean_board_id` (Integer) - References the JSON data id of the ocean board
- `zone` (String) - a, b, c, d, e (can be converted to x coordinate)
- `depth` (Integer) - Board placement position (y coordinate)
- `board_state` (JSON) - Store the state of the different actions on the board

### specialists
- `id` (Primary Key)
- `game_player_id` (Foreign Key to game_players)
- `specialist_id` (Integer) - References specialists.json by ID
- `is_promoted` (Boolean) - Promoted to senior side
- `is_activated` (Boolean) - Has activation disc this round

### journals
- `id` (Primary Key)
- `game_player_id` (Foreign Key to game_players)  
- `journal_id` (Integer) - References journals.json by ID
- `action_1_activated` (Boolean, nullable) - First action has been used
- `action_2_activated` (Boolean, nullable) - Second action has been used  

### vessels
- `id` (Primary Key)
- `game_player_id` (Foreign Key to game_players)
- `ocean_board_id` (Foreign Key to ocean_boards)
- `vessel_index` (Integer) - Which vessel (1-3) for the player

### activation_discs
- `id` (Primary Key)
- `game_player_id` (Foreign Key to game_players)
- `ocean_board_id` (Foreign Key to ocean_boards, nullable)
- `journal_id` (Foreign Key to journals, nullable)
- `action_type` (String) - sonar, dive, conserve, etc.
- `action_index` (Integer) - Which action on the board/journal

### impact_markers
- `id` (Primary Key)
- `game_player_id` (Foreign Key to game_players)
- `hex_q` (Integer) - Hexagonal Q coordinate
- `hex_r` (Integer) - Hexagonal R coordinate  
- `hex_s` (Integer) - Hexagonal S coordinate
- `points_earned` (Integer) - Points from this marker

## Game Events (Verbs Event Sourcing)

Events are automatically managed by the Verbs package and include:
- Player actions (travel, sonar, dive, conserve, journal)
- Phase transitions (preparation → staging → next round)
- Resource changes (discs, research, attributes)
- Board state changes (disc placement, token usage)
- Specialist recruitment and promotion
- Journal publication and activation

## Key Design Principles

1. **Separation of Concerns**: Static data in JSON, dynamic state in database
2. **Event Sourcing**: All state changes recorded as events for replay/audit
3. **Normalized Relations**: Clear foreign key relationships between entities
4. **Performance**: JSON files loaded once, database queries optimized for game state
5. **Scalability**: Event sourcing enables distributed game state management
6. **Debugging**: Complete action history for troubleshooting game issues

## Migration Strategy

1. Remove existing migrations and models
2. Install Verbs event sourcing package
3. Create new migrations with this schema
4. Build new Eloquent models with proper relationships
5. Implement event listeners for state changes
6. Test with existing JSON data files
