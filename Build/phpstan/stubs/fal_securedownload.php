<?php

declare(strict_types=1);

namespace BeechIt\FalSecuredownload\Security;

use TYPO3\CMS\Core\Resource\FileInterface;

/**
 * Only for PHPStan: signature of the optional extension EXT:fal_securedownload
 */
class CheckPermissions
{
    public function checkFileAccessForCurrentFeUser(FileInterface $file): bool
    {
        return false;
    }
}
