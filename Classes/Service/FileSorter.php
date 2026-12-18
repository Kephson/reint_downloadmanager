<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Service;

use Collator;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\FileInterface;

/**
 * Sorts the files of a collection by the field "files_sorting" of the collection.
 */
final readonly class FileSorter
{
    public const TITLE = 'title';
    public const NEWEST_FIRST = 'date_desc';
    public const OLDEST_FIRST = 'date_asc';

    /**
     * @param string $sorting one of the constants, the order is not changed for other values
     * @param string $locale for the order of special characters, e.g. "de-DE"
     */
    public function sort(AbstractFileCollection $collection, string $sorting, string $locale = ''): void
    {
        if (!in_array($sorting, [self::TITLE, self::NEWEST_FIRST, self::OLDEST_FIRST], true)) {
            return;
        }

        $collator = new Collator($locale);
        /* "File 2" before "File 10" */
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
        $compareTitles = fn(FileInterface $a, FileInterface $b): int
            => (int)$collator->compare($this->getTitle($a), $this->getTitle($b));

        $files = array_filter(iterator_to_array($collection, false));
        usort($files, match ($sorting) {
            self::TITLE => $compareTitles,
            self::NEWEST_FIRST => static fn(FileInterface $a, FileInterface $b): int
                => ($b->getModificationTime() <=> $a->getModificationTime()) ?: $compareTitles($a, $b),
            self::OLDEST_FIRST => static fn(FileInterface $a, FileInterface $b): int
                => ($a->getModificationTime() <=> $b->getModificationTime()) ?: $compareTitles($a, $b),
        });

        $collection->removeAll();
        foreach ($files as $file) {
            $collection->add($file);
        }
    }

    /**
     * title like in the partial FileLink.html
     */
    private function getTitle(FileInterface $file): string
    {
        return ($file->hasProperty('title') ? (string)$file->getProperty('title') : '') ?: $file->getName();
    }
}
