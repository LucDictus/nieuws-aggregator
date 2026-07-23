<?php

namespace App\Service\Translation;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Thin client for a self-hosted LibreTranslate instance (free, no API key,
 * runs locally). Translation failures never throw — they return null so the
 * caller can fall back to the original text.
 */
class Translator
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(TRANSLATE_URL)%')]
        private readonly string $translateUrl = 'http://localhost:5000',
    ) {
    }

    /**
     * Translate a single text between two ISO 639-1 languages.
     * Returns null on empty input or any failure.
     */
    public function translate(string $text, string $from, string $to): ?string
    {
        $text = trim($text);
        if ('' === $text || $from === $to) {
            return null;
        }

        // LibreTranslate has a request size limit; keep payloads reasonable.
        if (mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 4000);
        }

        try {
            $response = $this->httpClient->request('POST', rtrim($this->translateUrl, '/').'/translate', [
                'timeout' => 20,
                'json' => [
                    'q' => $text,
                    'source' => $from,
                    'target' => $to,
                    'format' => 'text',
                ],
            ]);

            $data = $response->toArray(false);
            $translated = $data['translatedText'] ?? null;

            return \is_string($translated) && '' !== trim($translated) ? $translated : null;
        } catch (\Throwable $e) {
            $this->logger->warning('Translation failed', [
                'from' => $from,
                'to' => $to,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
