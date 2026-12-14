<?php

namespace n2n\web\ui\view;

use n2n\core\config\WebConfig;
use n2n\core\container\N2nContext;
use n2n\core\module\Module;
use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;
use PHPUnit\Framework\TestCase;

class ViewTest extends TestCase {

	private function createView(bool $viewContentSecurityPolicyEnabled): View {
		$n2nContext = $this->createMock(N2nContext::class);
		$n2nContext->method('lookup')->with(WebConfig::class)
				->willReturn(new WebConfig(viewContentSecurityPolicyEnabled: $viewContentSecurityPolicyEnabled));

		return new class('script.php', 'view', $this->createMock(Module::class), $n2nContext) extends View {
			public function isInitialized() {
				return true;
			}

			public function getContentType() {
				return 'application/json';
			}
		};
	}

	function testStrictContentSecurityPolicyIfEnabled() {
		$csp = null;
		$response = $this->createMock(Response::class);
		$response->expects($this->once())->method('setContentSecurityPolicy')
				->willReturnCallback(function (?ContentSecurityPolicy $c) use (&$csp) {
					$csp = $c;
				});

		$this->createView(true)->prepareForResponse($response);

		$this->assertEquals(ContentSecurityPolicy::createStrict()->toHeaderStr(), $csp->toHeaderStr());
	}

	function testNoContentSecurityPolicyIfDisabled() {
		$response = $this->createMock(Response::class);
		$response->expects($this->never())->method('setContentSecurityPolicy');

		$this->createView(false)->prepareForResponse($response);
	}

	function testNosniff() {
		foreach ([true, false] as $enabled) {
			$headers = [];
			$response = $this->createMock(Response::class);
			$response->method('setHeader')->willReturnCallback(function (string $h) use (&$headers) {
				$headers[] = $h;
			});

			$this->createView($enabled)->prepareForResponse($response);

			$this->assertContains('X-Content-Type-Options: nosniff', $headers);
		}
	}
}
