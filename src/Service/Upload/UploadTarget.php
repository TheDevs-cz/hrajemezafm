<?php

declare(strict_types=1);

namespace App\Service\Upload;

enum UploadTarget: string
{
    case Partners = 'partners';
    case Teams = 'teams';
}
