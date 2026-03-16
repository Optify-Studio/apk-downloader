<?php

declare(strict_types=1);

use OptifyStudio\ApkDownloader\Aptoide;
use OptifyStudio\ApkDownloader\ApkPure;

if (!function_exists('aptoide_downloader')) {
    function aptoide_downloader(): Aptoide
    {
        return new Aptoide();
    }
}

if (!function_exists('apkpure_downloader')) {
    function apkpure_downloader(): ApkPure
    {
        return new ApkPure();
    }
}
