..  include:: /Includes.rst.txt

.. _configuration:

Configuration Reference
=======================

Target group: **Administrators**

The extension is configured with site settings or TypoScript constants, which
apply to all content elements, and with the settings of each content element. It
has no options in "System > Settings > Extension Configuration".


.. _configuration-include:

Include the TypoScript
----------------------

Use **one** of these ways.


.. _configuration-site-set:

Site set (recommended)
^^^^^^^^^^^^^^^^^^^^^^

Add the site set "Download manager" to your site in the module "Sites > Setup",
or in the configuration of the site:

.. code-block:: yaml
   :caption: config/sites/<your-site>/config.yaml

   dependencies:
     - renolit/reint-downloadmanager

If your site package has its own site set, add it to the ``dependencies`` in the
``config.yaml`` of this set instead.

The options can then be changed in the module "Sites > Setup" with "Edit site
settings":

.. figure:: ../Images/Configuration/site_settings.png
   :width: 700px
   :alt: Form with the options of the download manager

   Site settings of the download manager

Clear the page cache after changing the settings.

.. important::

   Remove the static template "Download manager" and the imports described below
   when you change to the site set. They would reset the site settings to the
   default values.


.. _configuration-static-template:

Static template or import
^^^^^^^^^^^^^^^^^^^^^^^^^

Add the static template "Download manager" to the TypoScript record of your
site, or import the files in your site package:

.. code-block:: typoscript
   :caption: constants.typoscript of your site package

   @import 'EXT:reint_downloadmanager/Configuration/TypoScript/constants.typoscript'

   plugin.tx_reintdownloadmanager {
     settings {
       redirecttofile = 1
       fileinfo = icon,size,date
     }
   }

.. code-block:: typoscript
   :caption: setup.typoscript of your site package

   @import 'EXT:reint_downloadmanager/Configuration/TypoScript/setup.typoscript'


.. _configuration-typoscript:

Site settings and TypoScript constants
--------------------------------------

The names are the same for both. All of them start with
``plugin.tx_reintdownloadmanager``, e.g.
``plugin.tx_reintdownloadmanager.settings.fileinfo``.

.. confval:: view.templateRootPath
   :name: constant-templaterootpath
   :type: string
   :default: EXT:reint_downloadmanager/Resources/Private/Templates/

   Folder with your own templates, see :ref:`developer-bootstrap`. Files which
   do not exist there are loaded from the extension.

.. confval:: view.partialRootPath
   :name: constant-partialrootpath
   :type: string
   :default: EXT:reint_downloadmanager/Resources/Private/Partials/

   Folder with your own partials.

.. confval:: view.layoutRootPath
   :name: constant-layoutrootpath
   :type: string
   :default: EXT:reint_downloadmanager/Resources/Private/Layouts/

   Folder with your own layouts.

.. confval:: persistence.storagePid
   :name: constant-storagepid
   :type: integer
   :default: (empty, page 0)

   Page where the download counters are stored. This does not select the file
   collections, they are selected in the content element. After changing the
   value, the counting starts again, unless the existing counter records are
   moved to the new page.

.. confval:: settings.redirecttofile
   :name: constant-redirecttofile
   :type: boolean
   :default: 0

   By default the browser saves all files. If this option is set, the visitor is
   redirected to the public URL of the file after the download was counted. The
   browser then decides what to do, e.g. it shows PDF files, and the links open
   in a new tab.

   Files of storages which are not public are always sent as a download.

.. confval:: settings.addfiletstamp
   :name: constant-addfiletstamp
   :type: boolean
   :default: 0

   Adds the date of the last file modification to the URL, e.g.
   ``manual.pdf?v=1797601117``, so browsers do not show an old version of a
   changed file from their cache. Only used together with
   ``settings.redirecttofile``, and not if EXT:reint_file_timestamp is installed.

.. confval:: settings.includedefaultjs
   :name: constant-includedefaultjs
   :type: boolean
   :default: 1

   Includes the script of the file search
   (``Resources/Public/JavaScript/dmjs.js``). It does not need a JavaScript
   library. All files are hidden until the script finds them, so only disable it
   if you include your own script.

.. confval:: settings.filelink
   :name: constant-filelink
   :type: string
   :default: download

   Link of the files:

   - ``download``: starts the download
   - ``detail``: shows a page with details and a download button, see
     :ref:`user-detail-view`

   It can also be selected in each content element.

.. confval:: settings.fileinfo
   :name: constant-fileinfo
   :type: string
   :default: (empty)

   Additional information for each file, a comma separated list of these values:

   - ``icon``: icon of the file type
   - ``size``: file size
   - ``date``: date of the last file modification
   - ``description``: description of the file metadata, or the alternative text
     if there is no description

   The information can also be selected in each content element. If nothing is
   selected there, the value of this constant is used.

   The output can be changed with the partials ``FileLink.html`` and
   ``FileInfo.html``.

.. confval:: settings.topdcachelifetime
   :name: constant-topdcachelifetime
   :type: integer
   :default: 3600

   Maximum time in seconds until the top downloads are updated. It limits the
   cache lifetime of all pages with this content element. With ``0`` there is no
   limit, and the ranking only changes when the cache is cleared.

.. confval:: settings.countbots
   :name: constant-countbots
   :type: boolean
   :default: 0

   Also count downloads of bots, e.g. search engines, and scripts like ``curl``.
   They are recognized by their user agent, so bots which pretend to be a browser
   are always counted. Bots can download files in any case.


.. _configuration-single-element:

Settings for one type of content element
----------------------------------------

The setup is copied to all three content elements. To change a setting for only
one of them, use its own path in the TypoScript setup, after the TypoScript of
the extension:

- ``plugin.tx_reintdownloadmanager_dmlist``: list
- ``plugin.tx_reintdownloadmanager_dmtopdownloads``: top downloads
- ``plugin.tx_reintdownloadmanager_dmfilesearch``: file search

.. code-block:: typoscript
   :caption: setup.typoscript of your site package

   # show the file size only in the list
   plugin.tx_reintdownloadmanager_dmlist.settings.fileinfo = size


.. _configuration-content-elements:

Settings of the content elements
--------------------------------

These settings are in the tab "Plugin" of the content elements.

=============================== ============== ==============================
Setting                         Available in   Description
=============================== ============== ==============================
Single file collections         List, file     Collections to show, in the
                                search         selected order
Folder or page with file        All            Shows all file collections of
collections                                    the selected pages, in the
                                               order of the module "Records"
Number of items                 Top downloads  Number of files (default: 10)
Period                          Top downloads  Only downloads of the last days
Title for top downloads         Top downloads  Heading above the files
Placeholder of the search       File search    Text in the empty search field
Link of the files               All            Overwrites
                                               ``settings.filelink``
Additional information per file All            Overwrites
                                               ``settings.fileinfo``
=============================== ============== ==============================

Only files of the selected file collections can be downloaded. See the
:ref:`users manual <user-content-elements>` for more details.


.. _configuration-labels:

Change texts and formats
------------------------

All texts on the website can be changed with TypoScript, also the date format
(``fileinfo.dateFormat``) and the decimal separator of the file size
(``fileinfo.decimalSeparator``):

.. code-block:: typoscript
   :caption: setup.typoscript of your site package

   plugin.tx_reintdownloadmanager._LOCAL_LANG {
     default {
       fileinfo.dateFormat = d/m/Y
       nodownloads = There are no downloads yet.
     }
     de {
       nodownloads = Es gibt noch keine Downloads.
     }
   }

The keys are in the file ``Resources/Private/Language/locallang.xlf``.
