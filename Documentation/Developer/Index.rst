..  include:: /Includes.rst.txt

.. _developer:

Developer Corner
================

Target group: **Developers**


.. _developer-bootstrap:

Templates and Bootstrap
-----------------------

The frontend templates are based on `Bootstrap 5.3
<https://getbootstrap.com/docs/5.3/>`_. The extension does not include
Bootstrap, your site has to provide it, e.g. with the site package or with
`EXT:bootstrap_package
<https://extensions.typo3.org/extension/bootstrap_package>`_.

Older versions of Bootstrap are not supported, e.g. ``text-body-secondary``
does not exist before version 5.3.

================== ======================================== ================
View               Used parts of Bootstrap                  JavaScript
================== ======================================== ================
List               Accordion, grid                          Collapse
Top downloads      List group, badge, grid                  --
File search        List group, form control, grid,          --
                   ``d-none``, ``visually-hidden``
Details            Grid, button, ``img-fluid``              --
All views          Alert (download errors),                 --
                   ``small``, ``text-body-secondary``
================== ======================================== ================

The file search itself does not need the JavaScript of Bootstrap, it uses
``Resources/Public/JavaScript/dmjs.js``. This script shows and hides the files
with the class ``d-none``.


Change the templates
^^^^^^^^^^^^^^^^^^^^

Copy the files you want to change to your site package and set the paths in
the TypoScript constants:

.. code-block:: typoscript

   plugin.tx_reintdownloadmanager.view {
     templateRootPath = EXT:my_sitepackage/Resources/Private/Dm/Templates/
     partialRootPath = EXT:my_sitepackage/Resources/Private/Dm/Partials/
     layoutRootPath = EXT:my_sitepackage/Resources/Private/Dm/Layouts/
   }

Files which do not exist there are still loaded from the extension.

- ``Templates/Manager/List.html``: list of downloads
- ``Templates/Manager/Topdownloads.html``: top downloads
- ``Templates/Manager/Filesearch.html``: file search
- ``Templates/Manager/Detail.html``: details of a file
- ``Partials/FileLink.html``: link of a file, used by all views
- ``Partials/FileInfo.html``: additional information of a file
- ``Partials/FlashMessages.html``: error messages of downloads

The script of the file search needs these classes and attributes:

- ``dmSearchFileField`` and ``data-searchid`` (id of the result list) on the
  input field
- ``list-item`` and ``data-filtertext`` on each entry of the result list
- ``dm-file-item`` on each file, to count the found files
- ``dm-search-status`` with ``data-none``, ``data-one`` and ``data-many`` on the
  element for the number of found files, next to the form


Use the extension without Bootstrap
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

Override the templates with your own markup. If you keep the template of the
file search, your CSS has to define at least these two classes:

.. code-block:: css

   .d-none {
     display: none !important;
   }

   .visually-hidden {
     position: absolute;
     width: 1px;
     height: 1px;
     overflow: hidden;
     clip-path: inset(50%);
     white-space: nowrap;
   }


.. _developer-template-variables:

Variables in the templates
^^^^^^^^^^^^^^^^^^^^^^^^^^

============================ ============== =====================================
Variable                     View           Content
============================ ============== =====================================
``fileCollections``          List, file     File collections, the files are in
                             search         ``{collection.items}``
``collectionSearchStrings``  File search    Search text of each collection, with
                                            the same keys as
                                            ``fileCollections``
``files``                    Top downloads  Files by rank, starting with 1
``file``                     Details        File or file reference of the collection
``image``                    Details        Image of the file, may be empty
``config.detail``            All            True if the files are linked to the
                                            details
``config.fileinfo``          All            Selected information, e.g.
                                            ``{config.fileinfo.size}``
``config.opensfile``         All            True if the links open in a new tab
``config.includedefaultjs``  All            Value of
                                            ``settings.includedefaultjs``
``config.topdtitle``         All            Title of the content element, only
                                            set for the top downloads
``config.searchplaceholder`` All            Placeholder, only set for the file
                                            search
``contentUid``               All            Uid of the content element, e.g. for
                                            unique HTML ids
``contentobj``               All            ``ContentObjectRenderer`` of the
                                            content element
============================ ============== =====================================

Use the partial ``FileLink.html`` for download links. It handles both types of
files, file references of static collections and files of folders:

.. code-block:: html

   <f:render partial="FileLink" arguments="{file: record, fileinfo: config.fileinfo, newTab: config.opensfile, detail: config.detail, contentUid: contentUid}" />


.. _developer-detail-view:

Details of a file
^^^^^^^^^^^^^^^^^

The arguments ``detail`` and ``contentUid`` of the partial ``FileLink.html`` are new
in version 6.2. Add them to your own templates, and compare your own version of
the partial. Without them, the links always start the download.

The details are shown by the action ``detail`` of each content element. The
argument ``element`` is the uid of the content element, so other elements on the
same page still show their files. Only files of the selected file collections have
details, the page is not found (404) for all other files.


.. _developer-updates:

Update your own templates
^^^^^^^^^^^^^^^^^^^^^^^^^

Templates of version 5.x and 6.0 still work, but these ViewHelpers are
deprecated since version 6.1 and will be removed in version 7.0:

============================= ==================================================
Deprecated                    Replacement
============================= ==================================================
``r:pluginArgArray``          Partial ``FileLink.html`` or ``f:link.action``
                              with the action ``download``
``r:simpleDisplay``           ``{collectionSearchStrings.{key}}``
``r:format.strtolower``       ``{value -> f:format.case(mode: 'lower')}``
============================= ==================================================

The variable ``extAdditionalParams`` is only needed for ``r:pluginArgArray`` and
will be removed together with it.


.. _developer-architecture:

Architecture
------------

The three content elements are Extbase plugins of ``ManagerController``. The
views are cached, the action ``download`` is not. The work is done by services in
``Classes/Service/``:

- ``CollectionLoader``: loads the file collections of the content element and
  checks if a file is part of them
- ``FileSorter``: sorts the files of a file collection
- ``FileDeliveryService``: checks the access to a file and creates the response
- ``DownloadCounter``: counts each file once per session of a visitor
- ``DailyDownloads``: stores and reads the downloads per day
- ``DownloadStatistics``: download numbers for the dashboard widgets
- ``PreviewImageFinder``: finds the image for the details of a file
- ``BotDetector``: recognizes bots by their user agent
- ``TopDownloadsLoader``: loads the files with the most downloads
- ``DownloadCleanupService``: removes counters of deleted files
- ``ViewCache``: keeps the cached pages up to date, see :ref:`admin-cache`

The services are final and not part of a public API, they can change in minor
versions.

A download works like this:

#. The link calls the action ``download`` with the uid of the file
   (``downloaduid``).
#. The file has to be part of a file collection of this content element. Other
   files cannot be downloaded by changing the uid.
#. The file type and the access are checked, see :ref:`developer-securedownload`.
#. Listeners can deny the download, see :ref:`developer-events`.
#. The download is counted.
#. The file is sent, or the visitor is redirected to it
   (:confval:`settings.redirecttofile <constant-redirecttofile>`).

If a check fails, the view is shown again with an error message.

The counters are stored in the table
``tx_reintdownloadmanager_domain_model_download``, one record per file, and the
downloads per day in ``tx_reintdownloadmanager_download_day``.


.. _developer-events:

Events
------

Your own extension can react to downloads with two events in the namespace
``RENOLIT\ReintDownloadmanager\Event``.

.. confval:: BeforeFileDownloadEvent
   :name: event-before-file-download

   Dispatched after all checks of the extension, before the download is counted
   and delivered.

   - ``getFile()``, ``getRequest()``, ``getSettings()``: the file, the request and
     the settings of the content element
   - ``denyDownload(string $message = '')``: the file is not delivered, and the
     visitor sees the message. Without a message it is "You have no access to
     download this file."
   - ``preventCounting()``: the file is delivered, but not counted

.. confval:: AfterDownloadCountedEvent
   :name: event-after-download-counted

   Dispatched after the counter was increased, before the file is delivered. It is
   not dispatched for bots, and if the visitor already downloaded the file in the
   same session.

   - ``getFile()``, ``getRequest()``: the file and the request

Example: do not count downloads of logged in backend users, and allow some files
only for logged in frontend users:

.. code-block:: php
   :caption: EXT:my_extension/Classes/EventListener/CheckDownload.php

   <?php

   declare(strict_types=1);

   namespace MyVendor\MyExtension\EventListener;

   use RENOLIT\ReintDownloadmanager\Event\BeforeFileDownloadEvent;
   use TYPO3\CMS\Core\Attribute\AsEventListener;
   use TYPO3\CMS\Core\Context\Context;

   #[AsEventListener(identifier: 'my-extension/check-download')]
   final readonly class CheckDownload
   {
       public function __construct(
           private Context $context,
       ) {}

       public function __invoke(BeforeFileDownloadEvent $event): void
       {
           if ($this->context->getPropertyFromAspect('backend.user', 'isLoggedIn')) {
               $event->preventCounting();
           }

           $isInternal = str_starts_with($event->getFile()->getIdentifier(), '/internal/');
           if ($isInternal && !$this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn')) {
               $event->denyDownload('Please log in to download this file.');
           }
       }
   }

.. important::

   ``denyDownload()`` only stops downloads of this extension. Files in a public
   storage can still be opened with their URL, so use a storage which is not
   public for protected files.

The extension itself listens to events of TYPO3 to remove the counters of deleted
files and to clear the page cache when files are changed.


.. _developer-securedownload:

Protected files with EXT:fal_securedownload
-------------------------------------------

With `EXT:fal_securedownload
<https://extensions.typo3.org/extension/fal_securedownload>`_ files can be
restricted to frontend user groups. No configuration is needed in the download
manager: for files in storages which are **not public**, it asks
``CheckPermissions::checkFileAccessForCurrentFeUser()`` before each download.
Visitors without access see an error message, and the download is not counted.

.. warning::

   Without EXT:fal_securedownload, every visitor can download the files of the
   selected file collections, **even if their storage is not public**. If the
   extension is missing after an upgrade, restricted files are not protected
   anymore.

Please note:

- The files are still listed for visitors without access, only the download is
  denied. Restrict the access to the content element to hide them.
- Files in public storages are not checked, they are available with their URL
  anyway.
- In December 2026 there was no release of EXT:fal_securedownload for TYPO3 14,
  see `the request for TYPO3 14 support
  <https://github.com/beechit/fal_securedownload/issues/281>`_.


.. _developer-local-environment:

Local environment
-----------------

The repository contains a configuration for `ddev <https://ddev.com>`_. This
installs TYPO3 with the extension, file collections and pages for all content
elements in English and German:

.. code-block:: bash

   ddev start
   ddev install-typo3

The URLs and the login for the backend are shown at the end. An existing
installation is only replaced with ``ddev install-typo3 --force``, which deletes
the database and the folder :file:`config/sites/main`.


.. _developer-tests:

Tests
-----

The extension has unit tests and functional tests. The functional tests create
real files and collections and send frontend requests.

.. code-block:: bash

   composer install
   composer test:unit
   composer test:functional

The functional tests use SQLite by default. Set the environment variables of
the TYPO3 testing framework to use another database, e.g. in ddev:

.. code-block:: bash

   ddev exec typo3DatabaseDriver=mysqli typo3DatabaseHost=db \
     typo3DatabaseUsername=root typo3DatabasePassword=root \
     typo3DatabaseName=func composer test:functional


.. _developer-code-quality:

Code quality
------------

The code follows the `TYPO3 coding standards
<https://github.com/TYPO3/coding-standards>`_ and is checked with PHPStan
(level 8).

.. code-block:: bash

   # all checks (versions, syntax, coding standards, PHPStan, Rector) and tests
   composer check

   # single checks
   composer check:cs
   composer check:phpstan

   # fix the coding standards
   composer fix:cs

GitHub runs all checks for pull requests and for each push to the branches
``main`` and ``dev``, the tests with PHP 8.2 to 8.5.


.. _developer-documentation:

Documentation
-------------

Render the documentation with Docker, the result is in
:file:`Documentation-GENERATED-temp/Index.html`:

.. code-block:: bash

   docker compose run --rm docs

The command fails if there are warnings, e.g. because of a broken reference.


.. _developer-release:

Release
-------

#. Add an entry for the new version at the top of the ChangeLog and, for a new
   minor or major version, a row in :file:`SECURITY.md`.
#. Set the version in all other files. The command also reports missing entries:

   .. code-block:: bash

      composer set:version 6.1.0

#. Commit the changes and push a tag with the same version, e.g. ``6.1.0``.
   GitHub compares the tag with all files and uploads the extension to the TER.
