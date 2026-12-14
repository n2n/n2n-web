<?php

namespace n2n\web\http;

use n2n\web\http\csp\ContentSecurityPolicy;
use PHPUnit\Framework\TestCase;

class SimplePayloadTest extends TestCase {

	/**
	 * @return ContentSecurityPolicy[] policies set on the response
	 */
	private function prepare(SimplePayload $simplePayload): array {
		$csps = [];
		$response = $this->createMock(Response::class);
		$response->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csps) {
					$csps[] = $c;
				});

		$simplePayload->prepareForResponse($response);
		return $csps;
	}

	function testStrictContentSecurityPolicyByDefault() {
		$simplePayload = new SimplePayload('text/html', '<p>Hi</p>');

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(),
				$simplePayload->getContentSecurityPolicy()->toHeaderStr());

		$csps = $this->prepare($simplePayload);
		$this->assertCount(1, $csps);
		$this->assertSame($simplePayload->getContentSecurityPolicy(), $csps[0]);
	}

	function testCustomContentSecurityPolicy() {
		$csp = ContentSecurityPolicy::parse('script-src \'self\'');
		$simplePayload = (new SimplePayload('text/html', '<p>Hi</p>'))->setContentSecurityPolicy($csp);

		$this->assertSame($csp, $simplePayload->getContentSecurityPolicy());
		$this->assertSame([$csp], $this->prepare($simplePayload));
	}

	function testNoContentSecurityPolicy() {
		$simplePayload = (new SimplePayload('text/html', '<p>Hi</p>'))->setContentSecurityPolicyDisabled(true);

		$this->assertTrue($simplePayload->isContentSecurityPolicyDisabled());
		$this->assertEmpty($this->prepare($simplePayload));
	}
}
