# PHP APK Downloader

PHP wrapper library for downloading APK files from Aptoide and APKPure, inspired by the structure of [`PyAPKDownloader`](https://github.com/09u2h4n/PyAPKDownloader).

## Install

```bash
composer require optifystudio/apk-downloader
```

For local development inside this repository:

```bash
composer dump-autoload
```

## Usage

### Aptoide

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use OptifyStudio\ApkDownloader\Aptoide;

$downloader = new Aptoide();
$file = $downloader->downloadByPackageName(
    packageName: 'com.whatsapp',
    fileName: 'whatsapp',
    version: 'latest'
);

echo $file . PHP_EOL;
```

### APKPure

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use OptifyStudio\ApkDownloader\ApkPure;

$downloader = new ApkPure();
$file = $downloader->downloadByPackageName(
    packageName: 'com.whatsapp',
    fileName: 'whatsapp',
    version: 'latest',
    appExt: 'apk'
);

echo $file . PHP_EOL;
```

## API

### `Aptoide::downloadByPackageName()`

```php
downloadByPackageName(
    string $packageName,
    string $fileName = 'default',
    string $version = 'latest',
    string $appExt = 'apk',
    int $limit = 15
): string
```

### `ApkPure::downloadByPackageName()`

```php
downloadByPackageName(
    string $packageName,
    string $fileName = 'default',
    string $version = 'latest',
    string $appExt = 'xapk'
): string
```

## Notes

- `Aptoide` currently supports APK downloads only.
- `ApkPure` latest downloads work through the current `apkpure.net` flow.
- Older APKPure version lookups depend on the public versions page remaining compatible.
