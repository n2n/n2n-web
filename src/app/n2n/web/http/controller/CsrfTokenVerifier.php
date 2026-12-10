<?php

namespace n2n\web\http\controller;

use n2n\web\http\HttpContext;
use n2n\web\dispatch\DispatchContext;
use n2n\web\http\Method;

class CsrfTokenVerifier {

	function __construct(public string $csrfTokenHeaderName) {

	}

	function test(HttpContext $httpContext): bool {
		// Dispatches are also analyzed for GET requests (query params), so a request carrying a dispatch target
		// must always be verified, regardless of the http method.
		$dispatchJob = $httpContext->getN2nContext()->lookup(DispatchContext::class)->getDispatchJob();

		if ($dispatchJob === null
				&& in_array($httpContext->getRequest()->getMethod(), [Method::GET, Method::HEAD, Method::OPTIONS])) {
			return true;
		}

		$csrfToken = $httpContext->getSession()->getCsrfToken();
		if ($csrfToken === null) {
			return true;
		}

		return self::tokenEquals($csrfToken, $dispatchJob?->getDispatchTarget()->csrfToken)
				|| self::tokenEquals($csrfToken, $httpContext->getRequest()->getHeader($this->csrfTokenHeaderName));
	}

	private static function tokenEquals(string $expected, ?string $given): bool {
		return $given !== null && hash_equals($expected, $given);
	}
}
