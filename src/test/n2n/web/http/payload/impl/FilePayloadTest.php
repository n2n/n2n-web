<?php

namespace n2n\web\http\payload\impl;

use n2n\util\io\Downloadable;
use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\csp\Policy;
use n2n\web\http\csp\PolicyDirective;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class FilePayloadTest extends TestCase {

	/**
	 * @return string[] headers set by {@see FilePayload::prepareForResponse()}, including the content security policy
	 */
	private function prepare(FilePayload $filePayload): array {
		$headers = [];
		$response = $this->createMock(Response::class);
		$response->method('setHeader')->willReturnCallback(function (string $header) use (&$headers) {
			$headers[] = $header;
		});
		$response->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $csp) use (&$headers) {
					$headers[] = $csp->toHeaderStr();
				});

		$filePayload->prepareForResponse($response);
		return $headers;
	}

	private function createDownloadable(string $name, string $mimeType): Downloadable {
		$downloadable = $this->createMock(Downloadable::class);
		$downloadable->method('getName')->willReturn($name);
		$downloadable->method('getSize')->willReturn(42);
		$downloadable->method('getMimeType')->willReturn($mimeType);
		return $downloadable;
	}

	/**
	 * @dataProvider fileNames
	 */
	function testInlineIsSandboxedAndNosniff(string $fileName, string $mimeType) {
		$headers = $this->prepare(new FilePayload($this->createDownloadable($fileName, $mimeType)));

		$this->assertContains('Content-Type: ' . $mimeType, $headers);
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		$this->assertContains('Content-Security-Policy: sandbox', $headers);
		$this->assertEmpty(array_filter($headers, fn ($h) => str_starts_with($h, 'Content-Disposition')));
	}

	static function fileNames(): array {
		return [
			'html' => ['upload.html', 'text/html'],
			'svg' => ['upload.svg', 'image/svg+xml'],
			'png' => ['image.png', 'image/png'],
			'html disguised as png' => ['image.png', 'text/html'],
			'unknown' => ['file', 'application/octet-stream'],
		];
	}

	function testAttachmentIsSandboxedAndNosniff() {
		$headers = $this->prepare(new FilePayload($this->createDownloadable('upload.html', 'text/html'), true, 'report.html'));

		$this->assertContains('Content-Disposition: attachment;filename="report.html"', $headers);
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		$this->assertContains('Content-Security-Policy: sandbox', $headers);
	}

	function testDefaultContentSecurityPolicy() {
		$filePayload = new FilePayload($this->createDownloadable('upload.html', 'text/html'));

		$this->assertEquals('Content-Security-Policy: sandbox', $filePayload->getContentSecurityPolicy()->toHeaderStr());
		$this->assertFalse($filePayload->isContentSecurityPolicyDisabled());
		$this->assertFalse($filePayload->isNoSniffDisabled());
	}

	function testCustomContentSecurityPolicy() {
		$filePayload = (new FilePayload($this->createDownloadable('doc.pdf', 'application/pdf')))
				->setContentSecurityPolicy(new ContentSecurityPolicy([new Policy(PolicyDirective::DEFAULT_SRC)]));
		$headers = $this->prepare($filePayload);

		$this->assertContains('Content-Security-Policy: default-src \'none\'', $headers);
		$this->assertNotContains('Content-Security-Policy: sandbox', $headers);
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
	}

	function testContentSecurityPolicyDisabled() {
		$filePayload = (new FilePayload($this->createDownloadable('doc.pdf', 'application/pdf')))
				->setContentSecurityPolicyDisabled(true);
		$headers = $this->prepare($filePayload);

		$this->assertTrue($filePayload->isContentSecurityPolicyDisabled());
		$this->assertEmpty(array_filter($headers, fn ($h) => str_starts_with($h, 'Content-Security-Policy')));
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
	}

	function testNoSniffDisabled() {
		$filePayload = (new FilePayload($this->createDownloadable('upload.html', 'text/html')))
				->setNoSniffDisabled(true);
		$headers = $this->prepare($filePayload);

		$this->assertTrue($filePayload->isNoSniffDisabled());
		$this->assertNotContains('X-Content-Type-Options: nosniff', $headers);
		$this->assertContains('Content-Security-Policy: sandbox', $headers);
		$this->assertContains('Content-Type: text/html', $headers);
	}

	function testMimeTypeDetectedByExtensionDisabledByDefault() {
		$filePayload = new FilePayload($this->createDownloadable('upload.html', 'text/plain'));
		$headers = $this->prepare($filePayload);

		$this->assertFalse($filePayload->isMimeTypeDetectedByExtension());
		$this->assertContains('Content-Type: text/plain', $headers);
	}

	function testMimeTypeDetectedByExtension() {
		$filePayload = (new FilePayload($this->createDownloadable('image.PNG', 'application/octet-stream')))
				->setMimeTypeDetectedByExtension(true);
		$headers = $this->prepare($filePayload);

		$this->assertTrue($filePayload->isMimeTypeDetectedByExtension());
		$this->assertContains('Content-Type: image/png', $headers);
	}

	/**
	 * @dataProvider fileNamesWithoutKnownExtension
	 */
	function testMimeTypeDetectedByExtensionFallback(string $fileName) {
		$filePayload = (new FilePayload($this->createDownloadable($fileName, 'application/pdf')))
				->setMimeTypeDetectedByExtension(true);
		$headers = $this->prepare($filePayload);

		$this->assertContains('Content-Type: application/pdf', $headers);
	}

	static function fileNamesWithoutKnownExtension(): array {
		return [
			'no extension' => ['file'],
			'unknown extension' => ['file.unknownext'],
		];
	}
}
