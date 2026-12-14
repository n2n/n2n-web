<?php

namespace n2n\web\http\payload;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\Response;

/**
 * A {@see BufferedPayload} which sets a content security policy on the response. By default it is a strict policy
 * ({@see ContentSecurityPolicy::createStrict()}), so the contents can not run scripts, load resources or submit
 * forms if opened directly in the browser. Use {@see self::setContentSecurityPolicy()} to send another policy or
 * {@see self::setContentSecurityPolicyDisabled()} to send none.
 *
 * Subclasses which override {@see self::prepareForResponse()} must call <code>parent::prepareForResponse()</code>
 * first.
 */
abstract class CspBufferedPayload extends BufferedPayload {

	private ContentSecurityPolicy $contentSecurityPolicy;
	private bool $contentSecurityPolicyDisabled = false;

	function __construct() {
	}

	/**
	 * @return ContentSecurityPolicy the policy which will be set on the response.
	 */
	public function getContentSecurityPolicy(): ContentSecurityPolicy {
		return $this->contentSecurityPolicy ??= ContentSecurityPolicy::createStrict();
	}

	/**
	 * @param ContentSecurityPolicy $contentSecurityPolicy the policy which will be set on the response. Use
	 * 		{@see self::setContentSecurityPolicyDisabled()} if no policy should be set.
	 * @return $this
	 */
	public function setContentSecurityPolicy(ContentSecurityPolicy $contentSecurityPolicy): static {
		$this->contentSecurityPolicy = $contentSecurityPolicy;
		return $this;
	}

	function setContentSecurityPolicyDisabled(bool $disabled): static {
		$this->contentSecurityPolicyDisabled = $disabled;
		return $this;
	}

	function isContentSecurityPolicyDisabled(): bool {
		return $this->contentSecurityPolicyDisabled;
	}

	/**
	 * Sets <code>X-Content-Type-Options: nosniff</code>, so browsers stick to the sent content type, and the content
	 * security policy on the response unless it is disabled.
	 */
	public function prepareForResponse(Response $response): void {
		$response->setHeader('X-Content-Type-Options: nosniff');
		if (!$this->isContentSecurityPolicyDisabled()) {
			$response->setContentSecurityPolicy($this->getContentSecurityPolicy());
		}
	}
}
