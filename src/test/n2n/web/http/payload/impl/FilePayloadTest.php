<?php

namespace n2n\web\http\payload\impl;

use n2n\util\io\Downloadable;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class FilePayloadTest extends TestCase {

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
}
