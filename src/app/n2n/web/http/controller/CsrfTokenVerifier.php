<?php

namespace n2n\web\http\controller;

use n2n\web\http\HttpContext;
use n2n\web\dispatch\DispatchContext;
use n2n\web\http\Method;

class CsrfTokenVerifier {

	function __construct(public string $csrfTokenHeaderName) {

	}

	function test(HttpContext $httpContext): bool {
		if (in_array($httpContext->getRequest()->getMethod(), [Method::GET, Method::HEAD, Method::OPTIONS])) {
			return true;
		}

		$csrfToken = $httpContext->getSession()->getCsrfToken();
		return $csrfToken === null
				|| $csrfToken === $httpContext->getN2nContext()->lookup(DispatchContext::class)
						->getDispatchJob()?->getDispatchTarget()->csrfToken
				|| $csrfToken === $httpContext->getRequest()->getHeader($this->csrfTokenHeaderName);
	}
}