<?php

declare(strict_types=1);

namespace OptifyStudio\ApkDownloader;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use OptifyStudio\ApkDownloader\Exception\DownloaderException;
use OptifyStudio\ApkDownloader\Support\FileNameResolver;
use OptifyStudio\ApkDownloader\Support\HttpClient;

class ApkPure
{
    private string $baseUrl = "https://apkpure.net/";
    private string $downloadApiBaseUrl = "https://d.apkpure.net/b/";
    private string $cookieFile;

    public function __construct(private ?HttpClient $httpClient = null, ?string $cookieFile = null)
    {
        $this->httpClient ??= new HttpClient([
            "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
            "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
            "Accept-Language: en-US,en;q=0.9",
            "Connection: keep-alive",
        ]);
        $this->cookieFile = $cookieFile ?? __DIR__ . DIRECTORY_SEPARATOR . "apkpure_cookies.txt";
    }

    public function downloadByPackageName(
        string $packageName,
        string $fileName = "default",
        string $version = "latest",
        string $appExt = "xapk"
    ): string {
        $appExt = strtolower($appExt);

        if ($version === "latest") {
            $resolvedFileName = $fileName === "default"
                ? "{$packageName}.{$appExt}"
                : "{$fileName}.{$appExt}";

            $this->downloadLatest($packageName, $resolvedFileName, strtoupper($appExt));

            return $resolvedFileName;
        }

        $url = "{$this->baseUrl}{$packageName}/versions";
        $listElements = $this->listVersions($url);
        $element = $this->filterElement($listElements, $version, $appExt);
        $appInfo = $this->appInfo($element);

        $resolvedFileName = FileNameResolver::resolve(
            $fileName,
            $appInfo["app_fullname"],
            $appInfo["app_version"],
            $appExt
        );

        $this->downloadByVersionCode(
            $packageName,
            $appInfo["app_version_code"],
            $resolvedFileName,
            $appInfo["app_ext_type"]
        );

        return $resolvedFileName;
    }

    /**
     * @return list<DOMElement>
     */
    private function listVersions(string $url): array
    {
        $html = $this->httpClient->get($url);

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query("//a[contains(@class, 'ver_download_link')]");

        $elements = [];
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * @param list<DOMElement> $listElements
     */
    private function filterElement(array $listElements, string $version, string $extension): DOMElement
    {
        foreach ($listElements as $element) {
            $xpath = new DOMXPath($element->ownerDocument);
            $appVersion = $element->getAttribute("data-dt-version");
            $appExt = strtolower($this->getNextElementTextByClass($xpath, $element, "ver-item-t"));

            if ($version === "latest" && $appExt === $extension) {
                return $element;
            }

            if ($appVersion === $version && $appExt === $extension) {
                return $element;
            }
        }

        throw new DownloaderException("Not found! version: {$version} | app_extension: {$extension}");
    }

    private function getNextElementTextByClass(DOMXPath $xpath, DOMNode $contextNode, string $className): string
    {
        $query = ".//*[contains(concat(' ', normalize-space(@class), ' '), ' {$className} ')]";
        $result = $xpath->query($query, $contextNode);

        if ($result !== false && $result->length > 0) {
            return trim($result->item(0)?->textContent ?? "");
        }

        return "";
    }

    /**
     * @return array{
     *   app_name:string,
     *   app_fullname:string,
     *   app_version:string,
     *   app_version_code:string,
     *   has_variant:bool,
     *   app_ext_type:string,
     *   app_ext:string,
     *   app_total_size:int
     * }
     */
    private function appInfo(DOMElement $element): array
    {
        $xpath = new DOMXPath($element->ownerDocument);
        $appNameRaw = $this->getNextElementTextByClass($xpath, $element, "ver-item-n");
        $appNameParts = preg_split('/\s+/', $appNameRaw);
        $appName = $appNameParts[0] ?? "app";

        $appVersion = $element->getAttribute("data-dt-version");
        $appVersionCode = $element->getAttribute("data-dt-versioncode");
        $hasVariant = $element->getAttribute("data-dt-variant") !== "";
        $appExtType = strtoupper($this->getNextElementTextByClass($xpath, $element, "ver-item-t"));
        $appExt = strtolower($appExtType);
        $safeVersion = str_replace(".", "_", $appVersion);

        return [
            "app_name" => $appName,
            "app_fullname" => "{$appName} {$safeVersion}.{$appExt}",
            "app_version" => $appVersion,
            "app_version_code" => $appVersionCode,
            "has_variant" => $hasVariant,
            "app_ext_type" => $appExtType,
            "app_ext" => $appExt,
            "app_total_size" => (int) $element->getAttribute("data-dt-filesize"),
        ];
    }

    private function downloadByVersionCode(
        string $packageName,
        string $versionCode,
        string $fileName,
        string $appExtType = "XAPK"
    ): void {
        $downloadUrl = "{$this->downloadApiBaseUrl}{$appExtType}/{$packageName}?versionCode={$versionCode}";
        $this->httpClient->downloadToFile($downloadUrl, $fileName);
    }

    private function downloadLatest(string $packageName, string $fileName, string $appExtType): void
    {
        if (!in_array($appExtType, ["APK", "XAPK"], true)) {
            throw new DownloaderException("Unsupported app extension for latest download: {$appExtType}");
        }

        $downloadUrl = "{$this->downloadApiBaseUrl}{$appExtType}/{$packageName}?version=latest";

        $this->httpClient->downloadToFile(
            $downloadUrl,
            $fileName,
            ["Referer: https://apkpure.net/"],
            $this->cookieFile
        );
    }
}
