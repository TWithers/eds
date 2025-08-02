<?php

namespace App\Enums;

enum ActionType: string
{
    case Travel = 'travel';
    case Sonar = 'sonar';
    case Dive = 'dive';
    case Conserve = 'conserve';
    case Journal = 'journal';
    case Copy = 'copy';
}
