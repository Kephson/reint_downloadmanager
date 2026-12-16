<?php

namespace RENOLIT\ReintDownloadmanager\Controller;

/* * *************************************************************
 *
 *  Copyright notice
 *
 *  (c) 2017-2026 Ephraim Härer <ephraim.haerer@renolit.com>, RENOLIT SE
 *
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 * ************************************************************* */

use BeechIt\FalSecuredownload\Security\CheckPermissions;
use Doctrine\DBAL\Exception;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use RENOLIT\ReintDownloadmanager\Domain\Model\Download;
use RENOLIT\ReintDownloadmanager\Domain\Repository\DownloadRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileCollectionRepository;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\Security\FileNameValidator;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\SetCookieService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Persistence\Exception\UnknownObjectException;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * ManagerController
 */
class ManagerController extends ActionController
{
    /**
     * key for the downloaded files in the frontend user session
     */
    protected const SESSION_KEY = 'reint_downloadmanager';

    /**
     * file extensions which are never delivered, additionally to the TYPO3 file deny pattern
     */
    protected const FORBIDDEN_FILE_EXTENSIONS = [
        'inc',
        'conf',
        'config',
        'ini',
        'env',
        'sql',
        'sh',
        'bash',
        'cgi',
        'pl',
        'py',
        'asp',
        'aspx',
        'jsp',
        'htaccess',
        'htpasswd',
        'php',
        'php3',
        'php4',
        'php5',
        'php7',
        'php8',
        'phps',
        'phtml',
        'pht',
        'phar',
        'shtml',
    ];

    /**
     * feUserFileAccess
     *
     * @var bool
     */
    protected bool $feUserFileAccess = true;

    /**
     * persistenceManager
     *
     * @var PersistenceManager
     */
    protected PersistenceManager $persistenceManager;

    /**
     * downloadRepository
     *
     * @var ?DownloadRepository
     */
    protected ?DownloadRepository $downloadRepository = null;

    /**
     * @var FileCollectionRepository
     */
    protected FileCollectionRepository $fileCollectionRepository;

    /**
     * Collections ids to display
     *
     * @var array
     */
    protected array $collectionIds = [];

    /**
     * The loaded collections to display
     *
     * @var array
     */
    protected array $collections = [];

    /**
     * The collection search strings
     *
     * @var array
     */
    protected array $collectionSearchStrings = [];

    /**
     * default TypoScript configuration
     *
     * @var array
     */
    protected array $defaultTsConfig = [
        'includedefaultjs' => 1,
    ];


    public function __construct(ResponseFactoryInterface $responseFactory, private readonly ConnectionPool $connectionPool, private readonly Context $context, private readonly FlashMessageService $flashMessageService, private readonly ResourceFactory $resourceFactory, private readonly FileNameValidator $fileNameValidator)
    {
        $this->responseFactory = $responseFactory;
    }

    /**
     * initialize the controller
     *
     * @return void
     * @throws NoServerRequestGivenException
     */
    protected function initializeAction(): void
    {
        parent::initializeAction();

        /* fallback to current pid or settings from FlexForm if no storagePid is defined */
        $configuration = $this->configurationManager->getConfiguration(ConfigurationManagerInterface::CONFIGURATION_TYPE_FRAMEWORK);
        if (empty($configuration['persistence']['storagePid'])) {
            if (isset($this->settings['dfolder']) && $this->settings['dfolder'] > 0) {
                $storagePids = $this->settings['dfolder'];
            } else {
                $pageArguments = $this->request->getAttribute('routing');
                $storagePids = $pageArguments->getPageId();
            }
            $configuration['persistence']['storagePid'] = $storagePids;
            $this->configurationManager->setConfiguration($configuration);
        }

        /* check settings for default JavaScript */
        if (isset($this->settings['includedefaultjs'])) {
            $this->defaultTsConfig['includedefaultjs'] = (int)$this->settings['includedefaultjs'];
        }

        /* other settings */
        if (isset($this->settings['topdtitle'])) {
            $this->defaultTsConfig['topdtitle'] = $this->settings['topdtitle'];
        }
        if (isset($this->settings['searchplaceholder'])) {
            $this->defaultTsConfig['searchplaceholder'] = $this->settings['searchplaceholder'];
        }
    }

    public function injectDownloadRepository(
        DownloadRepository $downloadRepository
    ): void
    {
        $this->downloadRepository = $downloadRepository;
    }

    public function injectFileCollectionRepository(
        FileCollectionRepository $fileCollectionRepository
    ): void
    {
        $this->fileCollectionRepository = $fileCollectionRepository;
    }

    public function injectPersistenceManager(
        PersistenceManager $persistenceManager
    ): void
    {
        $this->persistenceManager = $persistenceManager;
    }

    /**
     * @return string
     */
    protected function getUrlExtParam(): string
    {
        return strtolower('tx_' . $this->request->getControllerExtensionName() . '_' . $this->request->getPluginName());
    }

    /**
     * action list
     * displays a list with the defined file collections
     *
     * @return ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        /* load the configured collections from flexform */
        $this->loadCollectionsFromFlexform();

        /* load the collections from database */
        $this->loadCollectionsFromDb();

        $contentObject = $this->request->getAttribute('currentContentObject');

        /* assign the data to fluid */
        $this->view->assignMultiple(
            [
                'config' => $this->defaultTsConfig,
                'fileCollections' => $this->collections,
                'extAdditionalParams' => $this->getUrlExtParam(),
                'contentobj' => $contentObject,
            ]
        );

        return $this->htmlResponse();
    }

    /**
     * action topdownloads
     * shows a list of the top downloads
     *
     * @return ResponseInterface
     * @throws Exception
     * @throws FileDoesNotExistException
     */
    public function topdownloadsAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        $storagePids = [];
        if (isset($this->settings['dfolder']) && !empty($this->settings['dfolder'])) {
            $storagePids = explode(',', $this->settings['dfolder']);
        }
        if (isset($this->settings['topdnum']) && (int)$this->settings['topdnum'] > 0) {
            $files = $this->downloadRepository->findTopDownloadList($storagePids, (int)$this->settings['topdnum']);
        } else {
            $files = $this->downloadRepository->findTopDownloadList($storagePids);
        }

        $filesArray = [];
        $index = 1;

        /* load all sys_file records of the list with one query instead of one per file */
        $downloads = is_object($files) ? $files->toArray() : [];
        $fileRows = $this->getSysFileRows(array_map(
            static fn(Download $download): int => $download->getSysFileUid(),
            $downloads
        ));

        foreach ($downloads as $download) {
            /* skip counter records of deleted files, they are removed by the event listener
             * RemoveDownloadCounterOfDeletedFile or the command reintdownloadmanager:cleanup */
            $fileRow = $fileRows[$download->getSysFileUid()] ?? null;
            if ($fileRow === null) {
                continue;
            }
            try {
                $file = $this->resourceFactory->getFileObject($download->getSysFileUid(), $fileRow);
            } catch (RuntimeException) {
                continue;
            }
            if ($file->isMissing()) {
                continue;
            }
            $filesArray[$index] = $file;
            $index++;
        }

        $contentObject = $this->request->getAttribute('currentContentObject');

        /* assign the data to fluid */
        $this->view->assignMultiple(
            [
                'config' => $this->defaultTsConfig,
                'files' => $filesArray,
                'extAdditionalParams' => $this->getUrlExtParam(),
                'contentobj' => $contentObject,
            ]
        );

        return $this->htmlResponse();
    }

    /**
     * action filesearch
     * displays a search field for the defined file collections
     *
     * @return ResponseInterface
     */
    public function filesearchAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        /* load the configured collections from flexform */
        $this->loadCollectionsFromFlexform();

        /* load the collections from database */
        $this->loadCollectionsFromDb();

        /* write the search field for collection titles */
        $this->writeCollectionTitleSearchfield();

        $contentObject = $this->request->getAttribute('currentContentObject');

        /* assign the data to fluid */
        $this->view->assignMultiple(
            [
                'config' => $this->defaultTsConfig,
                'collectionSearchStrings' => $this->collectionSearchStrings,
                'fileCollections' => $this->collections,
                'extAdditionalParams' => $this->getUrlExtParam(),
                'contentobj' => $contentObject,
            ]
        );

        return $this->htmlResponse();
    }

    /**
     * check if there is a file download request
     *
     * @return ResponseInterface
     */
    protected function checkFileDownloadRequest(): ResponseInterface
    {
        /* download file and exit */
        $arguments = [
            'downloaduid' => (int)$this->request->getArgument('downloaduid'),
        ];
        $uri = $this->uriBuilder->uriFor('download', $arguments);
        return $this->responseFactory->createResponse(307)->withHeader('Location', $uri);
    }

    /**
     * write a search field for each file collection as string
     * includes the *file titles*, *file extensions* and *file keywords*
     */
    protected function writeCollectionTitleSearchfield(): void
    {
        if (!empty($this->collections)) {
            foreach ($this->collections as $key => $col) {
                $searchItems = [];
                foreach ($col as $file) {
                    if (is_object($file)) {
                        /* check if there is a title set for file */
                        if (method_exists($file, 'getTitle')) {
                            $title = $file->getTitle();
                        } else {
                            if ($file->hasProperty('title')) {
                                $title = $file->getProperty('title');
                            } else {
                                $title = '';
                            }
                        }
                        /* check if there is a filename set for file */
                        if (method_exists($file, 'getName')) {
                            $name = $file->getName();
                        } else {
                            if ($file->hasProperty('name')) {
                                $name = $file->getProperty('name');
                            } else {
                                $name = '';
                            }
                        }
                        /* add title and name to search string if not empty */
                        if (!empty($title)) {
                            $searchItems[] = $title;
                        } else {
                            if (!empty($name)) {
                                $searchItems[] = $name;
                            }
                        }
                        $fileExt = $file->getExtension();
                        $fileExtLower = strtolower($fileExt);
                        if (!empty($fileExt) && !isset($searchItems[$fileExtLower])) {
                            $searchItems[$fileExtLower] = $fileExt;
                        }
                        /* check if there are keywords for the file and add them, too */
                        if ($file->hasProperty('keywords')) {
                            $keywords = $file->getProperty('keywords');
                            if (!empty($keywords) && $keywords !== null) {
                                $searchItems[] = $keywords;
                            }
                        }
                    }
                }
                $searchItemString = implode(' ', $searchItems);
                $this->collectionSearchStrings[$key] = $searchItemString;
            }
        }
    }

    /**
     * load all collections from database
     *
     * @return void
     * @throws
     */
    protected function loadCollectionsFromDb(): void
    {
        /* the frontend description is not loaded by the core, fetch it for all collections at once */
        $descriptions = $this->getSysFileCollectionDescriptions(array_map('intval', $this->collectionIds));
        foreach ($this->collectionIds as $uid) {
            $collection = $this->loadCollection((int)$uid);
            if ($collection === null) {
                continue;
            }
            $collection->setDescription($descriptions[(int)$collection->getIdentifier()] ?? '');
            $this->collections[] = $collection;
        }
    }

    /**
     * loads one file collection including its files
     *
     * @param int $uid
     * @return AbstractFileCollection|null null for deleted, hidden or otherwise unavailable collections
     */
    protected function loadCollection(int $uid): ?AbstractFileCollection
    {
        if ($uid <= 0) {
            return null;
        }
        try {
            $collection = $this->fileCollectionRepository->findByUid($uid);
        } catch (ResourceDoesNotExistException) {
            return null;
        }
        if (!$collection instanceof AbstractFileCollection) {
            return null;
        }
        $collection->loadContents();

        return $collection;
    }

    /**
     * checks if a file is part of one of the configured collections (lbpid, dfolder),
     * collections are loaded one by one and the check stops at the first match
     *
     * @param int $fileUid uid of the sys_file record
     * @return bool
     */
    protected function isFileInConfiguredCollections(int $fileUid): bool
    {
        if ($fileUid <= 0) {
            return false;
        }
        foreach ($this->collectionIds as $uid) {
            $collection = $this->loadCollection((int)$uid);
            if ($collection === null) {
                continue;
            }
            /** @var FileReference|File $fileObject */
            foreach ($collection as $fileObject) {
                $collectionFileUid = match (true) {
                    $fileObject instanceof FileReference => $fileObject->getOriginalFile()->getUid(),
                    $fileObject instanceof File => $fileObject->getUid(),
                    default => null,
                };
                if ($collectionFileUid !== null && (int)$collectionFileUid === $fileUid) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * load all collection ids from flexform fields
     *
     * @return true
     */
    protected function loadCollectionsFromFlexform(): bool
    {
        /* check if single collections are set */
        if (isset($this->settings['lbpid']) && !empty($this->settings['lbpid'])) {
            $uids = explode(',', $this->settings['lbpid']);
            if (count($uids) > 0) {
                foreach ($uids as $uid) {
                    $this->collectionIds[$uid] = $uid;
                }
            }
        }

        /* check if a folder or page with collections is set */
        if (isset($this->settings['dfolder']) && !empty($this->settings['dfolder'])) {
            $pageids = explode(',', $this->settings['dfolder']);
            $this->getCollectionsFromPages($pageids);
        }
        return true;
    }

    /**
     * load all collection ids from given pages
     *
     * @param array $pageIds
     * @throws
     */
    protected function getCollectionsFromPages(array $pageIds): void
    {
        $table = 'sys_file_collection';
        $languageAspect = $this->context->getAspect('language');
        if (count($pageIds) > 0) {
            foreach ($pageIds as $pageId) {
                /* a fresh QueryBuilder per page, because from() appends tables in Doctrine DBAL 4 */
                $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
                /* load all file collections in default language and current language if set */
                $fileCollections = $queryBuilder->select('uid', 'l10n_parent')->from($table)
                    ->where(
                        $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter((int)$pageId, Connection::PARAM_INT)),
                        $queryBuilder->expr()->eq('hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                        $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                        $queryBuilder->expr()->in(
                            'sys_language_uid',
                            $queryBuilder->createNamedParameter(
                                array_unique([0, (int)$languageAspect->getId()]),
                                Connection::PARAM_INT_ARRAY
                            )
                        )
                    )->orderBy('sorting')->executeQuery()->fetchAllAssociative();
                if (count($fileCollections) > 0) {
                    foreach ($fileCollections as $col) {
                        if (!isset($this->collectionIds[$col['uid']])) {
                            /* check if there is a parent translation and remove it to get only the translated file collection */
                            if (isset($col['l10n_parent']) && $col['l10n_parent'] > 0 && isset($this->collectionIds[$col['l10n_parent']])) {
                                unset($this->collectionIds[$col['l10n_parent']]);
                            }
                            $this->collectionIds[$col['uid']] = $col['uid'];
                        }
                    }
                }
            }
        }
    }

    /**
     * gets the sys_file records of the given uids with one query
     *
     * @param int[] $uids
     * @return array<int, array<string, mixed>> sys_file rows by uid
     * @throws Exception
     */
    protected function getSysFileRows(array $uids): array
    {
        $uids = array_values(array_unique(array_filter($uids, static fn(int $uid): bool => $uid > 0)));
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file');
        $rows = $queryBuilder->select('*')->from('sys_file')
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeQuery()->fetchAllAssociative();

        $rowsByUid = [];
        foreach ($rows as $row) {
            $rowsByUid[(int)$row['uid']] = $row;
        }

        return $rowsByUid;
    }

    /**
     * gets the frontend descriptions of the given file collections with one query
     *
     * @param int[] $uids
     * @return array<int, string> description by collection uid
     * @throws Exception
     */
    protected function getSysFileCollectionDescriptions(array $uids): array
    {
        $uids = array_values(array_unique(array_filter($uids, static fn(int $uid): bool => $uid > 0)));
        if ($uids === []) {
            return [];
        }
        $table = 'sys_file_collection';
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $rows = $queryBuilder->select('uid', 'description_frontend')->from($table)
            ->where(
                $queryBuilder->expr()->in(
                    'uid',
                    $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)
                )
            )
            ->executeQuery()->fetchAllAssociative();

        $descriptions = [];
        foreach ($rows as $row) {
            $descriptions[(int)$row['uid']] = (string)($row['description_frontend'] ?? '');
        }

        return $descriptions;
    }

    /**
     * sets the FlashMessage for not found file
     */
    protected function setFileNotFound(): void
    {
        $errorFlashMessage = LocalizationUtility::translate('fileNotFound',
            $this->request->getControllerExtensionKey());
        $this->writeFlashMessage($errorFlashMessage);
    }

    /**
     * sets the FlashMessage for not found file
     */
    protected function setFileNoAccess(): void
    {
        $errorFlashMessage = LocalizationUtility::translate('fileNoAccess',
            $this->request->getControllerExtensionKey());
        $this->writeFlashMessage($errorFlashMessage);
    }

    /**
     * write the FlashMessages to flash message queue
     *
     * @param string $errorFlashMessage
     * @return void
     * @throws
     */
    protected function writeFlashMessage(string $errorFlashMessage): void
    {
        $errorFlashMessageObject = new FlashMessage(
            $errorFlashMessage, '', ContextualFeedbackSeverity::ERROR
        );
        $flashMessageService = $this->flashMessageService;
        $messageQueue = $flashMessageService->getMessageQueueByIdentifier();
        $messageQueue->addMessage($errorFlashMessageObject);
    }

    /**
     * checks if there is a sys_file record with the given uid
     *
     * @param int $uid
     * @return bool
     * @throws Exception
     */
    protected function isFileAvailable(int $uid): bool
    {
        $table = 'sys_file';
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $existingFileUid = $queryBuilder->select('uid')->from($table)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->setMaxResults(1)
            ->executeQuery()->fetchOne();

        /* depending on the database driver, the uid is returned as int or string, false if not found */
        return $existingFileUid !== false && (int)$existingFileUid === $uid;
    }

    /**
     * checks the public uri for params or extension reint_file_timestamp
     *
     * @param string $publicUri
     * @param int $fileModDate modification timestamp of the file, 0 = do not add
     * @return string
     */
    protected function checkPublicUriForParams(string $publicUri, int $fileModDate = 0): string
    {
        /* do not add timestamp if EXT:reint_file_timestamp is installed */
        if ($fileModDate <= 0 || ExtensionManagementUtility::isLoaded('reint_file_timestamp')) {
            return $publicUri;
        }

        return $publicUri . (str_contains($publicUri, '?') ? '&' : '?') . 'v=' . $fileModDate;
    }

    /**
     * stores the download of a file in the user session
     *
     * @param int $recordUid
     * @throws IllegalObjectTypeException
     * @throws UnknownObjectException
     */
    protected function updateUserSessionDownloads(int $recordUid): void
    {
        /* use the session of the current frontend user (anonymous or logged in) */
        $frontendUser = $this->request->getAttribute('frontend.user');
        $downloadedUids = [];
        if ($frontendUser instanceof FrontendUserAuthentication) {
            $sessionData = $frontendUser->getSessionData(self::SESSION_KEY);
            if (is_array($sessionData) && isset($sessionData['downloads'])) {
                $downloadedUids = is_array($sessionData['downloads'])
                    ? $sessionData['downloads']
                    : explode(',', (string)$sessionData['downloads']);
                $downloadedUids = array_map('intval', $downloadedUids);
            }
        }

        /* file was already downloaded in this session, do not count again */
        if (in_array($recordUid, $downloadedUids, true)) {
            return;
        }

        /* find the record via Extbase (storage pid and enable fields), but increment it atomically */
        $countEntry = $this->downloadRepository->getOneBySysFileUid($recordUid);
        if (!$countEntry instanceof Download
            || !$this->downloadRepository->incrementDownloads((int)$countEntry->getUid())) {
            $countEntry = GeneralUtility::makeInstance(Download::class);
            $countEntry->setSysFileUid($recordUid);
            $countEntry->setDownloads(1);
            $this->downloadRepository->add($countEntry);
            /* persist now, because the file response is propagated directly */
            $this->persistenceManager->persistAll();
        }

        if ($frontendUser instanceof FrontendUserAuthentication) {
            $downloadedUids[] = $recordUid;
            /* stores the session (and fixates an anonymous one) in the session backend */
            $frontendUser->setAndSaveSessionData(self::SESSION_KEY, ['downloads' => $downloadedUids]);
        }
    }

    /**
     * Adds the frontend session cookie to a response that is propagated directly
     * (PropagateResponseException skips the FrontendUserAuthenticator middleware,
     * which would set the cookie otherwise).
     */
    protected function addSessionCookieToResponse(ResponseInterface $response): ResponseInterface
    {
        $frontendUser = $this->request->getAttribute('frontend.user');
        $normalizedParams = $this->request->getAttribute('normalizedParams');
        if (!$frontendUser instanceof FrontendUserAuthentication || !$normalizedParams instanceof NormalizedParams) {
            return $response;
        }
        /* same as in \TYPO3\CMS\Frontend\Middleware\FrontendUserAuthenticator::process() */
        return SetCookieService::create($frontendUser->name, $frontendUser->loginType)->applyCookieToResponse(
            $response,
            $frontendUser->getSession(),
            $frontendUser->getCookieBehavior(),
            $normalizedParams
        );
    }

    /**
     * checks the file name against the TYPO3 file deny pattern
     * ($GLOBALS['TYPO3_CONF_VARS']['BE']['fileDenyPattern']) and additional
     * file types which must never be delivered (configuration, sources, dumps)
     *
     * @param string $fileName
     * @return bool
     */
    protected function isFileTypeAllowedForDownload(string $fileName): bool
    {
        if ($fileName === '' || !$this->fileNameValidator->isValid($fileName)) {
            return false;
        }
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        return !in_array($extension, self::FORBIDDEN_FILE_EXTENSIONS, true)
            && !str_starts_with($fileName, '.ht');
    }

    /**
     * builds an "attachment" Content-Disposition header value (RFC 6266) with an
     * ASCII fallback in "filename" and the UTF-8 name in "filename*" (RFC 5987)
     *
     * @param string $fileName
     * @return string
     */
    protected function buildContentDisposition(string $fileName): string
    {
        /* remove control characters (header injection), path separators and characters invalid in file names */
        $fileName = preg_replace('/[\x00-\x1F\x7F]/u', '', $fileName) ?? '';
        $fileName = trim(str_replace(['/', '\\', '<', '>', ':', '"', '|', '?', '*'], '', $fileName));
        if ($fileName === '' || !mb_check_encoding($fileName, 'UTF-8')) {
            $fileName = 'download';
        }

        /* ASCII fallback for old clients: transliterate German umlauts, replace the rest */
        $fallback = strtr($fileName, [
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss',
        ]);
        $fallback = preg_replace('/[^\x20-\x7E]/u', '_', $fallback) ?? '';
        $fallback = str_replace('%', '_', $fallback);

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName, $fallback);
    }

    /**
     * returns the action to redirect to after a failed download,
     * depending on the plugin (content element) the request belongs to
     *
     * @return string
     */
    protected function getReturnAction(): string
    {
        return match (strtolower($this->request->getPluginName())) {
            'dmtopdownloads' => 'topdownloads',
            'dmfilesearch' => 'filesearch',
            default => 'list',
        };
    }

    /**
     * sends a file to download if download param is set
     *
     * @return ResponseInterface
     * @throws Exception
     * @throws FileDoesNotExistException
     * @throws IllegalObjectTypeException
     * @throws PropagateResponseException
     * @throws UnknownObjectException
     */
    protected function downloadAction(): ResponseInterface
    {
        if ($this->request->hasArgument('downloaduid')) {
            /* never trust the request for the redirect target, see getReturnAction() */
            $returnToAction = $this->getReturnAction();
            $recordUid = (int)$this->request->getArgument('downloaduid');

            /* only allow files of the configured collections, without loading descriptions etc. */
            $this->loadCollectionsFromFlexform();
            if (!$this->isFileInConfiguredCollections($recordUid)) {
                $this->setFileNotFound();
                return $this->redirect($returnToAction);
            }

            $publicUri = '';
            $fileName = '';
            $fileModDate = 0;

            if (($recordUid > 0) && $this->isFileAvailable($recordUid)) {
                $file = $this->resourceFactory->getFileObject($recordUid);

                if (is_object($file)) {
                    $publicUri = (string)$file->getPublicUrl();
                    $fileName = $file->getName();
                    $fileModDate = (int)$file->getProperty('tstamp');
                    if (!$file->getStorage()->isPublic() && ExtensionManagementUtility::isLoaded('fal_securedownload')) {
                        /** @var $checkPermissions CheckPermissions */
                        $checkPermissions = GeneralUtility::makeInstance(CheckPermissions::class);
                        $this->feUserFileAccess = $checkPermissions->checkFileAccessForCurrentFeUser($file);
                    }
                } else {
                    $this->setFileNotFound();
                    return $this->redirect($returnToAction);
                }
                /* deny forbidden file types before anything is counted or delivered */
                if (!$this->isFileTypeAllowedForDownload($fileName)) {
                    $this->setFileNoAccess();
                    return $this->redirect($returnToAction);
                }
                /* exists() asks the storage driver, so this works for local and remote storages,
                 * the read permission is checked again by ResourceStorage::streamFile() */
                if (!$file->isMissing() && $file->exists() && $this->feUserFileAccess
                    && $file->getStorage()->checkFileActionPermission('read', $file)) {
                    /* update counter or set new */
                    $this->updateUserSessionDownloads($recordUid);
                    return $this->downloadFile($file, $publicUri, $fileModDate);
                } else {
                    if (!$this->feUserFileAccess) {
                        $this->setFileNoAccess();
                        return $this->redirect($returnToAction);
                    } else {
                        $this->setFileNotFound();
                        return $this->redirect($returnToAction);
                    }
                }
            } else {
                $this->setFileNotFound();
                return $this->redirect($returnToAction);
            }
        }
        return $this->responseFactory->createResponse();
    }

    /**
     * set download headers and download a file
     * @see https://brot.krue.ml/extbase-controller-action-responses-in-typo3
     *
     * @param File $file
     * @param string $publicUri
     * @param int $fileModDate modification timestamp of the file
     *
     * @return ResponseInterface
     * @throws PropagateResponseException
     */
    protected function downloadFile(File $file, string $publicUri, int $fileModDate = 0): ResponseInterface
    {
        /* check if there is a setting to redirect only to the file,
         * only possible for public storages: files of non-public storages (e.g. protected by
         * EXT:fal_securedownload) are always delivered by this action after the access check */
        if (isset($this->settings['redirecttofile']) && (int)$this->settings['redirecttofile'] === 1
            && $publicUri !== '' && $file->getStorage()->isPublic()) {
            /* add modification date when set in setup */
            if (isset($this->settings['addfiletstamp']) && (int)$this->settings['addfiletstamp'] === 1) {
                $fullPublicUri = GeneralUtility::locationHeaderUrl(
                    $this->checkPublicUriForParams($publicUri, $fileModDate),
                    $this->request
                );
            } else {
                $fullPublicUri = GeneralUtility::locationHeaderUrl($publicUri, $this->request);
            }
            return $this->redirectToUri($fullPublicUri);
        } else {
            /* let the storage driver stream the file (local: memory saving self emitting stream,
             * remote storages like S3: driver specific stream), headers are set below */
            $response = $file->getStorage()->streamFile($file, true, null, 'application/octet-stream')
                /* should be better than 'application/force-download' */
                ->withHeader('Content-Type', 'application/octet-stream')
                /* never store downloads in shared caches (proxies, CDNs): files may be access
                 * restricted (fal_securedownload), the response may carry the session cookie
                 * and every request has to reach the download counter */
                ->withHeader('Cache-Control', 'private, no-store, max-age=0')
                ->withHeader('Pragma', 'no-cache')
                ->withHeader('Expires', '0')
                ->withHeader('Content-Disposition', $this->buildContentDisposition($file->getName()))
                /* the browser must not guess another type (e.g. text/html) from the content */
                ->withHeader('X-Content-Type-Options', 'nosniff');
            throw new PropagateResponseException($this->addSessionCookieToResponse($response), 200);
        }
    }
}
