<?php
namespace n2n\web\http\nav;

use PHPUnit\Framework\TestCase;
use n2n\util\uri\Url;
use n2n\util\uri\Linkable;
use n2n\util\uri\UnavailableUrlException;

class UrlBuilderTest extends TestCase {

	function testRelativeUrlsAlwaysAllowed() {
		foreach (['/foo/bar', 'foo/bar', '?a=1', '#x', '//example.com/x'] as $str) {
			$this->assertSame($str, (string) UrlBuilder::buildUrl($str));
			$this->assertSame($str, (string) UrlBuilder::buildUrl($str, allowedSchemes: []));
		}
	}

	function testDefaultSchemesAllowed() {
		foreach (['http://example.com/a', 'https://example.com/a', 'HTTPS://example.com/a',
				'mailto:info%40example.com', 'tel:0441234567'] as $str) {
			$this->assertSame($str, (string) UrlBuilder::buildUrl($str));
		}
	}

	function testLenient() {
		$this->assertSame('mailto:a%40b.c', (string) UrlBuilder::buildUrl('mailto:a@b.c'));
		$this->assertSame('tel:%2B41%2044%20123', (string) UrlBuilder::buildUrl('tel:+41 44 123'));
		$this->assertSame('/files/a%20b.pdf', (string) UrlBuilder::buildUrl('/files/a b.pdf'));

		// browsers would ignore leading whitespace and tabs, Url does not detect a scheme and encodes it as path.
		$this->assertSame('%20javascript%3Aalert%281%29', (string) UrlBuilder::buildUrl(' javascript:alert(1)'));
		$this->assertSame('java_script%3Aalert%281%29', (string) UrlBuilder::buildUrl("java\tscript:alert(1)"));
	}

	function testDisallowedSchemes() {
		foreach (['javascript:alert(1)', 'javascript:alert%281%29', 'JaVaScRiPt:alert%281%29', 'javascript://example.com/%0aalert(1)',
				'vbscript:msgbox', 'data:text/html,<script>alert(1)</script>', 'ftp://example.com/a'] as $str) {
			try {
				UrlBuilder::buildUrl($str);
				$this->fail('Scheme should not be allowed: ' . $str);
			} catch (\InvalidArgumentException $e) {
				$this->assertStringContainsString('not allowed', $e->getMessage());
			}
		}
	}

	function testCustomSchemes() {
		$this->assertSame('ftp://example.com/a', (string) UrlBuilder::buildUrl('ftp://example.com/a',
				allowedSchemes: ['FTP']));

		$this->expectException(\InvalidArgumentException::class);
		UrlBuilder::buildUrl('https://example.com/a', allowedSchemes: ['ftp']);
	}

	function testNullDisablesCheck() {
		$this->assertSame('javascript:alert%281%29',
				(string) UrlBuilder::buildUrl('javascript:alert%281%29', allowedSchemes: null));
	}

	function testLinkableChecked() {
		$linkable = $this->createMock(Linkable::class);
		$linkable->method('toUrl')->willReturn(Url::create('javascript:alert%281%29'));

		$this->expectException(\InvalidArgumentException::class);
		UrlBuilder::buildUrl($linkable);
	}

	function testNull() {
		$this->expectException(UnavailableUrlException::class);
		UrlBuilder::buildUrl(null);
	}

	function testBuildUrlStr() {
		$this->assertSame('https://example.com/a', UrlBuilder::buildUrlStr('https://example.com/a'));

		$this->expectException(\InvalidArgumentException::class);
		UrlBuilder::buildUrlStr('javascript:alert%281%29');
	}
}
