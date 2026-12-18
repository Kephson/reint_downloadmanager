..  include:: /Includes.rst.txt

.. _introduction:

Introduction
============


.. _what-it-does:

What does it do?
----------------

This extension shows the file collections of TYPO3 as downloads on your website
and counts the downloads of each file. There are three content elements:

*  **List of downloads:** all files of the file collections, grouped in an
   accordion, with an optional description for each file collection
*  **Top downloads:** the files with the most downloads
*  **File search:** a search field, which finds files by their title, file
   extension and keywords while typing

More features:

*  Optional information for each file: icon, size, date and description
*  Files are only delivered if they are part of a selected file collection
*  Support for files in storages which are not public, and for access
   restrictions with EXT:fal_securedownload, see :ref:`developer-securedownload`
*  Translated file collections, labels in English and German
*  Preview of the selected file collections in the backend
*  Command to clean up the download counters

The templates are based on `Bootstrap 5.3
<https://getbootstrap.com/docs/5.3/>`_, which is not part of the extension and
has to be included in your site, see :ref:`developer-bootstrap`. You can use the
extension for example with `EXT:bootstrap_package
<https://extensions.typo3.org/extension/bootstrap_package>`_.


.. _requirements:

Requirements
------------

========= ========= ===========
Extension TYPO3     PHP
========= ========= ===========
6.x       14.3      8.2 - 8.5
5.x       13.4      8.2 - 8.4
========= ========= ===========

Optional extensions:

*  ``typo3/cms-dashboard``: adds widgets with download statistics, see
   :ref:`admin-dashboard`
*  ``typo3/cms-filemetadata``: adds the field "Keywords" to files, which is used
   by the file search
*  ``beechit/fal-securedownload``: restricts files to frontend user groups


.. _screenshots:

Screenshots
-----------

.. figure:: ../Images/Introduction/list.png
   :width: 600px
   :alt: Accordion with two file collections, one of them is open

   List of downloads with additional information for each file

.. figure:: ../Images/Introduction/top_downloads.png
   :width: 600px
   :alt: Numbered list of three files

   Top downloads

.. figure:: ../Images/Introduction/search.png
   :width: 600px
   :alt: Search field with the text "data" and two files below

   File search
