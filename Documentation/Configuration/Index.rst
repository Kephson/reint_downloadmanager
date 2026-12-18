.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../Includes.txt


.. _configuration:

Configuration Reference
=======================

Here you will find a short overview over the TypoScript options.

Target group: **Administrators**


.. _configuration-typoscript:

TypoScript Reference
--------------------

Overwrite the template path or the default storage page id and change the default css like you want it:

::

      plugin.tx_reintdownloadmanager {
        # configure the path for the templates here
        view {
          templateRootPaths {
            0 = EXT:reint_downloadmanager/Resources/Private/Templates/
            1 = {$plugin.tx_reintdownloadmanager.view.templateRootPath}
          }

          partialRootPaths {
            0 = EXT:reint_downloadmanager/Resources/Private/Partials/
            1 = {$plugin.tx_reintdownloadmanager.view.partialRootPath}
          }

          layoutRootPaths {
            0 = EXT:reint_downloadmanager/Resources/Private/Layouts/
            1 = {$plugin.tx_reintdownloadmanager.view.layoutRootPath}
          }
        }

        # configure a default storage pid here
        persistence {
          storagePid = {$plugin.tx_reintdownloadmanager.persistence.storagePid}
        }

        # configure settings for the extension here
        settings {
          # use redirecting to the file instead of a download header for all files
          redirecttofile = {$plugin.tx_reintdownloadmanager.settings.redirecttofile}
          # add the modification date when redirecting to file
          addfiletstamp = {$plugin.tx_reintdownloadmanager.settings.addfiletstamp}
          # Include JavaScript for file search
          includedefaultjs = {$plugin.tx_reintdownloadmanager.settings.includedefaultjs}
          # show additional information per file: icon, size, date, description (comma separated)
          fileinfo = {$plugin.tx_reintdownloadmanager.settings.fileinfo}
        }

        # an empty selection in the content element uses the value of "settings.fileinfo"
        ignoreFlexFormSettingsIfEmpty = fileinfo
      }

      plugin.tx_reintdownloadmanager_dmlist < plugin.tx_reintdownloadmanager
      plugin.tx_reintdownloadmanager_dmlist.templateName = List

      plugin.tx_reintdownloadmanager_dmtopdownloads < plugin.tx_reintdownloadmanager
      plugin.tx_reintdownloadmanager_dmtopdownloads.templateName = Topdownloads

      plugin.tx_reintdownloadmanager_dmfilesearch < plugin.tx_reintdownloadmanager
      plugin.tx_reintdownloadmanager_dmfilesearch.templateName = Filesearch





**plugin.tx_reintdownloadmanager.settings.redirecttofile = 1** (default: 0)

Makes it possible to redirect to the file after tracking the download, so the browsers default behaviour is used for the file.
The default setting is false, so all files will be downloaded automatically.
The download links open in a new tab only if this option is set.

-----------------------

**plugin.tx_reintdownloadmanager.settings.addfiletstamp = 0** (default: 0)

When redirecting to file (redirecttofile = 1) is set, it is possible to add the change date as param to the file, to reload in browsers like IE when file was changed.

-----------------------

**plugin.tx_reintdownloadmanager.settings.includedefaultjs = 1** (default: 1)

As default a JS file (Vanilla JavaScript) is included for the file search. File could be removed with this option or in the Fluid template.

-----------------------

**plugin.tx_reintdownloadmanager.settings.fileinfo =** (default: empty)

Shows additional information for each file, comma separated list of these
values, e.g. ``icon,size,date``:

- ``icon``: icon of the file type
- ``size``: file size
- ``date``: date of the last file modification
- ``description``: description of the file metadata, or the alternative text if
  there is no description

The information can also be selected in each content element. If nothing is
selected there, the value of this setting is used.

The output can be changed with the partials ``FileLink.html`` and
``FileInfo.html``.
