<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace RENOLIT\ReintDownloadmanager\Controller;

use Doctrine\DBAL\Exception;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use RENOLIT\ReintDownloadmanager\Service\CollectionLoader;
use RENOLIT\ReintDownloadmanager\Service\DownloadCounter;
use RENOLIT\ReintDownloadmanager\Service\FileDeliveryService;
use RENOLIT\ReintDownloadmanager\Service\TopDownloadsLoader;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Actions of the download manager content elements, the work is done by the services:
 * CollectionLoader, TopDownloadsLoader, DownloadCounter and FileDeliveryService
 */
class ManagerController extends ActionController
{
    /**
     * default TypoScript configuration
     *
     * @var array
     */
    protected array $defaultTsConfig = [
        'includedefaultjs' => 1,
    ];

    public function __construct(
        ResponseFactoryInterface $responseFactory,
        private readonly FlashMessageService $flashMessageService,
        private readonly ResourceFactory $resourceFactory,
        private readonly CollectionLoader $collectionLoader,
        private readonly TopDownloadsLoader $topDownloadsLoader,
        private readonly DownloadCounter $downloadCounter,
        private readonly FileDeliveryService $fileDeliveryService,
    ) {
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

        /* fallback to current pid or settings from FlexForm if no storagePid is defined,
         * only effective without the TypoScript of the extension: its empty "storagePid" overrules
         * this value again, download counters are stored on pid 0 then */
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
     * @throws Exception
     */
    public function listAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        $this->assignToView(['fileCollections' => $this->loadConfiguredCollections()]);

        return $this->htmlResponse();
    }

    /**
     * action topdownloads
     * shows a list of the top downloads
     *
     * @return ResponseInterface
     * @throws Exception
     */
    public function topdownloadsAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        /* only files of the configured collections can be downloaded, see downloadAction() */
        $fileUids = null;
        if (!empty($this->settings['lbpid']) || !empty($this->settings['dfolder'])) {
            $fileUids = $this->collectionLoader->getFileUids(
                $this->collectionLoader->getConfiguredCollectionUids($this->settings)
            );
        }
        $limit = (int)($this->settings['topdnum'] ?? 0);

        $this->assignToView([
            'files' => $this->topDownloadsLoader->loadFiles($fileUids, $limit > 0 ? $limit : 10),
        ]);

        return $this->htmlResponse();
    }

    /**
     * action filesearch
     * displays a search field for the defined file collections
     *
     * @return ResponseInterface
     * @throws Exception
     */
    public function filesearchAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        $collections = $this->loadConfiguredCollections();

        $this->assignToView([
            'collectionSearchStrings' => $this->getCollectionSearchStrings($collections),
            'fileCollections' => $collections,
        ]);

        return $this->htmlResponse();
    }

    /**
     * sends a file to download if download param is set
     *
     * @return ResponseInterface
     * @throws Exception
     * @throws IllegalObjectTypeException
     * @throws PropagateResponseException
     */
    public function downloadAction(): ResponseInterface
    {
        if (!$this->request->hasArgument('downloaduid')) {
            return $this->responseFactory->createResponse();
        }
        $fileUid = (int)$this->request->getArgument('downloaduid');

        /* only allow files of the configured collections */
        $collectionUids = $this->collectionLoader->getConfiguredCollectionUids($this->settings);
        if (!$this->collectionLoader->isFileInCollections($collectionUids, $fileUid)) {
            return $this->redirectWithFileNotFound();
        }

        try {
            $file = $this->resourceFactory->getFileObject($fileUid);
        } catch (FileDoesNotExistException) {
            return $this->redirectWithFileNotFound();
        }

        /* check everything before the download is counted or delivered */
        if (!$this->fileDeliveryService->isAccessAllowed($file)) {
            return $this->redirectWithFileNoAccess();
        }
        if (!$this->fileDeliveryService->isAvailable($file)) {
            return $this->redirectWithFileNotFound();
        }

        $this->downloadCounter->count($fileUid, $this->request);

        $redirectUrl = $this->fileDeliveryService->getRedirectUrl($file, $this->settings, $this->request);
        if ($redirectUrl !== null) {
            return $this->redirectToUri($redirectUrl);
        }

        /* send the file directly, without the page around the plugin */
        throw new PropagateResponseException(
            $this->fileDeliveryService->createDownloadResponse($file, $this->request),
            200
        );
    }

    /**
     * @return AbstractFileCollection[]
     * @throws Exception
     */
    protected function loadConfiguredCollections(): array
    {
        return $this->collectionLoader->loadCollections(
            $this->collectionLoader->getConfiguredCollectionUids($this->settings)
        );
    }

    /**
     * assigns the given variables and the ones which are used by all templates
     *
     * @param array<string, mixed> $variables
     */
    protected function assignToView(array $variables): void
    {
        $contentObject = $this->request->getAttribute('currentContentObject');
        $this->view->assignMultiple($variables + [
            'config' => $this->defaultTsConfig,
            'extAdditionalParams' => $this->getUrlExtParam(),
            'contentobj' => $contentObject,
            /* {contentobj.data.uid} is not possible in Fluid, it would call ContentObjectRenderer::getData() */
            'contentUid' => (int)($contentObject?->data['uid'] ?? 0),
        ]);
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
     *
     * @param AbstractFileCollection[] $collections
     * @return array<int, string>
     */
    protected function getCollectionSearchStrings(array $collections): array
    {
        $collectionSearchStrings = [];
        if (!empty($collections)) {
            foreach ($collections as $key => $col) {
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
                $collectionSearchStrings[$key] = $searchItemString;
            }
        }

        return $collectionSearchStrings;
    }

    protected function redirectWithFileNotFound(): ResponseInterface
    {
        $this->setFileNotFound();
        return $this->redirect($this->getReturnAction());
    }

    protected function redirectWithFileNoAccess(): ResponseInterface
    {
        $this->setFileNoAccess();
        return $this->redirect($this->getReturnAction());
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
}
