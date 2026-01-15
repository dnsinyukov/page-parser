<?php

namespace CoderDen\PageParser;

use Symfony\Component\DomCrawler\Crawler;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;

class PageParser implements Contracts\PageParserInterface
{
    private Client $httpClient;
    private ?Crawler $crawler = null;
    private array $options = [];
    private ?ResponseInterface $lastResponse = null;

    public function __construct(array $config = [])
    {
        $defaultConfig = [
            'timeout' => 30,
            'connect_timeout' => 10,
            'verify' => false,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language' => 'ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
                'Accept-Encoding' => 'gzip, deflate, br',
            ],
        ];

        $this->httpClient = new Client(array_merge($defaultConfig, $config));
        $this->options = array_merge($defaultConfig, $config);
    }

    /**
     * Load page from URL
     */
    public function loadPage(string $url, array $options = []): self
    {
        try {
            $this->lastResponse = $this->httpClient->request(
                'GET',
                $url,
                array_merge($this->options, $options)
            );

            $html = (string) $this->lastResponse->getBody();
            $this->crawler = new Crawler($html, $url);

            return $this;
        } catch (RequestException $e) {
            throw new \RuntimeException(
                sprintf('Failed to load page %s: %s', $url, $e->getMessage()),
                0,
                $e
            );
        }
    }

    /**
     * Load HTML content directly
     */
    public function loadHtml(string $html, ?string $baseUrl = null): self
    {
        $this->crawler = new Crawler($html, $baseUrl);
        return $this;
    }

    /**
     * Filter elements by XPath
     */
    public function filterXPath(string $xpath): Crawler
    {
        $this->ensureCrawler();
        return $this->crawler->filterXPath($xpath);
    }

    /**
     * Filter elements by CSS selector
     */
    public function filter(string $selector): Crawler
    {
        $this->ensureCrawler();
        return $this->crawler->filter($selector);
    }

    /**
     * Extract data by XPath
     */
    public function extractByXPath(string $xpath, array $attributes = []): array
    {
        $this->ensureCrawler();
        
        if (empty($attributes)) {
            return $this->crawler->filterXPath($xpath)->extract(['_text']);
        }

        return $this->crawler->filterXPath($xpath)->extract($attributes);
    }

    /**
     * Extract data by CSS selector
     */
    public function extractByCss(string $selector, array $attributes = []): array
    {
        $this->ensureCrawler();
        
        if (empty($attributes)) {
            $result = [];
            $this->crawler->filter($selector)->each(function (Crawler $node) use (&$result) {
                $result[] = $node->text();
            });
            return $result;
        }

        return $this->crawler->filter($selector)->extract($attributes);
    }

    /**
     * Extract links by XPath
     */
    public function extractLinksByXPath(string $xpath, bool $resolveAbsolute = true): array
    {
        $links = $this->extractByXPath($xpath, ['href']);
        
        if ($resolveAbsolute) {
            return array_map([$this, 'resolveAbsoluteUrl'], $links);
        }
        
        return $links;
    }

    /**
     * Extract images by XPath
     */
    public function extractImagesByXPath(string $xpath, bool $resolveAbsolute = true): array
    {
        $images = $this->extractByXPath($xpath, ['src', 'alt']);
        
        if ($resolveAbsolute) {
            foreach ($images as &$image) {
                if (isset($image['src'])) {
                    $image['src'] = $this->resolveAbsoluteUrl($image['src']);
                }
            }
        }
        
        return $images;
    }

    /**
     * Get page text
     */
    public function getText(?string $selector = null): string
    {
        $this->ensureCrawler();
        
        if ($selector) {
            return $this->crawler->filter($selector)->text();
        }
        
        return $this->crawler->text();
    }

    /**
     * Get HTML content
     */
    public function getHtml(?string $selector = null): string
    {
        $this->ensureCrawler();
        
        if ($selector) {
            return $this->crawler->filter($selector)->html();
        }
        
        return $this->crawler->html();
    }

    /**
     * Get attribute value
     */
    public function getAttribute(string $selector, string $attribute): ?string
    {
        $this->ensureCrawler();
        
        $node = $this->crawler->filter($selector)->first();
        
        if ($node->count() === 0) {
            return null;
        }
        
        return $node->attr($attribute);
    }

    /**
     * Check if element exists
     */
    public function exists(string $selector): bool
    {
        $this->ensureCrawler();
        return $this->crawler->filter($selector)->count() > 0;
    }

    /**
     * Count elements
     */
    public function count(string $selector): int
    {
        $this->ensureCrawler();
        return $this->crawler->filter($selector)->count();
    }

    /**
     * Get all links on page
     */
    public function getAllLinks(bool $unique = true): array
    {
        $links = $this->extractLinksByXPath('//a[@href]');
        
        if ($unique) {
            $links = array_values(array_unique($links));
        }
        
        return $links;
    }

    /**
     * Get all images on page
     */
    public function getAllImages(): array
    {
        return $this->extractImagesByXPath('//img[@src]');
    }

    /**
     * Search by regex in text
     */
    public function searchByRegex(string $pattern, int $flags = 0): array
    {
        $html = $this->getHtml();
        preg_match_all($pattern, $html, $matches, $flags);
        
        return $matches;
    }

    /**
     * Get meta tags
     */
    public function getMetaTags(): array
    {
        $metaTags = [];
        
        $this->crawler->filter('meta')->each(function (Crawler $node) use (&$metaTags) {
            $name = $node->attr('name') ?? $node->attr('property') ?? $node->attr('charset');
            $content = $node->attr('content') ?? $node->attr('charset');
            
            if ($name) {
                $metaTags[$name] = $content;
            }
        });
        
        return $metaTags;
    }

    /**
     * Get page title
     */
    public function getTitle(): ?string
    {
        $titleNode = $this->crawler->filter('title');
        
        if ($titleNode->count() > 0) {
            return $titleNode->text();
        }
        
        return $this->getAttribute('meta[property="og:title"]', 'content')
            ?? $this->getAttribute('meta[name="twitter:title"]', 'content');
    }

    /**
     * Get canonical URL
     */
    public function getCanonicalUrl(): ?string
    {
        return $this->getAttribute('link[rel="canonical"]', 'href')
            ?? $this->getAttribute('meta[property="og:url"]', 'content');
    }

    /**
     * Get page charset
     */
    public function getCharset(): ?string
    {
        $charset = $this->getAttribute('meta[charset]', 'charset');
        
        if (!$charset) {
            $contentType = $this->getAttribute('meta[http-equiv="Content-Type"]', 'content');
            if ($contentType && preg_match('/charset=([^;]+)/i', $contentType, $matches)) {
                $charset = trim($matches[1]);
            }
        }
        
        return $charset ?: 'UTF-8';
    }

    /**
     * Set HTTP client options
     */
    public function setOptions(array $options): self
    {
        $this->options = array_merge($this->options, $options);
        return $this;
    }

    /**
     * Get last response
     */
    public function getLastResponse(): ?ResponseInterface
    {
        return $this->lastResponse;
    }

    /**
     * Get status code
     */
    public function getStatusCode(): ?int
    {
        return $this->lastResponse?->getStatusCode();
    }

    /**
     * Get response headers
     */
    public function getResponseHeaders(): array
    {
        if (!$this->lastResponse) {
            return [];
        }
        
        return $this->lastResponse->getHeaders();
    }

    /**
     * Convert relative URL to absolute
     */
    private function resolveAbsoluteUrl(string $url): string
    {
        if (empty($url) || $url === '#') {
            return $url;
        }
        
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        
        $baseUrl = $this->crawler->getUri();
        
        if (!$baseUrl) {
            return $url;
        }
        
        // Handle protocol-relative URLs
        if (str_starts_with($url, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME);
            return $scheme . ':' . $url;
        }
        
        if (str_starts_with($url, '/')) {
            $host = parse_url($baseUrl, PHP_URL_SCHEME) . '://' . parse_url($baseUrl, PHP_URL_HOST);
            return rtrim($host, '/') . $url;
        }
        
        if (str_starts_with($url, './')) {
            $basePath = dirname(parse_url($baseUrl, PHP_URL_PATH));
            return rtrim(dirname($baseUrl), '/') . '/' . substr($url, 2);
        }
        
        if (str_starts_with($url, '../')) {
            $path = parse_url($baseUrl, PHP_URL_PATH);
            while (str_starts_with($url, '../')) {
                $path = dirname($path);
                $url = substr($url, 3);
            }
            $host = parse_url($baseUrl, PHP_URL_SCHEME) . '://' . parse_url($baseUrl, PHP_URL_HOST);
            return $host . $path . '/' . $url;
        }
        
        // For relative URLs without slash
        $base = rtrim($baseUrl, '/');
        if (str_contains($baseUrl, '?')) {
            $base = strstr($baseUrl, '?', true);
        }
        
        return $base . '/' . $url;
    }

    /**
     * Ensure crawler is initialized
     */
    private function ensureCrawler(): void
    {
        if (!$this->crawler) {
            throw new \RuntimeException('No page loaded. Call loadPage() or loadHtml() first.');
        }
    }
}