<?php

namespace app\services;

use DateTimeImmutable;

class NginxLogParser
{
    private const LINE_PATTERN = '/^(?<ip>\S+)\s+\S+\s+\S+\s+\[(?<time>[^\]]+)\]\s+"(?<method>\S+)\s+(?<url>\S+)\s+[^"]+"\s+\d{3}\s+\S+\s+"[^"]*"\s+"(?<userAgent>[^"]*)"$/';

    public function parseLine(string $line): ?array
    {
        $line = trim($line);
        if ($line === '' || !preg_match(self::LINE_PATTERN, $line, $matches)) {
            return null;
        }

        $requestedAt = DateTimeImmutable::createFromFormat('d/M/Y:H:i:s O', $matches['time']);
        if (!$requestedAt) {
            return null;
        }

        $userAgent = $matches['userAgent'];
        $client = $this->parseUserAgent($userAgent);

        return [
            'ip' => $matches['ip'],
            'requested_at' => $requestedAt->format('Y-m-d H:i:s'),
            'request_date' => $requestedAt->format('Y-m-d'),
            'url' => $matches['url'],
            'user_agent' => $userAgent,
            'os' => $client['os'],
            'architecture' => $client['architecture'],
            'browser' => $client['browser'],
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function parseUserAgent(string $userAgent): array
    {
        return [
            'os' => $this->detectOs($userAgent),
            'architecture' => $this->detectArchitecture($userAgent),
            'browser' => $this->detectBrowser($userAgent),
        ];
    }

    private function detectOs(string $userAgent): string
    {
        $checks = [
            'Windows' => '/Windows NT/i',
            'Android' => '/Android/i',
            'iOS' => '/iPhone|iPad|iPod/i',
            'macOS' => '/Mac OS X|Macintosh/i',
            'Linux' => '/Linux|X11/i',
        ];

        foreach ($checks as $name => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }

    private function detectArchitecture(string $userAgent): string
    {
        if (preg_match('/x86_64|Win64|WOW64|amd64|x64/i', $userAgent)) {
            return 'x64';
        }

        if (preg_match('/i[3-6]86|x86/i', $userAgent)) {
            return 'x86';
        }

        return 'Unknown';
    }

    private function detectBrowser(string $userAgent): string
    {
        $checks = [
            'Googlebot' => '/Googlebot/i',
            'YandexBot' => '/YandexBot|YandexImages/i',
            'Bot' => '/bot|crawler|spider/i',
            'Edge' => '/Edg\//i',
            'Opera' => '/OPR\/|Opera/i',
            'Firefox' => '/Firefox\//i',
            'Chrome' => '/Chrome\/|CriOS\//i',
            'Safari' => '/Safari\//i',
            'Internet Explorer' => '/MSIE |Trident\//i',
        ];

        foreach ($checks as $name => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }
}
