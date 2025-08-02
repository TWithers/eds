<?php

namespace App\Enums;

enum EndOfGameScoring: string
{
    case OnePointPerTwoEmptyDiveSites = 'onePointPerTwoEmptyDiveSites';
    case FourPoints = 'fourPoints';
    case OnePointPerSeniorSpecialist = 'onePointPerSeniorSpecialist';
    case OnePointPerTwoSharedLinks = 'onePointPerTwoSharedLinks';
    case OnePointPerDepthJournal = 'onePointPerDepthJournal';
    case OnePointPerZoneConservation = 'onePointPerZoneConservation';
    case ThreePointsPerJournalSet = 'threePointsPerJournalSet';
    case OnePointPerConservationInOneZone = 'onePointPerConservationInOneZone';
    case OnePointPerThreeZonesWithDiscVessel = 'onePointPerThreeZonesWithDiscVessel';
}
