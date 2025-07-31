<?php

namespace App\Enums;

enum OceanBoardSpecialRules: string
{
    case PromoteWhenAllConserveComplete = 'onConserveCompletionPromote';
    case TravelWhenAllDiveComplete = 'onDiveCompleteTravel';
    case AppendsActionsToAdjacentBoards = 'appendsToAdjacentBoards';
    case DoubleDiveToken = 'onDiveDoubleTokens';
    case GainImpactOnTravelAwayIfActionsExist = 'onTravelGainImpactIfDiscPlaced';
    case TravelDeeperAndSonarVortex = 'onTravelTravelDeeperPlusVortexSonar';
    case ExtraResearchWhenDiving = 'onDiveGainExtraResearch';
    case ReputationWhenDiving = 'onDiveGainReputation';
    case ResearchOrDiscWhenDiving = 'onDiveGainResearchOrDisc';
    case ImpactWhenDiving = 'onDiveGainImpact';
    case BoostLowestOnDivingIfActionsExist = 'onDiveBoostLowestIfDiscPlaced';
    case PlaceSonarBoardsAdjacent = 'onSonarPlaceAdjacent';
    case JournalAfterDiving = 'onDiveJournal';
    case SingleVesselPerPlayer = 'vesselLimitOne';
    case AscendAfterDiving = 'onDiveTravelToAnyZoneExcept5';
    case ConserveOnArrival = 'onArrivalConserve';
}
