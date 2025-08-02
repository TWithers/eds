<?php

namespace App\Enums;

enum FeatureType: string
{
    case Journal = 'journal';
    case Sonar = 'sonar';
    case Dive = 'dive';
    case Conserve = 'conserve';
}
