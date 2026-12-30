<?php

namespace bdk\Test\HttpMessage\Utility;

use bdk\HttpMessage\Stream;
use bdk\HttpMessage\Utility\BodyParser;
use bdk\HttpMessage\Utility\ContentType;
use bdk\PhpUnitPolyfill\ExpectExceptionTrait;
use bdk\Test\HttpMessage\TestCase;

/**
 * @covers \bdk\HttpMessage\Utility\BodyParser
 */
class BodyParserTest extends TestCase
{
    use ExpectExceptionTrait;

    /**
     * @param string       $contentType Request content type
     * @param string       $body        Request body
     * @param array|object $expect      Expected parsed body
     *
     * @dataProvider parsedBodyProvider
     */
    public function testParse($contentType, $body, $expect)
    {
        $bodyParser = new BodyParser();
        foreach (['string', 'stream'] as $bodyAs) {
            $str = $bodyAs === 'stream'
                ? new Stream($body)
                : $body;
            $parsedBody = $bodyParser->parse($contentType, $str);
            $expectTmp = $expect;
            if (\is_object($expect) && \is_object($parsedBody)) {
                $expectTmp = (array) $expect;
                $parsedBody = (array) $parsedBody;
            }
            $this->assertSame($expectTmp, $parsedBody);
        }
    }

    public function testParseNotFound()
    {
        $bodyParser = new BodyParser();
        $parsed = $bodyParser->parse('application/notfound', '{}');
        $this->assertSame(null, $parsed);
    }

    public function testParseException()
    {
        $bodyParser = new BodyParser();
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('bdk\HttpMessage\Utility\BodyParser::parse: String must be a string or Stringable. array provided.');
        $bodyParser->parse(ContentType::JSON, array());
    }
}
