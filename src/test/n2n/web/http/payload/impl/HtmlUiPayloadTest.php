<?php

namespace n2n\web\http\payload\impl;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class HtmlUiPayloadTest extends TestCase {

	/**
	 * @return ContentSecurityPolicy[] policies set on the response
	 */
	private function prepare(HtmlUiPayload $htmlUiPayload): array {
		$csps = [];
		$response = $this->createMock(Response::class);
		$response->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csps) {
					$csps[] = $c;
				});

		$htmlUiPayload->prepareForResponse($response);
		return $csps;
	}

	function testStrictContentSecurityPolicyByDefault() {
		$htmlUiPayload = new HtmlUiPayload('<p>Hi</p>');

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(),
				$htmlUiPayload->getContentSecurityPolicy()->toHeaderStr());

		$csps = $this->prepare($htmlUiPayload);
		$this->assertCount(1, $csps);
		$this->assertSame($htmlUiPayload->getContentSecurityPolicy(), $csps[0]);
	}

	function testCustomContentSecurityPolicy() {
		$csp = ContentSecurityPolicy::parse('script-src \'self\'');
		$htmlUiPayload = (new HtmlUiPayload('<p>Hi</p>'))->setContentSecurityPolicy($csp);

		$this->assertSame($csp, $htmlUiPayload->getContentSecurityPolicy());
		$this->assertSame([$csp], $this->prepare($htmlUiPayload));
	}

	function testNoContentSecurityPolicy() {
		$htmlUiPayload = (new HtmlUiPayload('<p>Hi</p>'))->setContentSecurityPolicyDisabled(true);

		$this->assertTrue($htmlUiPayload->isContentSecurityPolicyDisabled());
		$this->assertEmpty($this->prepare($htmlUiPayload));
	}
}
