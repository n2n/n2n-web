<?php

namespace n2n\web\http\controller;

use PHPUnit\Framework\TestCase;
use n2n\web\http\HttpContext;
use n2n\web\http\Request;
use n2n\web\http\Session;
use n2n\web\http\Method;
use n2n\web\dispatch\DispatchContext;
use n2n\web\dispatch\map\DispatchJob;
use n2n\web\dispatch\target\DispatchTarget;
use n2n\core\container\N2nContext;

class CsrfTokenVerifierTest extends TestCase {

	const SESSION_TOKEN = 'session-token';
	const HEADER_NAME = 'X-CSRF-TOKEN';

	private function createHttpContext(int $method, ?string $headerToken = null,
			?DispatchJob $dispatchJob = null): HttpContext {
		$request = $this->createMock(Request::class);
		$request->method('getMethod')->willReturn($method);
		$request->method('getHeader')->willReturnCallback(
				fn (string $name) => $name === self::HEADER_NAME ? $headerToken : null);

		$session = $this->createMock(Session::class);
		$session->method('getCsrfToken')->willReturn(self::SESSION_TOKEN);

		$dispatchContext = $this->createMock(DispatchContext::class);
		$dispatchContext->method('getDispatchJob')->willReturn($dispatchJob);

		$n2nContext = $this->createMock(N2nContext::class);
		$n2nContext->method('lookup')->with(DispatchContext::class)->willReturn($dispatchContext);

		$httpContext = $this->createMock(HttpContext::class);
		$httpContext->method('getRequest')->willReturn($request);
		$httpContext->method('getSession')->willReturn($session);
		$httpContext->method('getN2nContext')->willReturn($n2nContext);

		return $httpContext;
	}

	private function createDispatchJob(?string $csrfToken): DispatchJob {
		$dispatchTarget = new DispatchTarget('SomeDispatchable');
		$dispatchTarget->csrfToken = $csrfToken;

		$dispatchJob = $this->createMock(DispatchJob::class);
		$dispatchJob->method('getDispatchTarget')->willReturn($dispatchTarget);
		return $dispatchJob;
	}

	private function verifier(): CsrfTokenVerifier {
		return new CsrfTokenVerifier(self::HEADER_NAME);
	}

	function testGetWithoutDispatchJobIsSettled() {
		$this->assertTrue($this->verifier()->test($this->createHttpContext(Method::GET)));
	}

	function testGetWithForeignDispatchTargetIsNotSettled() {
		$httpContext = $this->createHttpContext(Method::GET,
				dispatchJob: $this->createDispatchJob('attacker-token'));

		$this->assertFalse($this->verifier()->test($httpContext));
	}

	function testGetWithDispatchTargetWithoutTokenIsNotSettled() {
		$httpContext = $this->createHttpContext(Method::GET,
				dispatchJob: $this->createDispatchJob(null));

		$this->assertFalse($this->verifier()->test($httpContext));
	}

	function testGetWithValidDispatchTargetIsSettled() {
		$httpContext = $this->createHttpContext(Method::GET,
				dispatchJob: $this->createDispatchJob(self::SESSION_TOKEN));

		$this->assertTrue($this->verifier()->test($httpContext));
	}

	function testPostWithValidDispatchTargetIsSettled() {
		$httpContext = $this->createHttpContext(Method::POST,
				dispatchJob: $this->createDispatchJob(self::SESSION_TOKEN));

		$this->assertTrue($this->verifier()->test($httpContext));
	}

	function testPostWithoutTokenIsNotSettled() {
		$this->assertFalse($this->verifier()->test($this->createHttpContext(Method::POST)));
	}

	function testPostWithValidHeaderIsSettled() {
		$this->assertTrue($this->verifier()->test(
				$this->createHttpContext(Method::POST, headerToken: self::SESSION_TOKEN)));
	}

	function testPostWithInvalidHeaderIsNotSettled() {
		$this->assertFalse($this->verifier()->test(
				$this->createHttpContext(Method::POST, headerToken: 'wrong')));
	}
}
