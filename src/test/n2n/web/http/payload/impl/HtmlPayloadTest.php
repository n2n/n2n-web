<?php

namespace n2n\web\http\payload\impl;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class HtmlPayloadTest extends TestCase {

	/**
	 * @return ContentSecurityPolicy[] policies set on the response
	 */
	private function prepare(HtmlPayload $htmlPayload): array {
		$csps = [];
		$response = $this->createMock(Response::class);
		$response->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csps) {
					$csps[] = $c;
				});

		$htmlPayload->prepareForResponse($response);
		return $csps;
	}

	function testStrictContentSecurityPolicyByDefault() {
		$htmlPayload = new HtmlPayload('<p>Hi</p>');

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(),
				$htmlPayload->getContentSecurityPolicy()->toHeaderStr());

		$csps = $this->prepare($htmlPayload);
		$this->assertCount(1, $csps);
		$this->assertSame($htmlPayload->getContentSecurityPolicy(), $csps[0]);
	}

	function testCustomContentSecurityPolicy() {
		$csp = ContentSecurityPolicy::parse('script-src \'self\'');
		$htmlPayload = (new HtmlPayload('<p>Hi</p>'))->setContentSecurityPolicy($csp);

		$this->assertSame($csp, $htmlPayload->getContentSecurityPolicy());
		$this->assertSame([$csp], $this->prepare($htmlPayload));
	}

	function testNoContentSecurityPolicy() {
		$htmlPayload = (new HtmlPayload('<p>Hi</p>'))->setContentSecurityPolicyDisabled(true);

		$this->assertTrue($htmlPayload->isContentSecurityPolicyDisabled());
		$this->assertEmpty($this->prepare($htmlPayload));
	}

	function testNosniffEvenWithoutContentSecurityPolicy() {
		foreach ([new HtmlPayload('<p>Hi</p>'), (new HtmlPayload('<p>Hi</p>'))->setContentSecurityPolicyDisabled(true)] as $htmlPayload) {
			$headers = [];
			$response = $this->createMock(Response::class);
			$response->method('setHeader')->willReturnCallback(function (string $h) use (&$headers) {
				$headers[] = $h;
			});

			$htmlPayload->prepareForResponse($response);

			$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		}
	}

	function testNoSniffDisabled() {
		$htmlPayload = (new HtmlPayload('<p>Hi</p>'))->setNoSniffDisabled(true);
		$this->assertTrue($htmlPayload->isNoSniffDisabled());
		$this->assertFalse((new HtmlPayload('<p>Hi</p>'))->isNoSniffDisabled());

		$headers = [];
		$response = $this->createMock(Response::class);
		$response->method('setHeader')->willReturnCallback(function (string $h) use (&$headers) {
			$headers[] = $h;
		});
		$response->expects($this->once())->method('setContentSecurityPolicy');

		$htmlPayload->prepareForResponse($response);

		$this->assertNotContains('X-Content-Type-Options: nosniff', $headers);
	}
}
