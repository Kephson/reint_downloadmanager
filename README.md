# TYPO3 Extension `reint_downloadmanager`

[![Latest Stable Version](https://poser.pugx.org/renolit/reint-downloadmanager/v)](https://packagist.org/packages/renolit/reint-downloadmanager)
[![Total Downloads](https://poser.pugx.org/renolit/reint-downloadmanager/downloads)](https://packagist.org/packages/renolit/reint-downloadmanager)
[![Latest Unstable Version](https://poser.pugx.org/renolit/reint-downloadmanager/v/unstable)](https://packagist.org/packages/renolit/reint-downloadmanager)
[![License](https://poser.pugx.org/renolit/reint-downloadmanager/license)](https://packagist.org/packages/renolit/reint-downloadmanager)
[![.gitattributes](https://poser.pugx.org/renolit/reint-downloadmanager/gitattributes)](https://packagist.org/packages/renolit/reint-downloadmanager)


> A simple download manager with different views of file collections as downloadable lists.

## 1 Features

* Show a list of downloads, count number of downloads for each file
* Show top downloads as list
* Optional page with details of a file before the download
* Dashboard widgets with download statistics
* Add a searchable file list
* [Full documentation][1]

## 2 Usage

### 2.1 Installation

More information can be found in the [introduction][9] and the [users manual][10].

| Version | TYPO3 | PHP       |
|---------|-------|-----------|
| 6.x     | 14.3  | 8.2 - 8.5 |
| 5.x     | 13.4  | 8.2 - 8.4 |

Please read the [upgrade instructions][11] before updating to a new major version.

#### Installation using Composer

The recommended way to install the extension is using [Composer][2].

Run the following command within your Composer based TYPO3 project:

```
composer require renolit/reint-downloadmanager
```

#### Installation as extension from TYPO3 Extension Repository (TER) - not recommended

Download and install the [extension][3] with the extension manager module.

### 2.2 Minimal setup

Install the extension, add the site set `renolit/reint-downloadmanager` to your site (or the static template
"Download manager") and add one of the content elements to a page. All options are described in the [configuration chapter][12].

The frontend templates are based on [Bootstrap 5.3](https://getbootstrap.com/docs/5.3/), which has to be provided by
your site. See the [developer chapter][13] for details and for changing the templates.

### 2.3 Changes to file collections

The extension makes **all** file collections (`sys_file_collection`) of the
installation manually sortable (field `sorting`, in the module "Records")
instead of the core default sorting by creation date. The download list uses
this order. It also adds a rich text field
"Description (used in frontend of website)" which is shown in the download list.

## 3 Report issues

Please report issues directly in the [issue tracker in the GitHub repository][6]. Security issues must not be reported
there, see [SECURITY.md](SECURITY.md).

## 4 Administration corner

### 4.1 Changelog

Please look into the [official extension documentation in changelog chapter][4].

### 4.2 Release Management

The download manager uses [**semantic versioning**][5], which means that
* **bugfix updates** (e.g. 1.0.0 => 1.0.1) just include small bugfixes or security relevant stuff without breaking changes,
* **minor updates** (e.g. 1.0.0 => 1.1.0) include new features and smaller tasks without breaking changes,
* and **major updates** (e.g. 1.0.0 => 2.0.0) include breaking changes which can be refactorings, features or bugfixes.

### 4.3 Contribution

**Pull Requests** are gladly welcome! Nevertheless please don't forget to add an issue and connect it to your pull requests.
This is very helpful to understand what kind of issue the **PR** is going to solve.

Bugfixes: Please describe what kind of bug your fix solves and give us feedback how to reproduce the issue. We're going
to accept only bugfixes if we can reproduce the issue.

Features: Not every feature is relevant for most users of the download manager. In addition: We don't want to make the
extension more complicated in usability for an edge case feature. It helps to have a discussion about a new feature before you open a pull request.

## 5 Help

### 5.1 Known issues

#### Downloads on Apache server with iOS browsers

Since Apache server version 2.4.59 and later the Content-Length header will be removed by default.

On iOS devices this could cause problems with downloads. If so you can allow it again with the option `ap_trust_cgilike_cl`, [documented in the official Apache documentation][7].

You can find a [blog entry about this here][8].

[1]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/
[2]: https://getcomposer.org/
[3]: https://extensions.typo3.org/extension/reint_downloadmanager/
[4]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/ChangeLog/Index.html
[5]: https://semver.org/
[6]: https://github.com/Kephson/reint_downloadmanager/issues
[7]: https://httpd.apache.org/docs/current/env.html#cgilike
[8]: https://cweiske.de/tagebuch/content-length-header-missing.htm
[9]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/Introduction/Index.html
[10]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/User/Index.html
[11]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/Administrator/Index.html#admin-updates
[12]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/Configuration/Index.html
[13]: https://docs.typo3.org/p/renolit/reint-downloadmanager/main/en-us/Developer/Index.html
