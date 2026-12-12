<?php

namespace n2n\web\http\csp;

use n2n\util\type\ArgUtils;

class Policy {

	/**
	 * @var PolicySource[] $sources
	 */
	private array $sources = [];

	/**
	 * @param PolicySource[] $policySources a policy of a source list directive ({@see PolicyDirective::isSourceList()})
	 * 		without sources denies everything and is written as <code>'none'</code>.
	 */
	function __construct(private PolicyDirective $directive, array $policySources = []) {
		ArgUtils::valArray($policySources, PolicySource::class);

		foreach ($policySources as $policySource) {
			$this->addSource($policySource);
		}
	}

	function getDirective(): PolicyDirective {
		return $this->directive;
	}

	/**
	 * @return bool true if there are no sources. For source list directives this means the policy denies everything.
	 */
	function isEmpty(): bool {
		return empty($this->sources);
	}

	/**
	 * For source list directives ({@see PolicyDirective::isSourceList()}) a clearer ({@see PolicySource::isClearer()},
	 * <code>'none'</code>) is never added but removes all current sources, so the policy denies everything. For other
	 * directives (e.g. <code>trusted-types 'none'</code>) it is added like any other value.
	 */
	function addSource(PolicySource $policySource): static {
		if ($policySource->isClearer() && $this->directive->isSourceList()) {
			$this->sources = [];
			return $this;
		}

		$this->sources[$policySource->getValue()] = $policySource;
		return $this;
	}

	/**
	 * Merges the passed sources into this policy (union, e.g. used by {@see ContentSecurityPolicy::append()}).
	 * Unlike {@see self::addSource()} a clearer of a source list directive is ignored, because the union with
	 * "nothing" changes nothing: the union of <code>'self'</code> and <code>'none'</code> is <code>'self'</code>.
	 *
	 * @param PolicySource[] $sources
	 * @return $this
	 */
	function appendSources(array $sources): static {
		ArgUtils::valArray($sources, PolicySource::class);

		foreach ($sources as $source) {
			if ($source->isClearer() && $this->directive->isSourceList()) {
				continue;
			}

			$this->addSource($source);
		}

		return $this;
	}

	/**
	 * @param PolicySource[] $sources
	 * @return $this
	 */
	function addSources(array $sources): static {
		ArgUtils::valArray($sources, PolicySource::class);

		foreach ($sources as $source) {
			$this->addSource($source);
		}

		return $this;
	}

	function getSources(): array {
		return $this->sources;
	}

	function removeSource(PolicySource $policySource): static {
		unset($this->sources[$policySource->getValue()]);
		return $this;
	}

	function copy(): Policy {
		return new Policy($this->directive, $this->sources);
	}

	const SEPARATOR = ' ';

	/**
	 * A source list directive without sources is written as <code>'none'</code> (e.g. <code>script-src 'none'</code>).
	 */
	function __toString(): string {
		if (empty($this->sources) && $this->directive->isSourceList()) {
			return $this->directive->value . self::SEPARATOR . '\'' . PolicySourceKeyword::NONE->value . '\'';
		}

		$generalInlineGranted = !empty(array_filter($this->sources, fn ($s) => $s->isGeneralInlineGrant()));

		if (!$generalInlineGranted) {
			$sources = $this->sources;
		} else {
			$sources = array_filter($this->sources, fn ($s) => !$s->isSpecificInlineGrant());
		}

		return implode(self::SEPARATOR, [$this->directive->value,
				...array_map(fn ($s) => $s->getValue(), array_values($sources))]);
	}

	/**
	 * @param string $str
	 * @return Policy
	 * @throws InvalidCspException
	 */
	static function parse(string $str): Policy {
		$parts = preg_split('/\s+/', trim($str));

		try {
			$directiveName = array_shift($parts);
			$directive = PolicyDirective::tryFrom($directiveName);

			if ($directive === null) {
				throw new InvalidCspException('Invalid content security directive: ' . $directiveName);
			}

			return new Policy($directive, array_map(fn($s) => new PolicySource($s), $parts));
		} catch (InvalidCspException $e) {
			throw new InvalidCspException('Invalid content security policy: ' . $str, previous: $e);
		}
	}
}