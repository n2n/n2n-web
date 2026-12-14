<?php

namespace n2n\web\http\payload;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;

/**
 * A {@see BufferedPayload} which sets a content security policy on the response. By default it is a strict policy
 * ({@see ContentSecurityPolicy::createStrict()}), so the contents can not run scripts, load resources or submit
 * forms if opened directly in the browser. Use {@see self::setContentSecurityPolicy()} to send another policy or none.
 *
 * Subclasses which override {@see self::prepareForResponse()} must call <code>parent::prepareForResponse()</code>
 * first.
 */
abstract class CspBufferedPayload extends BufferedPayload {

	private ?ContentSecurityPolicy $contentSecurityPolicy;

	function __construct() {
		$this->contentSecurityPolicy = ContentSecurityPolicy::createStrict();
	}

	/**
	 * @return ContentSecurityPolicy|null the policy which will be set on the response, null if none.
	 */
	public function getContentSecurityPolicy(): ?ContentSecurityPolicy {
		return $this->contentSecurityPolicy;
	}

	/**
	 * @param ContentSecurityPolicy|null $contentSecurityPolicy null if no content security policy should be set on the
	 * 		response.
	 * @return $this
	 */
	public function setContentSecurityPolicy(?ContentSecurityPolicy $contentSecurityPolicy): static {
		$this->contentSecurityPolicy = $contentSecurityPolicy;
		return $this;
	}

	/**
	 * Sets <code>X-Content-Type-Options: nosniff</code>, so browsers stick to the sent content type, and the content
	 * security policy on the response if there is one.
	 */
	public function prepareForResponse(Response $response): void {
		$response->setHeader('X-Content-Type-Options: nosniff');
		if ($this->contentSecurityPolicy !== null) {
			$response->setContentSecurityPolicy($this->contentSecurityPolicy);
		}
	}
}
