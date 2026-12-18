..  include:: /Includes.rst.txt

.. _admin-manual:

Administrator Manual
====================

Target group: **Administrators**

This extension is easy to install and to configure.
There are no dependencies to other extension, only to TYPO3 core.

The extension suggests to install EXT:fal_securedownload if needed
and EXT:filemetadata to add keywords to files.


.. _admin-installation:

Installation
------------

To install the extension, perform the following steps:

With composer:

#. Install extension via composer with **composer req renolit/reint-downloadmanager**
#. Load the static TypoScript constants and setup to your site extension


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
#. Update the database schema with "Admin Tools > Maintenance > Analyze Database
   Structure" or ``vendor/bin/typo3 extension:setup``.
#. Run the upgrade wizard "Download manager: migrate plugins to content
   elements" in "Admin Tools > Upgrade", or on the command line:

   .. code-block:: bash

      vendor/bin/typo3 upgrade:run renolitReintDownloadmanagerCTypeMigration

#. Flush all caches.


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
*  The options ``disableDefaultPageTs`` and ``disableDefaultPlugin`` of the
   extension configuration were removed.

Links to downloads of older versions, e.g. in bookmarks, still work.


.. _admin-cleanup:

Remove counters of deleted files
--------------------------------

The download counter of a file is removed when the file is deleted in the
backend. For files which were deleted in another way, there is a command. It can
also be run regularly with the scheduler task "Execute console commands":

.. code-block:: bash

   vendor/bin/typo3 reintdownloadmanager:cleanup


.. _admin-configuration:

Configuration
-------------

#. Copy the templates (/Resources/Private/Templates/) and layouts (/Resources/Private/Layouts/) from the extension folder to a folder in your own sitepackage if you want to edit them
#. Configure your new template pathes in TypoScript
#. Include the TypoScript of your sitepackage after the extension template
#. Style the output like you want it


.. _admin-file-collection-changes:

Changes to file collections
---------------------------

The extension changes the table ``sys_file_collection`` for all file collections
of the installation:

*  **Manual sorting:** file collections get a ``sorting`` field and can be
   sorted via drag & drop in the list module. The download list and the file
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
Yes, please copy the templates from the extension to your own folder (e.g. EXT:my_site_package/Resources/Private/Templates/Ext/) and configure the path in the TypoScript of the extension. See also step 1 and 2 in configuration.

What to do if there are no files shown in frontend?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Please check if file collections, or a folder or page with file collections, are
selected in the content element, and if the TypoScript of the extension is
included (see :ref:`configuration-include`).

Which files are shown in the top downloads?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
The most downloaded files of the file collections in the selected folders.
The list is empty if no folder is selected, because only files of the selected
file collections can be downloaded.

The download counters are stored on the page configured in
``plugin.tx_reintdownloadmanager.persistence.storagePid`` (default: 0). After
changing this setting the counting starts again, unless the existing counter
records are moved to the new page.
