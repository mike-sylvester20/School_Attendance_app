<?php

declare(strict_types=1);

namespace App\Enums;

enum ConfirmationMode: string
{
    case Immediate = 'immediate';
    case Deferred = 'deferred';
}