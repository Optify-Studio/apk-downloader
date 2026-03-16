<?php

declare(strict_types=1);

namespace OptifyStudio\ApkDownloader;

use OptifyStudio\ApkDownloader\Exception\DownloaderException;
use OptifyStudio\ApkDownloader\Support\FileNameResolver;
use OptifyStudio\ApkDownloader\Support\HttpClient;

class Aptoide
{
    private string $versionsApiBaseUrl = "https://ws75.aptoide.com/api/7/app/getVersions/";
    private string $metaApiBaseUrl = "https://ws2.aptoide.com/api/7/app/getMeta/";

    public function __construct(private ?HttpClient $httpClient = null)
    {
        $this->httpClient ??= new HttpClient([
            "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
            "Accept: application/json,text/plain,*/*",
            "Accept-Language: en-US,en;q=0.9",
            "Connection: keep-alive",
        ]);
    }

    public function downloadByPackageName(
        string $packageName,
        string $fileName = "default",
        string $version = "latest",
        string $appExt = "apk",
        int $limit = 15
    ): string {
        if (strtolower($appExt) !== "apk") {
            throw new DownloaderException("Aptoide downloader only supports APK files.");
        }

        $appId = $this->findAppId($packageName, $version, $limit);
        $appInfo = $this->getAppInfoById($appId);

        $resolvedFileName = FileNameResolver::resolve(
            $fileName,
            $appInfo["app_fullname"],
            $appInfo["app_version"],
            $appInfo["app_ext"]
        );

        $this->httpClient->downloadToFile($appInfo["app_download_url"], $resolvedFileName);

        return $resolvedFileName;
    }

    private function findAppId(string $packageName, string $wantedVersion, int $limit): string
    {
        $url = "{$this->versionsApiBaseUrl}package_name={$packageName}/limit={$limit}";
        $response = $this->httpClient->get($url);
        $json = json_decode($response, true);

        if (!isset($json["list"]) || !is_array($json["list"]) || $json["list"] === []) {
            throw new DownloaderException("No versions found for package: {$packageName}");
        }

        if ($wantedVersion === "latest") {
            return (string) $json["list"][0]["id"];
        }

        foreach ($json["list"] as $item) {
            if (($item["file"]["vername"] ?? null) === $wantedVersion) {
                return (string) $item["id"];
            }
        }

        throw new DownloaderException(
            "Version not found. Increase the limit if you need to search deeper version history."
        );
    }

    /**
     * @return array{
     *   app_size:int,
     *   app_version:string,
     *   app_download_url:string,
     *   app_ext:string,
     *   app_name:string,
     *   app_fullname:string
     * }
     */
    private function getAppInfoById(string $appId): array
    {
        $url = "{$this->metaApiBaseUrl}app_id={$appId}";
        $response = $this->httpClient->get($url);
        $json = json_decode($response, true);

        if (!isset($json["data"])) {
            throw new DownloaderException("Invalid app meta response for app id: {$appId}");
        }

        $data = $json["data"];
        $downloadUrl = $data["file"]["path"] ?? null;
        if (!is_string($downloadUrl) || $downloadUrl === "") {
            throw new DownloaderException("Download URL not found for app id: {$appId}");
        }

        $path = (string) parse_url($downloadUrl, PHP_URL_PATH);
        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: "apk";
        $version = (string) ($data["file"]["vername"] ?? "unknown");
        $name = (string) ($data["name"] ?? "app");

        return [
            "app_size" => (int) ($data["size"] ?? 0),
            "app_version" => $version,
            "app_download_url" => $downloadUrl,
            "app_ext" => $extension,
            "app_name" => $name,
            "app_fullname" => "{$name} {$version}.{$extension}",
        ];
    }
}
