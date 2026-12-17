<?php

namespace n2n\web\http\payload;

use n2n\web\http\csp\ContentSecurityPolicy;
use n2n\web\http\csp\Policy;
use n2n\web\http\csp\PolicyDirective;
use n2n\web\http\Response;

/**
 * A {@see ResourcePayload} which sets <code>X-Content-Type-Options: nosniff</code> and a content security policy on
 * the response. By default the policy is <code>sandbox</code>, so contents opened directly in the browser (e.g. an
 * uploaded html or svg file) can be displayed but can not run scripts on the own origin. Subresources like images,
 * stylesheets or scripts embedded by a page are not affected by these headers.
 *
 * Use {@see self::setContentSecurityPolicy()} to send another policy, {@see self::setContentSecurityPolicyDisabled()}
 * to send none and {@see self::setNoSniffDisabled()} to omit <code>X-Content-Type-Options: nosniff</code>.
 *
 * Subclasses which override {@see self::prepareForResponse()} must call <code>parent::prepareForResponse()</code>
 * first.
 */
abstract class CspResourcePayload extends ResourcePayload {

	private ContentSecurityPolicy $contentSecurityPolicy;
	private bool $contentSecurityPolicyDisabled = false;
	private bool $noSniffDisabled = false;

	/**
	 * @return ContentSecurityPolicy the policy which will be set on the response.
	 */
	public function getContentSecurityPolicy(): ContentSecurityPolicy {
		return $this->contentSecurityPolicy ??= new ContentSecurityPolicy([new Policy(PolicyDirective::SANDBOX)]);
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
	 * @param bool $disabled if true, <code>X-Content-Type-Options: nosniff</code> will not be set on the response.
	 * @return $this
	 */
	function setNoSniffDisabled(bool $disabled): static {
		$this->noSniffDisabled = $disabled;
		return $this;
	}

	function isNoSniffDisabled(): bool {
		return $this->noSniffDisabled;
	}

	/**
	 * Sets <code>X-Content-Type-Options: nosniff</code>, so browsers stick to the sent content type, and the content
	 * security policy on the response unless they are disabled.
	 */
	public function prepareForResponse(Response $response): void {
		if (!$this->isNoSniffDisabled()) {
			$response->setHeader('X-Content-Type-Options: nosniff');
		}

		if (!$this->isContentSecurityPolicyDisabled()) {
			$response->setContentSecurityPolicy($this->getContentSecurityPolicy());
		}
	}
}
