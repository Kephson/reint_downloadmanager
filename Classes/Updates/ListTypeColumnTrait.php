<?php

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Updates;

use Doctrine\DBAL\Schema\Column;

/**
 * Checks if tt_content still has the "list_type" column.
 *
 * Since TYPO3 v14 the column is no longer defined by the core, so legacy
 * upgrade wizards querying it must not run when it does not exist.
 * Same approach as \TYPO3\CMS\Core\Upgrades\AbstractListTypeToCTypeUpdate::columnsExistInContentTable()
 *
 * Requires a "connectionPool" property of type \TYPO3\CMS\Core\Database\ConnectionPool.
 */
trait ListTypeColumnTrait
{
    protected function listTypeColumnExists(): bool
    {
        $schemaManager = $this->connectionPool
            ->getConnectionForTable('tt_content')
            ->createSchemaManager();

        $columnNames = array_map(
            static fn(Column $column): string => strtolower($column->getName()),
            $schemaManager->listTableColumns('tt_content')
        );

        return in_array('list_type', $columnNames, true);
    }
}
