<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Exception\DomainError;

/**
 * PHP refused the uploaded file (over upload_max_filesize or post_max_size), so it never reached the uploader.
 */
final class UploadFailed extends DomainError
{
    public function __construct()
    {
        parent::__construct(AdminController::UPLOAD_FAILED);
    }
}
