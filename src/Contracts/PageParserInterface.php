<?php

namespace CoderDen\PageParser\Contracts;

use Symfony\Component\DomCrawler\Crawler;
use Psr\Http\Message\ResponseInterface;

interface PageParserInterface
{
    /**
     * Load page from URL
     */
    public function loadPage(string $url, array $options = []): self;
    
    /**
     * Load HTML content directly
     */
    public function loadHtml(string $html, ?string $baseUrl = null): self;
    
    /**
     * Filter elements by XPath
     */
    public function filterXPath(string $xpath): Crawler;
    
    /**
     * Filter elements by CSS selector
     */
    public function filter(string $selector): Crawler;
    
    /**
     * Extract data by XPath
     */
    public function extractByXPath(string $xpath, array $attributes = []): array;
    
    /**
     * Extract data by CSS selector
     */
    public function extractByCss(string $selector, array $attributes = []): array;
    
    /**
     * Extract links by XPath
     */
    public function extractLinksByXPath(string $xpath, bool $resolveAbsolute = true): array;
    
    /**
     * Extract images by XPath
     */
    public function extractImagesByXPath(string $xpath, bool $resolveAbsolute = true): array;
    
    /**
     * Get page text
     */
    public function getText(?string $selector = null): string;
    
    /**
     * Get HTML content
     */
    public function getHtml(?string $selector = null): string;
    
    /**
     * Get attribute value
     */
    public function getAttribute(string $selector, string $attribute): ?string;
    
    /**
     * Check if element exists
     */
    public function exists(string $selector): bool;
    
    /**
     * Count elements
     */
    public function count(string $selector): int;
    
    /**
     * Get all links on page
     */
    public function getAllLinks(bool $unique = true): array;
    
    /**
     * Get all images on page
     */
    public function getAllImages(): array;
    
    /**
     * Search by regex in text
     */
    public function searchByRegex(string $pattern, int $flags = 0): array;
    
    /**
     * Get meta tags
     */
    public function getMetaTags(): array;
    
    /**
     * Get page title
     */
    public function getTitle(): ?string;
    
    /**
     * Get canonical URL
     */
    public function getCanonicalUrl(): ?string;
    
    /**
     * Get page charset
     */
    public function getCharset(): ?string;
    
    /**
     * Set HTTP client options
     */
    public function setOptions(array $options): self;
    
    /**
     * Get last response
     */
    public function getLastResponse(): ?ResponseInterface;
    
    /**
     * Get status code
     */
    public function getStatusCode(): ?int;
    
    /**
     * Get response headers
     */
    public function getResponseHeaders(): array;
}