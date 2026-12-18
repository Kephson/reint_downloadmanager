..  include:: /Includes.rst.txt

.. _admin-manual:

Administrator Manual
====================

Target group: **Administrators**



.. _admin-installation:

Installation
------------

#. Install the extension with Composer:

   .. code-block:: bash

      composer require renolit/reint-downloadmanager
      vendor/bin/typo3 extension:setup

   Without Composer, install it from the `TYPO3 Extension Repository
   <https://extensions.typo3.org/extension/reint_downloadmanager>`_ with the
   extension manager.
#. Add the site set "Download manager" to your site, see :ref:`configuration-include`.
#. Make sure that your site includes Bootstrap 5.3, or use your own templates, see
   :ref:`developer-bootstrap`.


.. _admin-permissions:

Permissions for editors
-----------------------

Backend user groups need these permissions:

*  **Tables:** modify "File collection" and "File Reference"
*  **Page content types:** "List of downloads", "Top downloads view" and
   "Downloads file search", if the content types are restricted
*  **Excluded fields:** "Description (used in frontend of website)" and "Order of
   the files" of the file collection, "Image" and "Detailed description" of the
   file metadata for the :ref:`page with details <user-detail-view>`
*  Access to the folder with the file collections and a file mount for the files


.. _admin-updates:

Updates
-------

Always compare your own templates with the ones of the new version, see
:ref:`developer-updates`.


.. _admin-updates-6:

Upgrade from 5.x (TYPO3 13.4) to 6.x (TYPO3 14.3)
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

.. important::

   Coming from a version older than 4.0? Update to 5.x first, see
   :ref:`known-problems`.

#. Create a backup of the database.
#. If you use EXT:fal_securedownload, check if there is a version for TYPO3 14
   before the upgrade, see :ref:`developer-securedownload`.
#. Update TYPO3 and the extension.
#. Update the database schema with "System > Maintenance > Analyze Database
   Structure" or ``vendor/bin/typo3 extension:setup``.
#. Run the upgrade wizard "Download manager: migrate plugins to content
   elements" in "System > Upgrade", or on the command line:

   .. code-block:: bash

      vendor/bin/typo3 upgrade:run renolitReintDownloadmanagerCTypeMigration

#. Flush all caches.


.. _admin-updates-62:

Changes in version 6.2
^^^^^^^^^^^^^^^^^^^^^^

*  **Update the database schema** directly after the update, see step 4 above.
   Without the new fields and the new table, the lists are not shown and downloads
   are not possible.
*  File collections have a new field "Order of the files".
*  Files have a new tab "Download manager" with an image and a detailed
   description for the optional :ref:`page with details <user-detail-view>`.
*  Own versions of the templates and of the partial ``FileLink.html`` still work,
   but always start the download. See :ref:`developer-detail-view`.
*  Downloads of bots are not counted anymore. This can be changed with
   :confval:`settings.countbots <constant-countbots>`.
*  Downloads are also counted per day, for the top downloads of a period. Existing
   downloads are only part of the total number.
*  There are two widgets for the dashboard, see :ref:`admin-dashboard`.
*  Give editors access to the new field, see :ref:`admin-permissions`.

*  Version 6.2.1 has an upgrade wizard "Download manager: merge duplicate download
   counters". It is only shown in "System > Upgrade" if there are duplicates.


.. _admin-updates-61:

Changes in version 6.1
^^^^^^^^^^^^^^^^^^^^^^

*  The database fields of the download counter are numbers now, update the
   database schema.
*  The **top downloads** only show files of the selected folders, because other
   files cannot be downloaded. The list is empty if no folder is selected.
*  Files which are not public are always sent as a download, even if
   :confval:`settings.redirecttofile <constant-redirecttofile>` is set.
*  More types of configuration and source files are never delivered, even if they
   are part of a file collection, e.g. ``.ini``, ``.env`` and ``.sh``.
*  Download links open in a new tab only if
   :confval:`settings.redirecttofile <constant-redirecttofile>` is set.
*  Each file is counted once per session of a visitor, before every download was
   counted. This sets a session cookie, see :ref:`admin-privacy`.
*  File collections which are selected individually are shown in the language of
   the page if there is a translation, like the ones of a selected folder.
*  The page cache is cleared automatically after changes, see :ref:`admin-cache`.
   Pages with top downloads are cached for one hour at most.
*  The options ``disableDefaultPageTs`` and ``disableDefaultPlugin`` of the
   extension configuration were removed.

Links to downloads of older versions, e.g. in bookmarks, still work.


.. _admin-dashboard:

Download statistics in the dashboard
------------------------------------

There are two widgets if the TYPO3 extension "dashboard" is installed
(``composer require typo3/cms-dashboard``). Add them in the module
:guilabel:`Dashboard`, they are in the group "Content":

*  **Downloads per day:** chart with the downloads of the last 30 days
*  **Top downloads:** files with the most downloads. Period and number of files
   can be changed in the settings of the widget

.. figure:: ../Images/Administrator/dashboard.png
   :width: 700px
   :alt: Dashboard with a bar chart of the downloads per day and a table of the top downloads

   Both widgets in the dashboard

The widgets contain the downloads of all files, independent of websites, storage
pages and hidden counters. Deleted files are not included. Downloads per day are
counted since version 6.2 of the extension.

Editors need the permission for each widget in their backend user group (field
"Dashboard widgets"). They can see names and folders of all downloaded files then,
also of files without access.


.. _admin-cleanup:

Remove counters of deleted files
--------------------------------

The download counter of a file is removed when the file is deleted in the
backend. For files which were deleted in another way, there is a command. It can
also be run regularly with the scheduler task "Execute console commands":

.. code-block:: bash

   vendor/bin/typo3 reintdownloadmanager:cleanup

It also merges several counters of the same file, which could be created by
simultaneous downloads before version 6.2.1.

The downloads per day are kept without limit, one small record for each file and
day with downloads. Remove old ones with the option ``--keep-days``. The total
numbers are not changed:

.. code-block:: bash

   vendor/bin/typo3 reintdownloadmanager:cleanup --keep-days=365


.. _admin-cache:

Cache
-----

The content elements are cached together with the page. The cache of these pages
is cleared automatically when

*  a file collection, the metadata of a file or a category is changed in the
   backend
*  a file or folder is added, changed, moved or deleted in the backend

*Top downloads:* downloads do not clear the cache. The ranking is updated when
the cache expires, by default after one hour. The time can be changed with
:confval:`settings.topdcachelifetime <constant-topdcachelifetime>`.

*Files which are changed outside of TYPO3*, e.g. via FTP: run the scheduler task
"File Abstraction Layer: Update storage index" regularly, it also clears the
cache if it finds changes.

*Start and end dates of file collections:* the cache expires at the next start or
end date, so file collections are shown and hidden in time.

Downloads are never cached, so each download is counted.


.. _admin-privacy:

Privacy
-------

On the first download, the extension saves the uids of the downloaded files in
the frontend session, to count each file only once. TYPO3 sets the session cookie
``fe_typo_user`` for this, also for visitors who are not logged in. Pages without
a download do not set this cookie. Please check if you have to mention it in your
privacy policy.

The counters only contain the file and the number of downloads, in total and per
day, no data about visitors. The user agent is checked to recognize bots, but not
stored.


.. _admin-file-types:

File types which are never delivered
------------------------------------

Some files are not delivered, even if they are part of a file collection:

*  files which match the ``fileDenyPattern`` of TYPO3
*  files with these extensions: ``asp``, ``aspx``, ``bash``, ``cgi``, ``conf``,
   ``config``, ``env``, ``htaccess``, ``htpasswd``, ``inc``, ``ini``, ``jsp``,
   ``phar``, ``php`` (also ``php3`` to ``php8``), ``phps``, ``pht``, ``phtml``,
   ``pl``, ``py``, ``sh``, ``shtml``, ``sql``
*  files which start with ``.ht``

The list cannot be changed. Put such files into an archive, e.g. a ZIP file.


.. _admin-file-collection-changes:

Changes to file collections
---------------------------

The extension changes the table ``sys_file_collection`` for all file collections
of the installation:

*  **Order of the files:** the new field ``files_sorting``, only used by this
   extension.
*  **Manual sorting:** file collections get a ``sorting`` field and can be
   sorted in the module "Records". The download list and the file
   search use this order for collections loaded from pages or folders. Without
   the extension, TYPO3 sorts file collections by their creation date.
*  **Frontend description:** the new rich text field
   "Description (used in frontend of website)" (``description_frontend``)
   is shown in the download list.


.. _admin-faq:

FAQ
---

Is it possible to use my own templates?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Yes, see :ref:`developer-bootstrap`.

What to do if there are no files shown in frontend?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Please check if file collections, or a folder or page with file collections, are
selected in the content element, and if the TypoScript of the extension is
included (see :ref:`configuration-include`). Hidden file collections are not
shown.

Which files are shown in the top downloads?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
The most downloaded files of the file collections in the selected folders.
The list is empty if no folder is selected, because only files of the selected
file collections can be downloaded.

The download counters are stored on the page configured in
``plugin.tx_reintdownloadmanager.persistence.storagePid`` (default: 0). After
changing this setting the counting starts again, unless the existing counter
records are moved to the new page.
