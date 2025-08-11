# Endeavor: Deep Sea

Endeavor: Deep Sea (EDS) is a board game designed for 1-4 players with a theme of deep-sea exploration.
The game has 3 modes: Solo, Cooperative, and Competitive, and includes 10 unique missions. 
The goal of the game is to reach various goals set by the mission, or to have more points that the other players when playing in competitive mode.

The game itself can be described a combination of resource management, deck building, and machine building. Players recruit
specialists to their team, which unlock various actions and abilities. Players level up their attributes to unlock more action turns.
Players build out a map of the ocean with various locations, and then explore those locations to find resources, complete goals, and gain points.

## Digital implementation
The game is being implemented using Laravel 12 and PHP 8.4 on the backend, with a Vue 3 frontend using Inertia.js for SPA-like navigation.
Auth is handled using Laravel WorkOS, which provides a seamless authentication experience.
Additionally, the styling leverages Tailwind CSS 4, and Konva.js for the game board rendering.
Behind the scenes, the game employs a MySQL database for persistent storage, and SQLite for testing.
Rather than a standard Controller-Service-Repository architecture, the game uses Laravel Verbs for a more streamlined approach to handling game logic and actions.
Verbs are used to manage the game state and update the database as players take actions.
Sushi is used to create models for the default game parts: the ocean boards, journals, specialists, and dive tokens.
Pest is used for testing for PHP, while Vitest is used for testing the Vue components.

## Features
- Main Menu: Players can create or join games. They can jump into previous games. They can also view their user settings and manage their account profile.
- Lobby/Loading Screen: After a game mode is selected and created, players are taken to a lobby where they join a game and wait for other players to join. When the game is full, the player can start the game (launch the expedition).
  - In solo mode, the lobby is more of a loading screen. The game is created, the player joins, and then the game is automatically started.
- Ocean Board: The ocean board is the main game screen where players can interact with the game map.
  - This is a large canvas element rendered using Konva.js, which allows for smooth animations and interactions.
  - Players can zoom in and out, pan around, and interact with the game board.
- Player Board: Each player has their own board that displays their attributes, available discs, and specialists.
  - Players can interact with their board when they have attribute points to spend.
  - Often, attribute points will be applied automatically when a player takes an action, but there are times when players will need to manually apply points.
- Specialist Tray: The specialist tray is shared by all players and displays the available specialists that can be recruited.
  - Players can select specialists to recruit, which will then be added to their player board.
- Mission Board: This board displays the information and goals about the current mission. It also houses the Impact Board, which is used to track the impact of player actions on the game world."
  - Players can interact with the mission board to see their progress and the current state of the mission.
  - Players will use the impact board to place impact tokens, which will grant them various attributes and abilities.
- Journals: There are 4 active journals at any time. Players will be able to complete a journal by completing a journal action on their turn. Once completed, the player will gain that journal.
  - Some journals are worth end game points, while others have actions that could be used in future turns.

## Additional Information
### Rules
Rules for the game can be found in the `docs/rules/rules.md` file. This file contains the official rules for the game, including setup, gameplay, and endgame conditions.
There are also the official rules, but it is a set of images that must be parsed.
### Additional Help Docs
- docs/help/Board-Special-Rules.jpg: A reference image for boards that have special rules.
- docs/help/Graphics-Cheat-Sheet.jpg: A reference image for the graphics and icons used in the game.
- docs/help/Mission-Scenarios.jpg: A reference images that explains the scenario and rules for each mission.
### Resource Files
- `resources/data/coordinates.json`: Contains information about x and y coordinates for the various pieces of the game components as well as size information.
- `resources/data/dive-tokens.json`: Contains information about the dive tokens used in the game. Loaded by Sushi for `DefaultDiveToken`.
- `resources/data/journals.json`: Contains information about the journals used in the game. Loaded by Sushi for `DefaultJournal`.
- `resources/data/specialists.json`: Contains information about the specialists used in the game. Loaded by Sushi for `DefaultSpecialist`.
- `resources/data/ocean-boards.json`: Contains information about the ocean boards used in the game. Loaded by Sushi for `DefaultOceanBoard`.
- `resources/images/dive-tokens/`: Contains the images for the dive tokens used in the game.
- `resources/images/journals/`: Contains the images for the journals used in the game
- `resources/images/specialists/`: Contains the images for the specialists used in the game.
- `resources/images/ocean-boards/`: Contains the images for the ocean boards used in the game.
- `resources/images/goals/`: Contains the images for the goals and setbacks used in the game.
- `resources/images/player/{color}`: Contains the images for the each player color used in the game.
- `resources/images/wave-token.png`: Contains the image for the wave token that indicates the starting player of the round.
