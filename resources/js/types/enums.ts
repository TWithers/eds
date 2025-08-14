// Auto-generated TypeScript types for PHP enums in app/Enums

export type Action =
  | 'travel'
  | 'sonar'
  | 'dive'
  | 'conserve'
  | 'journal'
  | 'copy'
  | 'double_dive'
  | 'travel_extra'
  | 'conserve_at_depth'
  | 'promote'
  | 'sonar-3-5'
  | 'conserve_for_less';

export type ActionType =
  | 'travel'
  | 'sonar'
  | 'dive'
  | 'conserve'
  | 'journal'
  | 'copy';

export type BoardType = 'starting' | 'standard';

export type BonusType =
  | 'disc'
  | 'reputation'
  | 'impact'
  | 'coordination'
  | 'inspiration'
  | 'ingenuity'
  | 'research'
  | 'boost_any'
  | 'promotion'
  | 'lowest_boost';

export type EndOfGameScoring =
  | 'onePointPerTwoEmptyDiveSites'
  | 'fourPoints'
  | 'onePointPerSeniorSpecialist'
  | 'onePointPerTwoSharedLinks'
  | 'onePointPerDepthJournal'
  | 'onePointPerZoneConservation'
  | 'threePointsPerJournalSet'
  | 'onePointPerConservationInOneZone'
  | 'onePointPerThreeZonesWithDiscVessel';

export type FeatureType = 'journal' | 'sonar' | 'dive' | 'conserve';

export type GamePhases =
  | 'creation'
  | 'setup'
  | 'playing'
  | 'completed'
  | 'abandoned';

export type JournalActionType =
  | 'conserve_at_depth'
  | 'travel_extra'
  | 'promote'
  | 'double_dive'
  | 'sonar';

export type JournalSymbols =
  | 'brown_x'
  | 'blue_up_arrows'
  | 'yellow_circle'
  | 'green_diamond';

export type OceanBoardSpecialRules =
  | 'onConserveCompletionPromote'
  | 'onDiveCompleteTravel'
  | 'appendsToAdjacentBoards'
  | 'onDiveDoubleTokens'
  | 'onTravelGainImpactIfDiscPlaced'
  | 'onTravelTravelDeeperPlusVortexSonar'
  | 'onDiveGainExtraResearch'
  | 'onDiveGainReputation'
  | 'onDiveGainResearchOrDisc'
  | 'onDiveGainImpact'
  | 'onDiveBoostLowestIfDiscPlaced'
  | 'onSonarPlaceAdjacent'
  | 'onDiveJournal'
  | 'vesselLimitOne'
  | 'onDiveTravelToAnyZoneExcept5'
  | 'onArrivalConserve';

export type PhaseStages =
  | 'recruitment'
  | 'effort'
  | 'reassignment'
  | 'specialist_activation'
  | 'action_selection'
  | 'action_execution'
  | 'end_of_phase';

export type PlayerTurnPhases =
  | 'recruitment'
  | 'effort'
  | 'reassignment'
  | 'preparation_complete'
  | 'activation';

export type Reward =
  | 'disc'
  | 'research'
  | 'reputation'
  | 'inspiration'
  | 'coordination'
  | 'ingenuity'
  | 'impact'
  | 'promotion'
  | 'lowest_boost'
  | 'boost_any'
  | 'research_for_disc';

export type TurnPhases =
  | 'preparation'
  | 'activation'
  | 'turn_end';

