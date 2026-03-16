<?php

declare(strict_types=1);

namespace OptifyStudio\ApkDownloader\Support;

use OptifyStudio\ApkDownloader\Exception\DownloaderException;

class HttpClient
{
    /**
     * @param list<string> $defaultHeaders
     */
    public function __construct(
        private array $defaultHeaders = [
            "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
            "Accept: */*",
            "Accept-Language: en-US,en;q=0.9",
            "Connection: keep-alive",
        ]
    ) {
    }

    /**
     * @param list<string> $headers
     */
    public function get(string $url, array $headers = []): string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => $this->mergeHeaders($headers),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 60,
        ]);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            $message = curl_error($ch);
            curl_close($ch);
            throw new DownloaderException("cURL error: {$message}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status >= 400 || $response === false) {
            throw new DownloaderException("HTTP request failed with status code: {$status}");
        }

        return $response;
    }

    /**
     * @param list<string> $headers
     */
    public function downloadToFile(
        string $url,
        string $filePath,
        array $headers = [],
        ?string $cookieFile = null
    ): void {
        $handle = fopen($filePath, "wb");
        if ($handle === false) {
            throw new DownloaderException("Unable to open file for writing: {$filePath}");
        }

        $ch = curl_init();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_FILE => $handle,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => $this->mergeHeaders($headers),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 0,
        ];

        if ($cookieFile !== null) {
            $options[CURLOPT_COOKIEJAR] = $cookieFile;
            $options[CURLOPT_COOKIEFILE] = $cookieFile;
        }

        curl_setopt_array($ch, $options);
        $success = curl_exec($ch);

        if (curl_errno($ch)) {
            $message = curl_error($ch);
            curl_close($ch);
            fclose($handle);
            throw new DownloaderException("Download error: {$message}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($handle);

        if ($success === false || $status >= 400) {
            throw new DownloaderException("Download failed with HTTP status: {$status}");
        }
    }

    /**
     * @param list<string> $headers
     * @return list<string>
     */
    private function mergeHeaders(array $headers): array
    {
        return array_values(array_merge($this->defaultHeaders, $headers));
    }
}
