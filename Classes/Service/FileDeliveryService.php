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

use BeechIt\FalSecuredownload\Security\CheckPermissions;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\SetCookieService;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Security\FileNameValidator;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * Checks if a file may be delivered and creates the download response.
 */
final class FileDeliveryService
{
    /**
     * file extensions which are never delivered, additionally to the TYPO3 file deny pattern
     */
    private const FORBIDDEN_FILE_EXTENSIONS = [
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

    public function __construct(
        private readonly FileNameValidator $fileNameValidator,
    ) {}

    /**
     * checks the file type and the permissions of the current frontend user (EXT:fal_securedownload)
     */
    public function isAccessAllowed(File $file): bool
    {
        if (!$this->isFileTypeAllowed($file->getName())) {
            return false;
        }
        if (!$file->getStorage()->isPublic() && ExtensionManagementUtility::isLoaded('fal_securedownload')) {
            return (bool)GeneralUtility::makeInstance(CheckPermissions::class)->checkFileAccessForCurrentFeUser($file);
        }

        return true;
    }

    /**
     * exists() asks the storage driver, so this works for local and remote storages,
     * the read permission is checked again by ResourceStorage::streamFile()
     */
    public function isAvailable(File $file): bool
    {
        return !$file->isMissing()
            && $file->exists()
            && $file->getStorage()->checkFileActionPermission('read', $file);
    }

    /**
     * Absolute public URL of the file if the plugin is configured to redirect to it ("redirecttofile").
     * Only possible for public storages: files of non-public storages (e.g. protected by
     * EXT:fal_securedownload) are always delivered by createDownloadResponse() after the access check.
     *
     * @param array<string, mixed> $settings plugin settings
     */
    public function getRedirectUrl(File $file, array $settings, ServerRequestInterface $request): ?string
    {
        if ((int)($settings['redirecttofile'] ?? 0) !== 1 || !$file->getStorage()->isPublic()) {
            return null;
        }
        $publicUrl = (string)$file->getPublicUrl();
        if ($publicUrl === '') {
            return null;
        }
        if ((int)($settings['addfiletstamp'] ?? 0) === 1) {
            $publicUrl = $this->addTimestamp($publicUrl, (int)$file->getProperty('tstamp'));
        }

        return GeneralUtility::locationHeaderUrl($publicUrl, $request);
    }

    /**
     * response with the file content, has to be sent by a PropagateResponseException
     */
    public function createDownloadResponse(File $file, ServerRequestInterface $request): ResponseInterface
    {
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

        return $this->addSessionCookie($response, $request);
    }

    /**
     * checks the file name against the TYPO3 file deny pattern
     * ($GLOBALS['TYPO3_CONF_VARS']['BE']['fileDenyPattern']) and additional
     * file types which must never be delivered (configuration, sources, dumps)
     */
    private function isFileTypeAllowed(string $fileName): bool
    {
        if ($fileName === '' || !$this->fileNameValidator->isValid($fileName)) {
            return false;
        }
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        return !in_array($extension, self::FORBIDDEN_FILE_EXTENSIONS, true)
            && !str_starts_with($fileName, '.ht');
    }

    /**
     * @param int $timestamp modification timestamp of the file, 0 = do not add
     */
    private function addTimestamp(string $publicUrl, int $timestamp): string
    {
        /* do not add timestamp if EXT:reint_file_timestamp is installed */
        if ($timestamp <= 0 || ExtensionManagementUtility::isLoaded('reint_file_timestamp')) {
            return $publicUrl;
        }

        return $publicUrl . (str_contains($publicUrl, '?') ? '&' : '?') . 'v=' . $timestamp;
    }

    /**
     * Adds the frontend session cookie to a response that is propagated directly
     * (PropagateResponseException skips the FrontendUserAuthenticator middleware,
     * which would set the cookie otherwise).
     */
    private function addSessionCookie(ResponseInterface $response, ServerRequestInterface $request): ResponseInterface
    {
        $frontendUser = $request->getAttribute('frontend.user');
        $normalizedParams = $request->getAttribute('normalizedParams');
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
     * builds an "attachment" Content-Disposition header value (RFC 6266) with an
     * ASCII fallback in "filename" and the UTF-8 name in "filename*" (RFC 5987)
     */
    private function buildContentDisposition(string $fileName): string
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
}
