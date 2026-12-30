<?php

/**
 * @package   bdk/http-message
 * @author    Brad Kent <bkfake-github@yahoo.com>
 * @license   http://opensource.org/licenses/MIT MIT
 * @copyright 2024-2025 Brad Kent
 * @since     1.0
 */

namespace bdk\HttpMessage\Utility;

use bdk\HttpMessage\Utility\ContentType;
use bdk\HttpMessage\Utility\ParseStr;
use InvalidArgumentException;
use Stringable;

/**
 * Parse form, json, & xml
 *
 * May register user defined parsers
 *
 * @psalm-api
 */
class BodyParser
{
    /** @var array<string,callable> */
    protected $parsers = array();

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->registerMediaTypeParser(ContentType::FORM, static function ($input) {
            return ParseStr::parse($input);
        });
        $this->registerMediaTypeParser(ContentType::JSON, static function ($input) {
            $parsed = \json_decode($input, true);
            return \is_array($parsed)
                ? $parsed
                : null;
        });
        $this->registerMediaTypeParser(ContentType::XML_APP, [__CLASS__, 'parseXml']);
        $this->registerMediaTypeParser(ContentType::XML, [__CLASS__, 'parseXml']);
    }

    /**
     * Parse the given string/stream
     *
     * @param string            $contentType Content / mime-type
     * @param string|Stringable $string      String to parse
     *
     * @return mixed
     */
    public function parse(string $contentType, $string)
    {
        $isStringable = \is_object($string) && \method_exists($string, '__toString');
        $isCorrectType = \is_string($string) || $isStringable;
        if (!$isCorrectType) {
            throw new InvalidArgumentException(\sprintf(
                '%s: String must be a string or Stringable. %s provided.',
                __METHOD__,
                ParseStr::getDebugType($string)
            ));
        }

        $parser = $this->getParser($contentType);
        if ($parser === null) {
            return null;
        }

        $body = (string) $string;
        return $parser($body);
    }

    /**
     * Register media type parser.
     *
     * Define a custom body parser for a specific media type.
     *
     * Note: This method is not part of the PSR-7 standard.
     *
     * @param string   $contentType A HTTP media type (excluding content-type params).
     * @param callable $callable    A callable that returns parsed contents for media type.
     *
     * @return static
     */
    public function registerMediaTypeParser(string $contentType, callable $callable)
    {
        $this->parsers[$contentType] = $callable;
        return $this;
    }

    /**
     * Get parser for specified Content-Type
     *
     * @param string $contentType Content-Type header value
     *
     * @return callable|null
     */
    private function getParser(string $contentType): ?callable
    {
        $contentType = \preg_replace('/\s*[;,].*$/', '', $contentType);
        $contentType = \strtolower($contentType);
        if (isset($this->parsers[$contentType])) {
            return $this->parsers[$contentType];
        }
        // If not, look for a media type with a structured syntax suffix (RFC 6839)
        $parts = \explode('+', $contentType);
        if (\count($parts) >= 2) {
            $contentType = 'application/' . $parts[\count($parts) - 1];
        }
        if (isset($this->parsers[$contentType])) {
            return $this->parsers[$contentType];
        }
        return null;
    }

    /**
     * Parse XML
     *
     * @param string $input XML string
     *
     * @return \SimpleXMLElement|null
     */
    private static function parseXml($input)
    {
        $backupEntityLoader = self::disableXmlEntityLoader(true);
        $backupErrors = \libxml_use_internal_errors(true);

        $result = \simplexml_load_string($input);

        self::disableXmlEntityLoader($backupEntityLoader);
        \libxml_clear_errors();
        \libxml_use_internal_errors($backupErrors);

        return $result !== false
            ? $result
            : null;
    }

    /**
     * Disable/enable the ability to load external entities
     *
     * Wrapper for `libxml_disable_entity_loader` (which is deprecated in PHP 8)
     *
     * @param bool $disable Disable (`true`) or enable (`false`) libxml extensions
     *     (such as DOM, XMLWriter and XMLReader) to load external entities.
     *
     * @return bool previous value
     */
    private static function disableXmlEntityLoader(bool $disable): bool
    {
        return PHP_VERSION_ID < 80000
            ? \libxml_disable_entity_loader($disable)
            : true;
    }
}
