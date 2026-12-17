<?php

namespace App\Services;

use InvalidArgumentException;

class TutorialEmbedNormalizer
{
    /**
     * Normalisasi tautan YouTube menjadi URL embed iframe aman + ekstrak Video ID & thumbnail.
     *
     * @return array{embed_url: string, provider: string, youtube_video_id: string, thumbnail_url: string}
     */
    public function normalizeYoutube(string $rawUrl): array
    {
        $url = trim($rawUrl);
        if ($url === '') {
            throw new InvalidArgumentException('Tautan YouTube tidak boleh kosong.');
        }

        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('Tautan YouTube harus diawali dengan https:// yang valid.');
        }

        $allowedHosts = [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'youtu.be',
            'www.youtu.be',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ];

        if (!in_array($host, $allowedHosts, true)) {
            throw new InvalidArgumentException('Video tutorial hanya mendukung tautan resmi dari YouTube (youtube.com atau youtu.be).');
        }

        $videoId = $this->extractYoutubeId($url, $parsed);
        if ($videoId === null) {
            throw new InvalidArgumentException('ID video YouTube tidak dikenali. Gunakan tautan seperti https://www.youtube.com/watch?v=... atau https://youtu.be/...');
        }

        return [
            'embed_url' => 'https://www.youtube.com/embed/' . $videoId . '?rel=0&modestbranding=1',
            'provider' => 'YouTube',
            'youtube_video_id' => $videoId,
            'thumbnail_url' => 'https://img.youtube.com/vi/' . $videoId . '/hqdefault.jpg',
        ];
    }

    /**
     * Normalisasi tautan PPT (Google Slides, Google Drive, Canva, OneDrive/PowerPoint Online, atau link HTTPS embed).
     *
     * @return array{embed_url: string, provider: string}
     */
    public function normalizePptEmbed(string $rawUrl): array
    {
        $url = trim($rawUrl);
        if ($url === '') {
            throw new InvalidArgumentException('Tautan embed PPT tidak boleh kosong.');
        }

        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = (string) ($parsed['path'] ?? '');

        $isLocalDev = in_array($host, ['localhost', '127.0.0.1'], true);
        if (!in_array($scheme, $isLocalDev ? ['http', 'https'] : ['https'], true) || $host === '') {
            throw new InvalidArgumentException('Tautan embed PPT wajib menggunakan protokol HTTPS yang valid.');
        }

        // Google Slides: /presentation/d/{ID}/...
        if (str_contains($host, 'docs.google.com') && preg_match('#/presentation/d/([A-Za-z0-9_-]+)#', $path, $m)) {
            return [
                'embed_url' => 'https://docs.google.com/presentation/d/' . $m[1] . '/embed?start=false&loop=false&delayms=3000',
                'provider' => 'Google Slides',
            ];
        }

        // Google Drive File: /file/d/{ID}/...
        if (str_contains($host, 'drive.google.com') && preg_match('#/file/d/([A-Za-z0-9_-]+)#', $path, $m)) {
            return [
                'embed_url' => 'https://drive.google.com/file/d/' . $m[1] . '/preview',
                'provider' => 'Google Drive',
            ];
        }

        // Canva Design: /design/{ID}/...
        if (str_contains($host, 'canva.com') && preg_match('#/design/([A-Za-z0-9_-]+)#', $path, $m)) {
            $base = 'https://www.canva.com/design/' . $m[1] . '/view?embed';
            return [
                'embed_url' => $base,
                'provider' => 'Canva',
            ];
        }

        // Microsoft OneDrive / SharePoint / Office Online Viewer
        if (str_contains($host, 'view.officeapps.live.com')) {
            return [
                'embed_url' => $url,
                'provider' => 'Microsoft Office Online',
            ];
        }

        if (str_contains($host, 'onedrive.live.com') || str_contains($host, 'sharepoint.com') || str_contains($host, '1drv.ms')) {
            return [
                'embed_url' => $url,
                'provider' => 'Microsoft OneDrive / SharePoint',
            ];
        }

        // Direct .pptx / .ppt HTTPS file -> wrap with Office Online Viewer so it opens inline inside the app
        if (preg_match('/\.(pptx|ppt)$/i', $path)) {
            return [
                'embed_url' => 'https://view.officeapps.live.com/op/embed.aspx?src=' . rawurlencode($url),
                'provider' => 'Office Online Viewer',
            ];
        }

        return [
            'embed_url' => $url,
            'provider' => 'Embed Presentasi',
        ];
    }

    private function extractYoutubeId(string $url, array $parsed): ?string
    {
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = trim((string) ($parsed['path'] ?? ''), '/');

        // youtu.be/{ID}
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $firstSegment = explode('/', $path)[0] ?? '';
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $firstSegment) ? $firstSegment : null;
        }

        // youtube.com/watch?v={ID}
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (!empty($query['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', (string) $query['v'])) {
                return (string) $query['v'];
            }
        }

        // youtube.com/embed/{ID}, /shorts/{ID}, /live/{ID}
        if (preg_match('#^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $m)) {
            return $m[1];
        }

        // Fallback regex
        if (preg_match('/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
