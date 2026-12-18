# TYPO3 Extension `reint_downloadmanager`

[![Latest Stable Version](https://poser.pugx.org/renolit/reint-downloadmanager/v)](//packagist.org/packages/renolit/reint-downloadmanager)
[![Total Downloads](https://poser.pugx.org/renolit/reint-downloadmanager/downloads)](//packagist.org/packages/renolit/reint-downloadmanager)
[![Latest Unstable Version](https://poser.pugx.org/renolit/reint-downloadmanager/v/unstable)](//packagist.org/packages/renolit/reint-downloadmanager)
[![License](https://poser.pugx.org/renolit/reint-downloadmanager/license)](//packagist.org/packages/renolit/reint-downloadmanager)
[![.gitattributes](https://poser.pugx.org/renolit/reint-downloadmanager/gitattributes)](//packagist.org/packages/renolit/reint-downloadmanager)


> A simple download manager with different views of file collections as downloadable lists.

## 1 Features

* Show a list of downloads, count number of downloads for each file
* Show top downloads as list
* Add a searchable file list
* [Full documentation in TYPO3 TER][1]

## 2 Usage

### 2.1 Installation

More information on [introduction](Documentation/Introduction/Index.rst) and [usage](Documentation/User/Index.rst) can be found in the documentation folder.

#### Installation using Composer

The recommended way to install the extension is using [Composer][2].

Run the following command within your Composer based TYPO3 project:

```
composer require renolit/reint-downloadmanager
```

#### Installation as extension from TYPO3 Extension Repository (TER) - not recommended

Download and install the [extension][3] with the extension manager module.

### 2.2 Minimal setup

Just install the extension, include the TypoScript constants and setup and you are done.

The frontend templates are based on [Bootstrap 5.3](https://getbootstrap.com/docs/5.3/), which has to be provided by
your site. See the developer chapter of the documentation for details and for changing the templates.

### 2.3 Changes to file collections

The extension makes **all** file collections (`sys_file_collection`) of the
installation manually sortable (field `sorting`, drag & drop in the list module)
instead of the core default sorting by creation date. The download list uses
this order. It also adds a rich text field
"Description (used in frontend of website)" which is shown in the download list.

## 3 Report issues

Please report issue directly in the [issue tracker in the Github repository][6].

## 4 Administration corner

### 4.1 Changelog

Please look into the [official extension documentation in changelog chapter][4].

### 4.2 Release Management

Paste reference uses [**semantic versioning**][5], which means, that
* **bugfix updates** (e.g. 1.0.0 => 1.0.1) just includes small bugfixes or security relevant stuff without breaking changes,
* **minor updates** (e.g. 1.0.0 => 1.1.0) includes new features and smaller tasks without breaking changes,
* and **major updates** (e.g. 1.0.0 => 2.0.0) breaking changes wich can be refactorings, features or bugfixes.

### 4.3 Contribution

**Pull Requests** are gladly welcome! Nevertheless please don't forget to add an issue and connect it to your pull requests.
This is very helpful to understand what kind of issue the **PR** is going to solve.

Bugfixes: Please describe what kind of bug your fix solve and give us feedback how to reproduce the issue. We're going
to accept only bugfixes if we can reproduce the issue.

Features: Not every feature is relevant for the bulk of `paste_reference` users. In addition: We don't want to make `paste_reference`
even more complicated in usability for an edge case feature. It helps to have a discussion about a new feature before you open a pull request.

## 5 Help

### 5.1 Known issues

#### Downloads on Apache server with iOS browsers

Since Apache server version 2.4.59 and later the Content-Length header will be removed by default.

On iOS devices this could cause problems with downloads. If so you can allow it again with the option `ap_trust_cgilike_cl`, [documented in the official Apache documentation][4].

You can find a [blog entry about this here][8].

[1]: https://docs.typo3.org/p/renolit/reint-downloadmanager/master/en-us/
[2]: https://getcomposer.org/
[3]: https://extensions.typo3.org/extension/reint_downloadmanager/
[4]: https://docs.typo3.org/p/renolit/reint-downloadmanager/master/en-us/ChangeLog/Index.html
[5]: https://semver.org/
[6]: https://github.com/Kephson/reint_downloadmanager
[7]: https://httpd.apache.org/docs/current/env.html#cgilike
[8]: https://cweiske.de/tagebuch/content-length-header-missing.htm
