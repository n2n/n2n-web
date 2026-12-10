<?php

namespace n2n\web\dispatch\target\build;

use PHPUnit\Framework\TestCase;
use n2n\util\crypt\symmetric\SymmetricAlgorithm;

class DispatchTargetCoderTest extends TestCase {

	const PROPS = ['c' => 'SomeDispatchable', 'ct' => 'csrf-token'];

	private function createKeyFactory(?string $key = null): KeyFactory {
		$keyFactory = $this->createMock(KeyFactory::class);
		$keyFactory->method('createKey')->willReturn($key ?? str_repeat('k', 32));
		return $keyFactory;
	}

	private function createCoder(?string $key = null): DispatchTargetCoder {
		return new DispatchTargetCoder($this->createKeyFactory($key));
	}

	/**
	 * Flips one bit in the given part (0: nonce, 1: tag, 2: ciphertext) of an encrypted code.
	 */
	private function tamper(string $code, int $partIndex): string {
		$parts = explode('.', $code);
		$raw = base64_decode($parts[$partIndex], true);
		$raw[0] = chr(ord($raw[0]) ^ 1);
		$parts[$partIndex] = base64_encode($raw);
		return implode('.', $parts);
	}

	function testRoundtrip() {
		$coder = $this->createCoder();

		$this->assertSame(self::PROPS, $coder->decode($coder->encode(self::PROPS)));
	}

	function testKeyIsCreatedLazilyAndOnce() {
		$keyFactory = $this->createMock(KeyFactory::class);
		$keyFactory->expects($this->once())->method('createKey')->willReturn(str_repeat('k', 32));

		$coder = new DispatchTargetCoder($keyFactory);
		$coder->decode($coder->encode(self::PROPS));
	}

	function testKeyIsNotCreatedWithoutEncodeOrDecode() {
		$keyFactory = $this->createMock(KeyFactory::class);
		$keyFactory->expects($this->never())->method('createKey');

		new DispatchTargetCoder($keyFactory);
	}

	function testCodeDoesNotRevealProps() {
		$code = $this->createCoder()->encode(self::PROPS);

		$this->assertStringNotContainsString('SomeDispatchable', $code);
		$this->assertStringNotContainsString('csrf-token', $code);
	}

	function testSamePropsGiveDifferentCodes() {
		$coder = $this->createCoder();

		$this->assertNotSame($coder->encode(self::PROPS), $coder->encode(self::PROPS));
	}

	/**
	 * @dataProvider tamperedPartIndexes
	 */
	function testTamperedCodeIsRejected(int $partIndex) {
		$coder = $this->createCoder();
		$code = $this->tamper($coder->encode(self::PROPS), $partIndex);

		$this->expectException(DispatchTargetDecodingException::class);
		$coder->decode($code);
	}

	static function tamperedPartIndexes(): array {
		return ['nonce' => [0], 'tag' => [1], 'ciphertext' => [2]];
	}

	function testTruncatedTagIsRejected() {
		$coder = $this->createCoder();
		$parts = explode('.', $coder->encode(self::PROPS));
		$parts[1] = base64_encode(substr(base64_decode($parts[1], true), 0, 1));

		$this->expectException(DispatchTargetDecodingException::class);
		$coder->decode(implode('.', $parts));
	}

	function testCodeOfOtherKeyIsRejected() {
		$code = $this->createCoder(str_repeat('a', 32))->encode(self::PROPS);

		$this->expectException(DispatchTargetDecodingException::class);
		$this->createCoder(str_repeat('b', 32))->decode($code);
	}

	function testUnencryptedCodeIsRejectedIfEncryptionIsEnabled() {
		$code = (new DispatchTargetCoder())->encode(self::PROPS);

		$this->expectException(DispatchTargetDecodingException::class);
		$this->createCoder()->decode($code);
	}

	/**
	 * @dataProvider malformedCodes
	 */
	function testMalformedCodeIsRejected(string $code) {
		$this->expectException(DispatchTargetDecodingException::class);
		$this->createCoder()->decode($code);
	}

	static function malformedCodes(): array {
		return ['empty' => [''], 'garbage' => ['garbage'], 'two parts' => ['a.b'], 'four parts' => ['a.b.c.d'],
				'invalid base64' => ['!!.!!.!!']];
	}

	function testOtherAlgorithm() {
		$coder = new DispatchTargetCoder($this->createKeyFactory(str_repeat('k', 16)), SymmetricAlgorithm::AES_128_GCM);

		$this->assertSame(self::PROPS, $coder->decode($coder->encode(self::PROPS)));
	}

	function testNullKeyFactoryDisablesEncryption() {
		$coder = new DispatchTargetCoder(null);
		$code = $coder->encode(self::PROPS);

		$this->assertSame(self::PROPS, json_decode(gzuncompress(base64_decode($code)), true));
		$this->assertSame(self::PROPS, $coder->decode($code));
	}

	function testNonArrayPayloadIsRejected() {
		$this->expectException(DispatchTargetDecodingException::class);
		(new DispatchTargetCoder(null))->decode(base64_encode(gzcompress('"string"')));
	}
}
