..  include:: /Includes.rst.txt

.. _user-manual:

Users Manual
============

Target group: **Editors**


.. _user-collections:

Step 1: Create file collections
-------------------------------

File collections are records of TYPO3. Create a folder for them in the page
tree, e.g. "File collections", and add the records in the module "Records".

.. figure:: ../Images/User/collections.png
   :width: 700px
   :alt: Module Records with two file collections in a folder

   File collections in a folder

There are three types of file collections:

*  **Selection of single files:** you choose each file
*  **Folder from storage:** all files of a folder, new files are added
   automatically
*  **Category:** all files with the selected category. Assign the category in the
   tab "Categories" of the file. This way, a file can be part of several file
   collections, and new files are added without changing the file collection

.. figure:: ../Images/User/collection_files.png
   :width: 700px
   :alt: Form of a file collection with two files

   File collection with single files

The field "Order of the files" sets the order in the list of downloads and in the
file search:

*  **Default:** single files in the order of the file collection, files of a
   folder by file name
*  **By title:** in alphabetical order. The file name is used for files without
   title
*  **By date:** the date of the last change, newest or oldest files first

Translated file collections use the order of the default language.

The text in the field "Description (used in frontend of website)" is shown above
the files in the list of downloads.

.. figure:: ../Images/User/collection_description.png
   :width: 700px
   :alt: Tab Notes of a file collection with two description fields

   Description for the website in the tab "Notes"


.. _user-files:

Step 2: Complete the files
--------------------------

Edit the files in the module "Media" to improve the output:

*  **Title:** shown instead of the file name
*  **Description:** shown if it is selected in the content element
*  **Keywords:** additional words for the file search, not visible for visitors.
   This field needs the extension "filemetadata"
*  **Tab "Download manager":** image and detailed description for the
   :ref:`page with details <user-detail-view>`

.. figure:: ../Images/User/file_metadata.png
   :width: 700px
   :alt: Form with title, description and keywords of a file

   Metadata of a file


.. _user-content-elements:

Step 3: Add a content element
-----------------------------

The three content elements are in the group "Special elements" of the wizard for
new content elements.

.. figure:: ../Images/User/wizard.png
   :width: 700px
   :alt: Wizard with the elements List of downloads, Top downloads view and Downloads file search

   Wizard for new content elements

All settings are in the tab "Plugin".


.. _user-detail-view:

Page with details
^^^^^^^^^^^^^^^^^

A click on a file starts the download by default. Select "Show a page with
details" in the field "Link of the files" to show more information before the
download. The details replace the files of the content element, the rest of the
page does not change.

.. figure:: ../Images/User/detail_view.png
   :width: 700px
   :alt: Details of a file with image, description, file name, size, date and a download button

   Details of a file

Edit the file in the module "Media" to add the content:

*  **Title:** also used as title of the page in the browser
*  **Image:** in the tab "Download manager". Without it, the file itself is shown
   if it is an image in a public storage
*  **Detailed description:** in the tab "Download manager", with formatting.
   Without it, the normal description is shown

File name, size and modification date are always shown.


List of downloads
^^^^^^^^^^^^^^^^^

Select single file collections, or a folder or page to show all file collections
in it. Both can be combined, the single file collections are shown first. The icons show
the type of each file collection: single files, folder or category.

.. figure:: ../Images/User/settings_list.png
   :width: 700px
   :alt: Settings of the list of downloads

   Settings of the list


Top downloads
^^^^^^^^^^^^^

Select the folders with the file collections. Only files of these file
collections are shown, and the list is empty without a folder. You can also set
the number of files (default: 10) and a title.

With the field "Period" you can show the top downloads of the last 7, 30, 90 or
365 days instead of all downloads. Downloads per day are counted since version
6.2 of the extension, so the list may be short after the update.

.. figure:: ../Images/User/settings_top_downloads.png
   :width: 700px
   :alt: Settings of the top downloads

   Settings of the top downloads


File search
^^^^^^^^^^^

Select file collections or folders like in the list. The placeholder is shown in
the empty search field. No files are visible until a visitor types something.

.. figure:: ../Images/User/settings_file_search.png
   :width: 700px
   :alt: Settings of the file search

   Settings of the file search


Additional information per file
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

All content elements can show the icon of the file type, the file size, the date
of the last change and the description. If there is no description, the
alternative text of the file is used. If nothing is selected, the default setting
of the website is used.


Preview in the backend
^^^^^^^^^^^^^^^^^^^^^^

The module "Layout" shows the settings of each content element. It marks hidden
and deleted file collections and warns if nothing is selected.

.. figure:: ../Images/User/preview.png
   :width: 700px
   :alt: Content elements with the selected folders in the module Layout

   Preview in the module "Layout"


.. _user-translation:

Translations
------------

Translated file collections are shown in the language of the website. File
collections without a translation are shown in the default language.

This applies to selected folders and to single file collections. If you select a
file collection in another language than the default one, it is always shown as
selected.


.. _user-counter:

How downloads are counted
-------------------------

Each file is counted once per visit, even if a visitor downloads it several
times. Downloads of bots, e.g. search engines, are not counted by default.
Administrators find the counters in the module "Records" as "Downloads",
by default on the top level of the page tree. They cannot be changed there. If a
counter is hidden, the file is not shown in the top downloads, but it is still
counted.


.. _user-faq:

FAQ
---

Is it possible to set the order of the file collections?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Yes. Sort the file collections of a folder in the module "Records". The order of
single file collections can be changed in the content element. The order of the
files is a setting of each file collection, see :ref:`user-collections`.

Why are my changes or new files not visible on the website?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Changes in the backend are visible immediately. The top downloads are updated
once per hour by default. If something is still missing, clear the cache of the
page with the flash icon in the module "Layout", or ask your administrator, see
:ref:`admin-cache`.

Why is a file listed, but cannot be downloaded?
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
Visitors see the message "Download not possible" in these cases:

*  The file was deleted or moved, or is no longer part of the file collection.
*  The visitor has no access to the file.
*  The type of the file is not allowed, see :ref:`admin-file-types`.


.. _user-gethelp:

Get help
--------

If there are any other questions, please contact me
(ephraim.haerer@renolit.com) or write an issue on `GitHub
<https://github.com/Kephson/reint_downloadmanager/issues>`_.
