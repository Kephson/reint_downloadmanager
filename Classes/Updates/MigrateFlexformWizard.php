<?php

namespace RENOLIT\ReintDownloadmanager\Updates;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Database\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[UpgradeWizard('migrateFlexformWizard')]
class MigrateFlexformWizard implements UpgradeWizardInterface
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

    /**
     * @var string[]
     */
    protected array $search = [
        'empty' => '<value index="vDEF">Manager-&gt;empty</value>',
        'list' => '<value index="vDEF">Manager-&gt;list</value>',
        'topdownloads' => '<value index="vDEF">Manager-&gt;topdownloads</value>',
        'filesearch' => '<value index="vDEF">Manager-&gt;filesearch</value>',
    ];
    /**
     * @var string[]
     */
    protected array $replace = [
        'empty' => '<value index="vDEF">Manager-&gt;empty;Manager-&gt;download</value>',
        'list' => '<value index="vDEF">Manager-&gt;list;Manager-&gt;download</value>',
        'topdownloads' => '<value index="vDEF">Manager-&gt;topdownloads;Manager-&gt;download</value>',
        'filesearch' => '<value index="vDEF">Manager-&gt;filesearch;Manager-&gt;download</value>',
    ];
    public function __construct(private readonly ConnectionPool $connectionPool)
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
        return 'EXT:reint_downloadmanager - Migrate Flexforms';
    }

    /**
     * Return the description for this wizard
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Migrate all Flexforms in plugins to newest version';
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
                $connection->update(
                    $this->table,
                    ['pi_flexform' => str_replace($this->search, $this->replace, (string)$entry['pi_flexform'])],
                    ['uid' => (int)$entry['uid']],
                    ['pi_flexform' => Connection::PARAM_STR]
                );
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

        $queryBuilder->select('uid', 'pi_flexform')
            ->from($this->table)
            ->orWhere(
                $queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%' . $this->search['empty'] . '%')),
                $queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%' . $this->search['list'] . '%')),
                $queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%' . $this->search['topdownloads'] . '%')),
                $queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%' . $this->search['filesearch'] . '%'))
            )
            ->andWhere(
                $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter('reintdownloadmanager_reintdlm'))
            );

        if ($singleEntry) {
            return (bool)$queryBuilder->executeQuery()->fetchOne();
        }
        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }
}
