<?php

/*
 * This file is part of the TYPO3 extension "reint_downloadmanager".
 *
 * (c) 2017-2026 Ephraim Härer, RENOLIT SE
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RENOLIT\ReintDownloadmanager\Controller;

use Doctrine\DBAL\Exception;
use Psr\Http\Message\ResponseInterface;
use RENOLIT\ReintDownloadmanager\Event\AfterDownloadCountedEvent;
use RENOLIT\ReintDownloadmanager\Event\BeforeFileDownloadEvent;
use RENOLIT\ReintDownloadmanager\Service\BotDetector;
use RENOLIT\ReintDownloadmanager\Service\CollectionLoader;
use RENOLIT\ReintDownloadmanager\Service\DownloadCounter;
use RENOLIT\ReintDownloadmanager\Service\FileDeliveryService;
use RENOLIT\ReintDownloadmanager\Service\PreviewImageFinder;
use RENOLIT\ReintDownloadmanager\Service\TopDownloadsLoader;
use RENOLIT\ReintDownloadmanager\Service\ViewCache;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Error\Http\PageNotFoundException;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\PageTitle\RecordTitleProvider;
use TYPO3\CMS\Core\Resource\Collection\AbstractFileCollection;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Actions of the download manager content elements, the work is done by the services:
 * CollectionLoader, TopDownloadsLoader, DownloadCounter, FileDeliveryService and ViewCache
 */
class ManagerController extends ActionController
{
    /**
     * seconds until cached top downloads are updated, without "settings.topdcachelifetime"
     */
    private const DEFAULT_TOP_DOWNLOADS_LIFETIME = 3600;

    /**
     * default settings for the templates ("config"), extended by the plugin settings in initializeAction()
     *
     * @var array<string, mixed>
     */
    protected array $defaultTsConfig = [
        'includedefaultjs' => 1,
        'fileinfo' => [],
        'opensfile' => false,
        'detail' => false,
    ];

    public function __construct(
        private readonly ResourceFactory $resourceFactory,
        private readonly CollectionLoader $collectionLoader,
        private readonly TopDownloadsLoader $topDownloadsLoader,
        private readonly DownloadCounter $downloadCounter,
        private readonly FileDeliveryService $fileDeliveryService,
        private readonly ViewCache $viewCache,
        private readonly BotDetector $botDetector,
        private readonly PreviewImageFinder $previewImageFinder,
        private readonly RecordTitleProvider $recordTitleProvider,
        private readonly ErrorController $errorController,
    ) {}

    /**
     * sets the storage pid and the settings for the templates
     *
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
                $storagePids = $pageArguments instanceof PageArguments ? $pageArguments->getPageId() : 0;
            }
            $configuration['persistence']['storagePid'] = $storagePids;
            $this->configurationManager->setConfiguration($configuration);
        }

        /* check settings for default JavaScript */
        if (isset($this->settings['includedefaultjs'])) {
            $this->defaultTsConfig['includedefaultjs'] = (int)$this->settings['includedefaultjs'];
        }

        /* additional information per file as array, so Fluid can check "config.fileinfo.size" */
        $this->defaultTsConfig['fileinfo'] = array_fill_keys(
            GeneralUtility::trimExplode(',', (string)($this->settings['fileinfo'] ?? ''), true),
            true
        );

        /* the browser may display the file instead of downloading it, the links open a new tab then */
        $this->defaultTsConfig['opensfile'] = (int)($this->settings['redirecttofile'] ?? 0) === 1;

        /* link the files to the detail view instead of downloading them directly */
        $this->defaultTsConfig['detail'] = ($this->settings['filelink'] ?? '') === 'detail';

        /* other settings */
        if (isset($this->settings['topdtitle'])) {
            $this->defaultTsConfig['topdtitle'] = $this->settings['topdtitle'];
        }
        if (isset($this->settings['searchplaceholder'])) {
            $this->defaultTsConfig['searchplaceholder'] = $this->settings['searchplaceholder'];
        }
    }

    /**
     * argument namespace of the plugin, only used by custom templates of older versions
     */
    protected function getUrlExtParam(): string
    {
        return strtolower('tx_' . $this->request->getControllerExtensionName() . '_' . $this->request->getPluginName());
    }

    /**
     * displays a list with the defined file collections
     *
     * @throws Exception
     */
    public function listAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        $this->viewCache->tagPage($this->request);
        $this->assignToView(['fileCollections' => $this->loadConfiguredCollections()]);

        return $this->htmlResponse();
    }

    /**
     * shows a list of the top downloads
     *
     * @throws Exception
     */
    public function topdownloadsAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        /* only files of the configured collections can be downloaded, see downloadAction() */
        $fileUids = $this->collectionLoader->getFileUids(
            $this->collectionLoader->getConfiguredCollectionUids($this->settings)
        );
        $limit = (int)($this->settings['topdnum'] ?? 0);

        /* downloads do not clear the cache, so the ranking is updated after some time */
        $lifetime = $this->settings['topdcachelifetime'] ?? null;
        $this->viewCache->tagPage(
            $this->request,
            is_numeric($lifetime) ? (int)$lifetime : self::DEFAULT_TOP_DOWNLOADS_LIFETIME
        );

        $this->assignToView([
            'files' => $this->topDownloadsLoader->loadFiles(
                $fileUids,
                $limit > 0 ? $limit : 10,
                (int)($this->settings['topdperiod'] ?? 0)
            ),
        ]);

        return $this->htmlResponse();
    }

    /**
     * displays a search field for the defined file collections
     *
     * @throws Exception
     */
    public function filesearchAction(): ResponseInterface
    {
        /* check if there is a file download request */
        if ($this->request->hasArgument('downloaduid')) {
            return $this->checkFileDownloadRequest();
        }

        $this->viewCache->tagPage($this->request);
        $collections = $this->loadConfiguredCollections();

        $this->assignToView([
            'collectionSearchStrings' => $this->getCollectionSearchStrings($collections),
            'fileCollections' => $collections,
        ]);

        return $this->htmlResponse();
    }

    /**
     * shows the details of a file with a download link, instead of the files of the content element
     *
     * @return ResponseInterface
     * @throws Exception
     * @throws PropagateResponseException
     * @throws AspectNotFoundException
     * @throws PageNotFoundException
     */
    public function detailAction(): ResponseInterface
    {
        /* the link belongs to another content element of the same type on this page */
        if ($this->getIntegerArgument('element') !== $this->getContentUid()) {
            return (new ForwardResponse($this->getReturnAction()))->withArguments([]);
        }

        $file = $this->defaultTsConfig['detail']
            ? $this->collectionLoader->findFile(
                $this->collectionLoader->getConfiguredCollectionUids($this->settings),
                $this->getIntegerArgument('fileuid')
            )
            : null;
        $originalFile = $file instanceof FileReference ? $file->getOriginalFile() : $file;
        if ($file === null || !$originalFile instanceof File || !$this->fileDeliveryService->isAvailable($originalFile)) {
            throw new PropagateResponseException(
                $this->errorController->pageNotFoundAction($this->request, 'The file is not available.'),
                404
            );
        }

        $this->viewCache->tagPage($this->request);
        $this->recordTitleProvider->setTitle($this->getFileProperty($file, 'title') ?: $file->getName());
        $this->assignToView([
            'file' => $file,
            'image' => $this->previewImageFinder->find($originalFile),
        ]);

        return $this->htmlResponse();
    }

    /**
     * counts the download and delivers the file or redirects to it
     *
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
            return $this->showDownloadError('fileNotFound');
        }

        try {
            $file = $this->resourceFactory->getFileObject($fileUid);
        } catch (FileDoesNotExistException) {
            return $this->showDownloadError('fileNotFound');
        }

        /* check everything before the download is counted or delivered */
        if (!$this->fileDeliveryService->isAccessAllowed($file)) {
            return $this->showDownloadError('fileNoAccess');
        }
        if (!$this->fileDeliveryService->isAvailable($file)) {
            return $this->showDownloadError('fileNotFound');
        }

        $event = new BeforeFileDownloadEvent($file, $this->request, $this->settings);
        $this->eventDispatcher->dispatch($event);
        if ($event->isDenied()) {
            return $event->getMessage() === ''
                ? $this->showDownloadError('fileNoAccess')
                : $this->showErrorMessage($event->getMessage());
        }

        /* HEAD requests (e.g. of link checkers) do not load the file */
        $isCounted = $event->isCounted()
            && $this->request->getMethod() !== 'HEAD'
            && ((int)($this->settings['countbots'] ?? 0) === 1 || !$this->botDetector->isBot($this->request));
        if ($isCounted && $this->downloadCounter->count($fileUid, $this->request)) {
            $this->eventDispatcher->dispatch(new AfterDownloadCountedEvent($file, $this->request));
        }

        $redirectUrl = $this->fileDeliveryService->getRedirectUrl($file, $this->settings, $this->request);
        if ($redirectUrl !== null) {
            return $this->redirectToUri($redirectUrl);
        }

        /* send the file directly, without the page around the plugin */
        throw new PropagateResponseException(
            $this->fileDeliveryService->createDownloadResponse($file),
            200
        );
    }

    /**
     * @return AbstractFileCollection[]
     * @throws Exception
     */
    protected function loadConfiguredCollections(): array
    {
        $language = $this->request->getAttribute('language');

        return $this->collectionLoader->loadCollections(
            $this->collectionLoader->getConfiguredCollectionUids($this->settings),
            $language instanceof SiteLanguage ? $language->getLocale()->getName() : ''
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
            'contentUid' => $this->getContentUid(),
        ]);
    }

    private function getContentUid(): int
    {
        return (int)($this->request->getAttribute('currentContentObject')?->data['uid'] ?? 0);
    }

    private function getIntegerArgument(string $name): int
    {
        $value = $this->request->hasArgument($name) ? $this->request->getArgument($name) : 0;

        return is_scalar($value) ? (int)$value : 0;
    }

    /**
     * redirects old links, which only contain "downloaduid", to the download action
     */
    protected function checkFileDownloadRequest(): ResponseInterface
    {
        $arguments = [
            'downloaduid' => (int)$this->request->getArgument('downloaduid'),
        ];
        $uri = $this->uriBuilder->uriFor('download', $arguments);
        return $this->responseFactory->createResponse(307)->withHeader('Location', $uri);
    }

    /**
     * search text for the title line of each collection, contains of every file:
     * title (or name), extension (once per collection) and keywords
     *
     * @param AbstractFileCollection[] $collections
     * @return array<int, string> search text by collection key
     */
    protected function getCollectionSearchStrings(array $collections): array
    {
        $searchStrings = [];
        foreach ($collections as $key => $collection) {
            $terms = [];
            /** @var FileInterface $file */
            foreach ($collection as $file) {
                $terms[] = $this->getFileProperty($file, 'title') ?: $file->getName();
                $terms['extension-' . strtolower($file->getExtension())] ??= $file->getExtension();
                $terms[] = $this->getFileProperty($file, 'keywords');
            }
            $searchStrings[$key] = implode(' ', array_filter($terms));
        }

        return $searchStrings;
    }

    /**
     * @param non-empty-string $property
     */
    private function getFileProperty(FileInterface $file, string $property): string
    {
        return $file->hasProperty($property) ? (string)$file->getProperty($property) : '';
    }

    /**
     * @param string $messageKey key in locallang.xlf
     */
    protected function showDownloadError(string $messageKey): ResponseInterface
    {
        return $this->showErrorMessage(
            (string)LocalizationUtility::translate($messageKey, $this->request->getControllerExtensionKey())
        );
    }

    /**
     * Shows the default view of the plugin with an error message.
     *
     * No redirect on purpose: the views are cached, so a message shown after a redirect would be
     * cached for all visitors. The download action is not cached, neither is the forwarded view.
     */
    private function showErrorMessage(string $message): ResponseInterface
    {
        $this->addFlashMessage(
            $message,
            (string)LocalizationUtility::translate('downloadErrorTitle', $this->request->getControllerExtensionKey()),
            ContextualFeedbackSeverity::ERROR,
            false
        );

        /* without arguments, "downloaduid" would lead to the download action again */
        return (new ForwardResponse($this->getReturnAction()))->withArguments([]);
    }

    /**
     * returns the action to show after a failed download,
     * depending on the plugin (content element) the request belongs to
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
