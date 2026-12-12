<?php

namespace n2n\web\http\csp;

use n2n\util\type\ArgUtils;
use n2n\web\http\Response;

class ContentSecurityPolicy {

	const HEADER_NAME = 'Content-Security-Policy';
	const POLICY_SEPARATOR = ';';

	private array $policies = [];

	function __construct(array $policies = []) {
		ArgUtils::valArray($policies, Policy::class);
		foreach ($policies as $policy) {
			$this->addPolicy($policy);
		}
	}

	/**
	 * @return Policy|null null if this policy has no such directive. Use {@see self::getOrCreatePolicy()} to add one.
	 */
	function getPolicy(PolicyDirective $directive): ?Policy {
		return $this->policies[$directive->value] ?? null;
	}

	/**
	 * Returns the policy of the passed directive and adds an empty one if there is none yet. Note that an empty source
	 * list (e.g. <code>script-src</code>) denies everything, so only use this method to add sources afterwards.
	 */
	function getOrCreatePolicy(PolicyDirective $directive): Policy {
		return $this->policies[$directive->value] ?? $this->policies[$directive->value] = new Policy($directive);
	}

	/**
	 * @return Policy[]
	 */
	function getPolicies(): array {
		return $this->policies;
	}

	function addPolicy(Policy $policy): static {
		$this->policies[$policy->getDirective()->value] = $policy;
		return $this;
	}

	function addSource(PolicyDirective $directive, PolicySource $policySource): static {
		$this->getOrCreatePolicy($directive)->addSource($policySource);
		return $this;
	}

	/**
	 * @return bool true if there are no policies. A policy without sources still counts (e.g. <code>sandbox</code> or
	 * 		<code>default-src 'none'</code>).
	 */
	function isEmpty(): bool {
		return empty($this->policies);
	}

	function append(ContentSecurityPolicy $contentSecurityPolicy): static {
		foreach ($contentSecurityPolicy->getPolicies() as $policy) {
			$this->getOrCreatePolicy($policy->getDirective())->appendSources($policy->getSources());
		}

		return $this;
	}

	function applyHeaders(Response $response): void {
		if ($this->isEmpty()) {
			return;
		}

		$existingHeaderValues = $response->getHeaderValues(self::HEADER_NAME);
		if (empty($existingHeaderValues)) {
			$response->setHeader($this->toHeaderStr());
			return;
		}

		$csp = null;
		foreach ($existingHeaderValues as $value) {
			$existingCsp = ContentSecurityPolicy::parse($value);

			if ($csp === null) {
				$csp = $existingCsp;
			} else {
				$csp->append($existingCsp);
			}
		}
		$csp->append($this);

		$response->removeHeader(self::HEADER_NAME);
		$response->setHeader($csp->toHeaderStr(), true);
	}

	function toHeaderStr(): string {
		return self::HEADER_NAME . ': ' . implode(self::POLICY_SEPARATOR . ' ', $this->getPolicies());
	}

	function copy(): ContentSecurityPolicy {
		return new ContentSecurityPolicy(array_map(fn (Policy $p) => $p->copy(), $this->getPolicies()));
	}

	/**
	 * Creates a policy which allows nothing: no resources, no scripts, no forms, no framing and a sandboxed
	 * document. Meant for responses which are not supposed to be rendered as html page (e.g. json, xml, csv).
	 *
	 * <code>default-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'; sandbox;
	 * require-trusted-types-for 'script'; trusted-types 'none'</code>
	 */
	static function createStrict(): ContentSecurityPolicy {
		$none = new PolicySource('\'none\'');

		return new ContentSecurityPolicy([
			new Policy(PolicyDirective::DEFAULT_SRC, [$none]),
			new Policy(PolicyDirective::BASE_URI, [$none]),
			new Policy(PolicyDirective::FORM_ACTION, [$none]),
			new Policy(PolicyDirective::FRAME_ANCESTORS, [$none]),
			new Policy(PolicyDirective::SANDBOX),
			new Policy(PolicyDirective::REQUIRE_TRUSTED_TYPES_FOR, [new PolicySource('\'script\'')]),
			new Policy(PolicyDirective::TRUSTED_TYPES, [$none]),
		]);
	}

	static function parse(string $str): ContentSecurityPolicy {
		$parts = preg_split('/\s*;\s*/', trim($str));

		return new ContentSecurityPolicy(array_map(fn ($p) => Policy::parse($p),
				array_filter($parts, fn ($p) => !empty($p))));
	}
}