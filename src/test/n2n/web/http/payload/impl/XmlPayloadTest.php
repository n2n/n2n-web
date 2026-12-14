<?php

namespace n2n\web\http\payload\impl;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class XmlPayloadTest extends TestCase {

	/**
	 * @return ContentSecurityPolicy[] policies set on the response
	 */
	private function prepare(XmlPayload $xmlPayload): array {
		$csps = [];
		$response = $this->createMock(Response::class);
		$response->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csps) {
					$csps[] = $c;
				});

		$xmlPayload->prepareForResponse($response);
		return $csps;
	}

	function testStrictContentSecurityPolicyByDefault() {
		$xmlPayload = new XmlPayload('<rss/>');

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(),
				$xmlPayload->getContentSecurityPolicy()->toHeaderStr());

		$csps = $this->prepare($xmlPayload);
		$this->assertCount(1, $csps);
		$this->assertSame($xmlPayload->getContentSecurityPolicy(), $csps[0]);
	}

	function testCustomContentSecurityPolicy() {
		$csp = ContentSecurityPolicy::parse('script-src \'self\'');
		$xmlPayload = (new XmlPayload('<rss/>'))->setContentSecurityPolicy($csp);

		$this->assertSame($csp, $xmlPayload->getContentSecurityPolicy());
		$this->assertSame([$csp], $this->prepare($xmlPayload));
	}

	function testNoContentSecurityPolicy() {
		$xmlPayload = (new XmlPayload('<rss/>'))->setContentSecurityPolicyDisabled(true);

		$this->assertTrue($xmlPayload->isContentSecurityPolicyDisabled());
		$this->assertEmpty($this->prepare($xmlPayload));
	}
}
