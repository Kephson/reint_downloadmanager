<?php

namespace RENOLIT\ReintDownloadmanager\Updates;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Database\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;

#[UpgradeWizard('migratePluginToContentElement')]
class MigratePluginToContentElement implements UpgradeWizardInterface
{
    use ListTypeColumnTrait;

    /**
     * @var OutputInterface
     */
    protected OutputInterface $output;

    /**
     * @var string
     */
    protected string $table = 'tt_content';
    public function __construct(private readonly ConnectionPool $connectionPool, private readonly FlexFormTools $flexFormTools)
    {
    }

    /**
     * @param OutputInterface $output
     * @return void
     */
    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    /**
     * Return the speaking name of this wizard
     *
     * @return string
     */
    public function getTitle(): string
    {
        return 'EXT:reint_downloadmanager - Migrate Plugins to Content elements';
    }

    /**
     * Return the description for this wizard
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Migrate all Plugins to content elements';
    }

    /**
     * Execute the update
     *
     * Called when a wizard reports that an update is necessary
     *
     * @return bool
     * @throws DbalException
     */
    public function executeUpdate(): bool
    {
        /* nothing to migrate, if tt_content.list_type does not exist (anymore) */
        if (!$this->listTypeColumnExists()) {
            return true;
        }
        $entries = $this->getEntriesToMigrate(false);

        if (count($entries) > 0) {
            /* Connection::update() per record, a shared QueryBuilder would accumulate SET parts and parameters */
            $connection = $this->connectionPool->getConnectionForTable($this->table);
            foreach ($entries as $entry) {
                $flexFormData = $this->flexFormTools->convertFlexFormContentToArray((string)$entry['pi_flexform']);
                $migratedEntry = $this->getMigratedData($entry, $flexFormData);
                if ($migratedEntry !== []) {
                    $connection->update(
                        $this->table,
                        [
                            'list_type' => $migratedEntry['list_type'],
                            'CType' => $migratedEntry['CType'],
                            'pi_flexform' => $migratedEntry['pi_flexform'],
                        ],
                        ['uid' => (int)$migratedEntry['uid']],
                        [
                            'list_type' => Connection::PARAM_STR,
                            'CType' => Connection::PARAM_STR,
                            'pi_flexform' => Connection::PARAM_STR,
                        ]
                    );
                }
            }
        }

        return true;
    }

    /**
     * Is an update necessary?
     *
     * Is used to determine whether a wizard needs to be run.
     * Check if data for migration exists.
     *
     * @return bool Whether an update is required (TRUE) or not (FALSE)
     * @throws DbalException
     */
    public function updateNecessary(): bool
    {
        return $this->listTypeColumnExists() && (bool)$this->getEntriesToMigrate();
    }

    /**
     * Returns an array of class names of prerequisite classes
     *
     * This way a wizard can define dependencies like "database up-to-date" or
     * "reference index updated"
     *
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [
            DatabaseUpdatedPrerequisite::class,
        ];
    }

    /**
     * @param bool $singleEntry
     * @return array<string,mixed>|bool
     * @throws DbalException
     */
    protected function getEntriesToMigrate(bool $singleEntry = true): array|bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($this->table);
        $queryBuilder->getRestrictions()->removeAll();

        $queryBuilder->select('uid', 'CType', 'list_type', 'pi_flexform', 'pages')
            ->from($this->table)
            ->andWhere(
                $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter('reintdownloadmanager_reintdlm')),
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('list'))
            );

        if ($singleEntry) {
            return (bool)$queryBuilder->executeQuery()->fetchOne();
        }
        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array $oldEntry
     * @param array $flexFormData
     *
     * @return array $newEntry, empty if the record can not be migrated
     */
    protected function getMigratedData(array $oldEntry, array $flexFormData): array
    {
        $settings = $flexFormData['settings'] ?? [];
        if (!empty($oldEntry['pages'])) {
            $folder = (string)$oldEntry['pages'];
        } elseif (!empty($settings['dfolder'])) {
            $folder = (string)$settings['dfolder'];
        } else {
            $folder = '';
        }

        /* old switchable controller action => new CType and the FlexForm fields to keep */
        $mapping = [
            'list' => [
                'CType' => 'reintdownloadmanager_dmlist',
                'fields' => ['lbpid'],
            ],
            'topdownloads' => [
                'CType' => 'reintdownloadmanager_dmtopdownloads',
                'fields' => ['topdnum', 'topdtitle', 'lbpid'],
            ],
            'filesearch' => [
                'CType' => 'reintdownloadmanager_dmfilesearch',
                'fields' => ['searchplaceholder', 'lbpid'],
            ],
        ];

        $switchableControllerActions = (string)($flexFormData['switchableControllerActions'] ?? '');
        $action = null;
        foreach (array_keys($mapping) as $mappedAction) {
            if ($switchableControllerActions === 'Manager->' . $mappedAction
                || $switchableControllerActions === 'Manager->' . $mappedAction . ';Manager->download') {
                $action = $mappedAction;
                break;
            }
        }
        if ($action === null) {
            return [];
        }

        $fieldValues = [];
        foreach ($mapping[$action]['fields'] as $field) {
            $fieldValues['settings.' . $field] = (string)($settings[$field] ?? '');
        }
        $fieldValues['settings.dfolder'] = $folder;

        return [
            'uid' => $oldEntry['uid'],
            'CType' => $mapping[$action]['CType'],
            'list_type' => '',
            'pi_flexform' => $this->buildFlexFormXml($fieldValues),
        ];
    }

    /**
     * builds the FlexForm XML for the new content element with escaped values
     *
     * @param array<string, string> $fieldValues
     */
    protected function buildFlexFormXml(array $fieldValues): string
    {
        $fields = '';
        foreach ($fieldValues as $fieldName => $value) {
            $fields .= '
                <field index="' . htmlspecialchars($fieldName, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '">
                    <value index="vDEF">' . htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</value>
                </field>';
        }

        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>
<T3FlexForms>
    <data>
        <sheet index="sDEF">
            <language index="lDEF">' . $fields . '
            </language>
        </sheet>
    </data>
</T3FlexForms>';
    }
}
