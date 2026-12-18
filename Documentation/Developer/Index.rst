..  include:: /Includes.rst.txt

.. _developer:

Developer Corner
================

Target group: **Developers**


.. _developer-updates:

Updates
-------

There are some migrations which should be done after upgrading the extension to a version newer than version 3.1.0.
Have a look at the :ref:`Known Problems section <known-problems>` on how to upgrade.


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
- ``Partials/FileLink.html``: download link of a file, used by all views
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
