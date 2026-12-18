..  include:: /Includes.rst.txt

.. _known-problems:

Known Problems
==============

Please use the `bugtracker system on Github <https://github.com/Kephson/reint_downloadmanager/issues>`_ and report every bug you will find.
I will fix the problems as soon as possible and send you feedback.


.. important::

   Upgrading from a version older than 4.0.0

   Version 6 does not contain the upgrade wizards "Migrate Flexforms" (3.1.0)
   and "Migrate Plugins to Content elements" (3.2.0) anymore. Please update to
   version 5.x on TYPO3 13.4 first and run these upgrade wizards in
   "Admin Tools > Upgrade" there, before updating to TYPO3 14 and version 6.


Changes are not visible on the website
--------------------------------------

The cache of a page is not cleared automatically when a file collection is
changed or a file is downloaded, see :ref:`admin-cache` for solutions.


Single file collections are not translated
------------------------------------------

Only file collections of a selected folder or page are translated, see
:ref:`user-translation`.


EXT:fal_securedownload and TYPO3 14
-----------------------------------

There may be no version for TYPO3 14 yet, and files are not protected without
this extension, see :ref:`developer-securedownload`.


Downloads on Apache servers with iOS browsers
---------------------------------------------

Since version 2.4.59, Apache removes the header ``Content-Length`` by default.
This can cause problems with downloads on iOS devices. The header can be allowed
again with the option `ap_trust_cgilike_cl
<https://httpd.apache.org/docs/current/env.html#cgilike>`_, see also this `blog
entry <https://cweiske.de/tagebuch/content-length-header-missing.htm>`_.
