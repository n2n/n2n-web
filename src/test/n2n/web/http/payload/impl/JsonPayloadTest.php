<?php

namespace n2n\web\http\payload\impl;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class JsonPayloadTest extends TestCase {

	function testStrictContentSecurityPolicy() {
		$csp = null;
		$response = $this->createMock(Response::class);
		$response->expects($this->once())->method('setHeader')->with('Content-Type: application/json');
		$response->expects($this->once())->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csp) {
					$csp = $c;
				});

		(new JsonPayload(['key' => 'value']))->prepareForResponse($response);

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(), $csp->toHeaderStr());
	}
}
