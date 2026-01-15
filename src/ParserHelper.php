<?php

namespace CoderDen\PageParser;

class ParserHelper
{
    private static array $instances = [];
    
    /**
     * Get parser instance
     */
    public static function parser(string $name = 'default', array $config = []): PageParser
    {
        if (!isset(self::$instances[$name])) {
            self::$instances[$name] = new PageParser($config);
        }
        
        return self::$instances[$name];
    }
    
    /**
     * Quick load and parse URL
     */
    public static function parseUrl(string $url, array $options = []): PageParser
    {
        return self::parser()->loadPage($url, $options);
    }
    
    /**
     * Extract data by XPath (one-liner)
     */
    public static function extract(string $url, string $xpath, array $attributes = []): array
    {
        return self::parseUrl($url)->extractByXPath($xpath, $attributes);
    }
    
    /**
     * Extract links
     */
    public static function extractLinks(string $url, string $xpath = '//a[@href]'): array
    {
        return self::parseUrl($url)->extractLinksByXPath($xpath);
    }
    
    /**
     * Save data to file
     */
    public static function saveToFile(string $filepath, array $data, bool $append = false): bool
    {
        $mode = $append ? 'a' : 'w';
        $file = fopen($filepath, $mode);
        
        if (!$file) {
            return false;
        }
        
        foreach ($data as $line) {
            if (is_array($line)) {
                $line = implode("\t", $line);
            }
            fwrite($file, $line . PHP_EOL);
        }
        
        fclose($file);
        return true;
    }
    
    /**
     * Extract all links from multiple URLs
     */
    public static function extractLinksFromMultiple(array $urls, string $xpath = '//a[@href]'): array
    {
        $allLinks = [];
        
        foreach ($urls as $url) {
            try {
                $links = self::extractLinks($url, $xpath);
                $allLinks = array_merge($allLinks, $links);
            } catch (\Exception $e) {
                // Skip errors for individual URLs
                continue;
            }
        }
        
        return array_unique($allLinks);
    }
    
    /**
     * Check if URL returns valid response
     */
    public static function checkUrl(string $url, array $options = []): bool
    {
        try {
            $parser = self::parser();
            $parser->loadPage($url, $options);
            return $parser->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Get title from URL
     */
    public static function getTitle(string $url): ?string
    {
        try {
            return self::parseUrl($url)->getTitle();
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get meta description
     */
    public static function getMetaDescription(string $url): ?string
    {
        try {
            $parser = self::parseUrl($url);
            $metaTags = $parser->getMetaTags();
            
            return $metaTags['description'] 
                ?? $metaTags['og:description'] 
                ?? $metaTags['twitter:description'] 
                ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
}