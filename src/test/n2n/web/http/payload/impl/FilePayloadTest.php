<?php

namespace n2n\web\http\payload\impl;

use n2n\core\MimeTypeDetector;
use n2n\core\N2nVars;
use n2n\util\io\Downloadable;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class FilePayloadTest extends TestCase {

	private mixed $origMimeTypeDetector;

	protected function setUp(): void {
		$property = new \ReflectionProperty(N2nVars::class, 'mimeTypeDetector');
		$this->origMimeTypeDetector = $property->getValue();

		$mimeTypeDetector = $this->createMock(MimeTypeDetector::class);
		$mimeTypeDetector->method('getMimeTypeByExtension')->willReturnMap([
			['html', 'text/html'], ['svg', 'image/svg+xml'], ['png', 'image/png']]);
		$property->setValue(null, $mimeTypeDetector);
	}

	protected function tearDown(): void {
		(new \ReflectionProperty(N2nVars::class, 'mimeTypeDetector'))->setValue(null, $this->origMimeTypeDetector);
	}

	/**
	 * @return string[] headers set by {@see FilePayload::prepareForResponse()}
	 */
	private function prepare(FilePayload $filePayload): array {
		$headers = [];
		$response = $this->createMock(Response::class);
		$response->method('setHeader')->willReturnCallback(function (string $header) use (&$headers) {
			$headers[] = $header;
		});

		$filePayload->prepareForResponse($response);
		return $headers;
	}

	private function createDownloadable(string $name): Downloadable {
		$downloadable = $this->createMock(Downloadable::class);
		$downloadable->method('getName')->willReturn($name);
		$downloadable->method('getSize')->willReturn(42);
		$downloadable->method('getMimeType')->willReturn('application/octet-stream');
		return $downloadable;
	}

	/**
	 * @dataProvider fileNames
	 */
	function testInlineIsSandboxedAndNosniff(string $fileName, string $expectedContentType) {
		$headers = $this->prepare(new FilePayload($this->createDownloadable($fileName)));

		$this->assertContains('Content-Type: ' . $expectedContentType, $headers);
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		$this->assertContains('Content-Security-Policy: sandbox', $headers);
		$this->assertEmpty(array_filter($headers, fn ($h) => str_starts_with($h, 'Content-Disposition')));
	}

	static function fileNames(): array {
		return [
			'html' => ['upload.html', 'text/html'],
			'svg' => ['upload.svg', 'image/svg+xml'],
			'png' => ['image.png', 'image/png'],
			'unknown extension' => ['file', 'application/octet-stream'],
		];
	}

	function testAttachmentIsSandboxedAndNosniff() {
		$headers = $this->prepare(new FilePayload($this->createDownloadable('upload.html'), true, 'report.html'));

		$this->assertContains('Content-Disposition: attachment;filename="report.html"', $headers);
		$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		$this->assertContains('Content-Security-Policy: sandbox', $headers);
	}
}
