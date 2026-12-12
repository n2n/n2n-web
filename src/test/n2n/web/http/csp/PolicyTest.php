<?php

namespace n2n\web\http\csp;

use PHPUnit\Framework\TestCase;

class PolicyTest extends TestCase {

	private static function source(string $value): PolicySource {
		return new PolicySource($value);
	}

	function testEmptySourceListGetsNone() {
		$policy = new Policy(PolicyDirective::SCRIPT_SRC);
		$this->assertTrue($policy->isEmpty());
		$this->assertEquals('script-src \'none\'', (string) $policy);
		$this->assertEquals('frame-ancestors \'none\'', (string) new Policy(PolicyDirective::FRAME_ANCESTORS));
	}

	/**
	 * @dataProvider nonSourceListDirectives
	 */
	function testEmptyNonSourceListStaysEmpty(PolicyDirective $directive) {
		$policy = new Policy($directive);

		$this->assertTrue($policy->isEmpty());
		$this->assertEquals($directive->value, (string) $policy);
	}

	static function nonSourceListDirectives(): array {
		return [
			'sandbox' => [PolicyDirective::SANDBOX],
			'upgrade-insecure-requests' => [PolicyDirective::UPGRADE_INSECURE_REQUESTS],
			'require-trusted-types-for' => [PolicyDirective::REQUIRE_TRUSTED_TYPES_FOR],
			'trusted-types' => [PolicyDirective::TRUSTED_TYPES],
		];
	}

	function testIsClearer() {
		$this->assertTrue(self::source('\'none\'')->isClearer());
		$this->assertTrue(self::source('\'NONE\'')->isClearer());
		$this->assertTrue(PolicySource::createKeyword(PolicySourceKeyword::NONE)->isClearer());
		$this->assertFalse(self::source('\'self\'')->isClearer());
		$this->assertFalse(self::source('none.example.com')->isClearer());
	}

	function testAddSourceRemovesClearer() {
		$policy = new Policy(PolicyDirective::SCRIPT_SRC);
		$policy->addSource(self::source('\'self\''));

		$this->assertEquals('script-src \'self\'', (string) $policy);
	}

	function testAddClearerRemovesOtherSources() {
		$policy = new Policy(PolicyDirective::SCRIPT_SRC, [self::source('\'self\''), self::source('https:')]);
		$policy->addSource(self::source('\'none\''));

		$this->assertTrue($policy->isEmpty());
		$this->assertSame([], $policy->getSources());
		$this->assertEquals('script-src \'none\'', (string) $policy);
	}

	function testNoneNeverStoredForSourceList() {
		$policy = Policy::parse('script-src \'none\'');

		$this->assertSame([], $policy->getSources());
		$this->assertEquals('script-src \'none\'', (string) $policy);
	}

	function testNoneIsNormalValueForTrustedTypes() {
		$policy = new Policy(PolicyDirective::TRUSTED_TYPES, [self::source('\'none\'')]);

		$this->assertFalse($policy->isEmpty());
		$this->assertEquals('trusted-types \'none\'', (string) $policy);
	}

	function testCspWithSourcelessPoliciesIsNotEmpty() {
		$this->assertTrue((new ContentSecurityPolicy())->isEmpty());
		$this->assertFalse(ContentSecurityPolicy::parse('default-src \'none\'')->isEmpty());
		$this->assertFalse(ContentSecurityPolicy::parse('sandbox')->isEmpty());
		$this->assertFalse(ContentSecurityPolicy::parse('upgrade-insecure-requests')->isEmpty());
	}

	function testParseNoneWithOtherSources() {
		$this->assertEquals('script-src \'self\'', (string) Policy::parse('script-src \'none\' \'self\''));
		$this->assertEquals('script-src \'none\'', (string) Policy::parse('script-src \'self\' \'none\''));
	}

	function testRemoveLastSourceDeniesEverything() {
		$self = self::source('\'self\'');
		$policy = new Policy(PolicyDirective::SCRIPT_SRC, [$self]);
		$policy->removeSource($self);

		$this->assertEquals('script-src \'none\'', (string) $policy);
	}

	function testAppendSourcesIsUnion() {
		$policy = new Policy(PolicyDirective::SCRIPT_SRC, [self::source('\'self\'')]);
		$policy->appendSources([self::source('\'none\'')]);
		$this->assertEquals('script-src \'self\'', (string) $policy);

		$policy = new Policy(PolicyDirective::SCRIPT_SRC);
		$policy->appendSources([self::source('\'self\'')]);
		$this->assertEquals('script-src \'self\'', (string) $policy);

		$policy = new Policy(PolicyDirective::SCRIPT_SRC);
		$policy->appendSources([self::source('\'none\'')]);
		$this->assertEquals('script-src \'none\'', (string) $policy);
	}

	function testCspAppendKeepsGrants() {
		$csp = ContentSecurityPolicy::parse('object-src \'self\'');
		$csp->append(ContentSecurityPolicy::parse('object-src \'none\'; img-src \'none\''));

		$this->assertEquals(ContentSecurityPolicy::HEADER_NAME . ': object-src \'self\'; img-src \'none\'',
				$csp->toHeaderStr());
	}

	function testGetOrCreatePolicyStartsWithNone() {
		$csp = new ContentSecurityPolicy();

		$this->assertEquals('script-src \'none\'', (string) $csp->getOrCreatePolicy(PolicyDirective::SCRIPT_SRC));

		$csp->addSource(PolicyDirective::SCRIPT_SRC, self::source('\'self\''));
		$this->assertEquals(ContentSecurityPolicy::HEADER_NAME . ': script-src \'self\'', $csp->toHeaderStr());
	}
}
