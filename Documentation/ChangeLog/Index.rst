..  include:: /Includes.rst.txt

.. _changelog:

ChangeLog
=========

- **18.12.2026** -> 6.2.1

  Run the upgrade wizard "Download manager: merge duplicate download counters" if
  it is shown, or the :ref:`cleanup command <admin-cleanup>`.

  - simultaneous first downloads of a file created several counters, so the file was
    shown several times in the top downloads. Existing duplicates can be merged
  - HEAD requests, e.g. of link checkers, are not counted as downloads anymore
  - the session cookie is only sent once with a download
  - fixed the identifiers of the event listeners which clear the page cache

-----------------------

- **18.12.2026** -> 6.2.0

  The database schema has to be updated, see
  :ref:`changes in version 6.2 <admin-updates-62>`.

  - optional page with details of a file before the download: image, description
    with formatting, file name, size and date, see :ref:`user-detail-view`
    (`issue 17 <https://github.com/Kephson/reint_downloadmanager/issues/17>`_)
  - the top downloads can be limited to a period, e.g. the last 30 days. Downloads
    are counted per day for this
  - added dashboard widgets with the downloads per day and the top downloads, see
    :ref:`admin-dashboard`
  - downloads of bots are not counted anymore, see
    :confval:`settings.countbots <constant-countbots>`
  - the files of each file collection can be sorted by title or date
  - added a site set, the options can be changed in the settings of the site, see
    :ref:`configuration-site-set`. The static template still works
  - added the events ``BeforeFileDownloadEvent`` and
    ``AfterDownloadCountedEvent`` for other extensions, see
    :ref:`developer-events`
  - file collections with a category have their own icon, and the content elements
    explain the types of file collections, see :ref:`user-collections`
  - changed titles of files in a file collection are visible immediately
  - a removed file which is still assigned to a category does not cause an error
    anymore

-----------------------

- **18.12.2026** -> 6.1.0

  Please read the :ref:`changes in version 6.1 <admin-updates-61>` before the
  update. The database schema has to be updated.

  **Security**

  - downloads are never stored in shared caches (proxies, CDNs), they could be
    access restricted
  - files of storages which are not public are never redirected to their URL
  - more types of configuration and source files are never delivered, the file
    deny pattern of TYPO3 is checked, too

  **Features**

  - optional information for each file: icon, size, date and description
  - preview of the selected file collections and folders in the page module
  - command ``reintdownloadmanager:cleanup`` to remove the counters of deleted
    files, the counter is also removed when a file is deleted in the backend
  - the file search finds files by their extension and shows the number of found
    files
  - better accessibility of the file search
  - downloads from remote storages, the files are streamed by the storage driver
  - German translation of all labels in the backend

  **Bugfixes**

  - visitors see an error message if a download is not possible
  - a file is only counted once per session of a visitor, as intended. Before,
    each download was counted, so the counters will increase more slowly. The
    first download sets the session cookie ``fe_typo_user``
  - simultaneous downloads are all counted
  - the top downloads are no longer empty if a folder is selected
  - changes of file collections and files are visible immediately, the page cache
    is cleared automatically
  - file collections with a start or end date are shown and hidden in time
  - the top downloads are updated once per hour (``topdcachelifetime``), before
    they did not change until the page cache was cleared
  - file collections which are selected individually are translated, too
  - hidden or deleted file collections do not cause an error anymore
  - the option ``addfiletstamp`` adds the modification date of the file, it was
    always ``1``
  - file names with umlauts and special characters are kept in downloads
  - the file search waits until the visitor stops typing and reacts to pasted
    text
  - unique HTML ids if there are several content elements on a page
  - visible icons of the content elements in the wizard

  **Changes**

  - the top downloads only show files of the selected folders
  - download links open in a new tab only with the option ``redirecttofile``
  - download counters are stored as numbers in the database
  - faster output of the lists, files are not read anymore to show them
  - the ViewHelpers ``pluginArgArray``, ``simpleDisplay`` and
    ``format.strtolower`` are deprecated and will be removed in version 7.0
  - the download link moved to the partial ``FileLink.html``
  - removed the extension configuration options ``disableDefaultPageTs`` and
    ``disableDefaultPlugin``
  - removed the upgrade wizards for versions older than 4.0, see
    :ref:`known-problems`
  - removed unused labels of the language files
  - revised documentation with new screenshots, unit and functional tests

-----------------------

- **06.07.2026** -> 6.0.0

  - TYPO3 14 compatibility

-----------------------

- **06.07.2026** -> 5.0.3

  - small cleanup

-----------------------

- **12.06.2025** -> 5.0.2

  - fixed download bug with file collections when selecting "folder from storage", see issue #38

-----------------------

- **19.05.2025** -> 5.0.1

  - Security fix - please update

-----------------------

- **16.01.2025** -> 5.0.0

  - initial release for TYPO3 13.4

-----------------------

- **09.01.2025** -> 4.0.1

  - [BUGFIX] fixed downloads when creating response object
  - thanks to @Bunnyfield

-----------------------

- **05.11.2023** -> 4.0.0

  - initial release for TYPO3 12.4
  - migrated plugins, wizards, etc for TYPO3 12

-----------------------

- **15.09.2022** -> 3.2.4

  - updated documentation with migration information
  - updated fallback for storagePid in top downloads view

-----------------------

- **14.09.2022** -> 3.2.3

  - removed unused field in Flexform of top downloads
  - updated fallback for storagePid to FlexForm values if there is no storage Pid in TSconfig or TypoScript setup defined

-----------------------

- **13.09.2022** -> 3.2.2

  - updated backend layout templates to fix view in TYPO3 v10

-----------------------

- **12.09.2022** -> 3.2.1

  - improved migration wizard to migrate plugin to content element

-----------------------

- **07.09.2022** -> 3.2.0

  - [bugfix] fixed problems with PHP 8.0 and 8.1
  - [bugfix] updated Flexforms and fixed some bugs
  - [feature] updated all templates to Bootstrap 5
  - [feature] removed jQuery mobile and did the search with Vanilla JavaScript
  - cleaned coding and removed old code
  - disabled plugin by default (switchable controller actions)
  - enable only content elements for different views by default
  - updated documentation to latest version with screens of TYPO3 11.5

-----------------------

- **05.04.2022** -> 3.1.1

  - fixed redirect to file with correct function

-----------------------

- **02.04.2022** -> 3.1.0

  - added FlexForm upgrade wizard to migrate controller actions to new config
  - moved download part to own action
  - IMPORTANT: check the upgrade wizard in "Admin Tools -> Upgrade" to fix current flexforms!

-----------------------

- **30.03.2022** -> master

  - removed breaking https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/11.0/Breaking-91909-SysCollectionDatabaseTablesMovedIntoExternalExtension.html
  - fixed output of @readfile

-----------------------

- **15.03.2022** -> master

  - first basic release for TYPO3 11.5 in master

-----------------------

- **26.08.2021** -> master

  - migrated TCA and updated classes
  - new release is TYPO3 10 only

-----------------------

- **21.02.2021** -> 3.0.6

  - added description field for sys_file_collection

-----------------------

- **05.05.2020** -> 3.0.4, 3.0.5

  - bugfix update, fixes #18
  - bugfix update, fixes #13
  - fixed wrong loading of collection description

-----------------------

- **05.05.2020** -> 3.0.3

  - bugfix update, fixes #16
  - fixed wrong loading of collections from FlexForm
  - please update if using version 3+

-----------------------

- **23.01.2020** -> 3.0.2

  - pushed content object data to fluid templates

-----------------------

- **22.01.2020** -> 3.0.1

  - added own plugins for each action to include it easier for editors
  - refactored all coding, removed deprecated functions

-----------------------

- **22.01.2020** -> 3.0.0

  - new release for TYPO3 >= 9.5

-----------------------

- **25.07.2019** -> 2.0.3

  - added translations handling of file collection when using multiple translations

-----------------------

- **25.07.2019** -> 2.0.2

  - updated ViewHelpers and removed depraction
  - fixed wrong getting of arguments in ViewHelper

-----------------------

- **06.05.2019** -> 2.0.0

  - added example for slug configuration
  - updated flexform to allow 999 pages or collections
  - cleaned up coding
  - new release for TYPO3 8.7 and 9.5

-----------------------

- **26.08.2018** -> 1.8.0

  - added example for realurl configuration
  - added Hook for "Page is beeing generated" message if download should start
  - please clear all caches or reinstall extension!

-----------------------

- **22.10.2017** -> 1.7.0

  - added support for use with non-public storage folders
  - added compatibility with fal_securedownload
  - allow downloads from storages outside of webroot
  - code cleanup

-----------------------

- **13.09.2017** -> 1.6.1

  - updated dependencies and composer.json
  - fixed icons for TYPO3 8
  - removed class for wizard icon and added default pageTS

-----------------------

- **12.09.2017** -> 1.6.0

  - updated dependencies & icons

-----------------------

- **10.08.2017** -> 1.5.0

  - updated TCA, reformatted code and fixed ViewHelper
  - updated dependencies and added composer.json file

-----------------------

- **27.10.2016** -> 1.4.5

  - fixed flashmessages for TYPO3 >= 7.6

-----------------------

- **22.07.2016** -> 1.4.4

  - changed limits in FlexForm

-----------------------

- **27.06.2016** -> 1.4.3

  - added better failure handling if file could not found

-----------------------

- **22.03.2016** -> 1.4.2

  - added option to overwrite placeholder for searchfield in FlexForm
  - added option to overwrite top downloads title in FlexForm

-----------------------

- **17.03.2016** -> 1.4.1

  - bugfix update for file search string

-----------------------

- **08.03.2016** -> 1.4.0

  - update your fluid templates to make sure all type of file collections work correct (static, categories, folder)!
  - cleanup of coding

-----------------------

- **11.02.2016** -> 1.3.0

  - update of table description file
  - cleanup of coding

-----------------------

- **04.02.2016** -> 1.2.1

  - TCA corrections
  - Icon update

-----------------------

- **02.02.2016** -> 1.2.0

  - code cleanup
  - TypoScript setup updated to templateRootPaths, partialRootPaths and layoutRootPaths

-----------------------

- **29.01.2016** -> 1.1.2

  - code cleanup

-----------------------

- **12.01.2016** -> 1.1.1

  - compatibility: added support for parameters in public file uri
  - bugfix: fixed issues with PHP versions below 5.5, see https://github.com/Kephson/reint_downloadmanager/issues/3 and https://github.com/Kephson/reint_downloadmanager/issues/4
  - set minimum PHP version to 5.4

-----------------------

- **14.11.2015** -> 1.1.0

  - compatibility: added compatibility for TYPO3 CMS 7 LTS

-----------------------

- **07.07.2015** -> 1.0.5

  - bugfix: improved search string for headline of file collection
  - compatibility: added compatibility for TYPO3 CMS 7

-----------------------

- **23.06.2015** -> 1.0.4

  - bugfix update: fixed problem with deleted files in top downloads view

-----------------------

- **21.05.2015** -> 1.0.3

  - bugfix update see: https://github.com/Kephson/reint_downloadmanager/issues/2

-----------------------

- **01.04.2015** -> 1.0.2

  - added a sorting field for file collections, default ordering is now with sorting field

-----------------------

- **31.03.2015** -> 1.0.1

  - added a sorting field for file collections, default ordering is now with sorting field

-----------------------

- **23.03.2015** -> 1.0.0

  - added a search for files with the option to use the keywords of files to find a file by special keyword (based on `jQuery Mobile filterable <http://api.jquerymobile.com/filterable/>`_)
  - added option to select a folder with file collections instead of single file collections or both
  - added simple default JavaScript file and a simple CSS file (could be excluded, see :ref:`configuration documentation <configuration-typoscript>`)
  - added German translations

-----------------------

- **23.03.2015** -> 0.5.4

  - bugfix update, flexform field couldn't be edited by user groups (removed exclude=1)

-----------------------

- **20.03.2015** -> 0.5.3

  - added a viewhelper for stringtolower
  - added option to redirect to the file after tracking the download instead of downloading all files (see :ref:`configuration documentation <configuration-typoscript>`)

-----------------------

- **04.03.2015** -> 0.5.2

  - bugfix release
  - updated download headers
  - added ob_clean() to fix destroyed downloaded files like xls, xlt, dot, docx
  - fixed wrong reading of files with whitespaces
  - removed not valid file name characters

-----------------------

- **19.02.2015** -> 0.5.1

  - changed state to beta

-----------------------

- **19.02.2015** -> 0.5.0

  - initial release of version 0.5.0 on TER
  - list view
  - top downloads
