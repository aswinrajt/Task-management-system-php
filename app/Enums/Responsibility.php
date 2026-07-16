<?php

namespace App\Enums;

enum Responsibility: string
{
    case Owner = 'owner';
    case Contributor = 'contributor';
}
