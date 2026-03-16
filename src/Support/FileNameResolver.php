<?php

declare(strict_types=1);

namespace OptifyStudio\ApkDownloader\Support;

class FileNameResolver
{
    public static function resolve(string $fileName, string $defaultFileName, string $version, string $extension): string
    {
        if ($fileName === "default") {
            return $defaultFileName;
        }

        return sprintf("%s %s.%s", $fileName, $version, $extension);
    }
}
