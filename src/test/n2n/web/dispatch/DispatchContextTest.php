<?php

namespace n2n\web\dispatch;

use PHPUnit\Framework\TestCase;
use n2n\core\VarStore;
use n2n\util\crypt\symmetric\SymmetricAlgorithm;
use n2n\web\dispatch\target\build\DispatchTargetCoder;
use n2n\web\dispatch\target\build\VarStoreKeyFactory;
use n2n\util\ex\err\ConfigurationError;

class DispatchContextTest extends TestCase {

	private function createDispatchTargetCoder(?string $algorithmName): DispatchTargetCoder {
		$method = new \ReflectionMethod(DispatchContext::class, 'createDispatchTargetCoder');
		return $method->invoke(null, $algorithmName, $this->createMock(VarStore::class));
	}

	function testNullAlgorithmDisablesEncryption() {
		$this->assertNull($this->createDispatchTargetCoder(null)->getKeyFactory());
	}

	function testGcmAlgorithm() {
		$coder = $this->createDispatchTargetCoder('aes-256-gcm');

		$this->assertInstanceOf(VarStoreKeyFactory::class, $coder->getKeyFactory());
		$this->assertSame(SymmetricAlgorithm::AES_256_GCM, $coder->getAlgorithm());
	}

	function testAlgorithmIsCaseInsensitive() {
		$this->assertSame(SymmetricAlgorithm::AES_128_GCM,
				$this->createDispatchTargetCoder('AES-128-GCM')->getAlgorithm());
	}

	function testUnsupportedAlgorithmIsRejected() {
		$this->expectException(ConfigurationError::class);
		$this->expectExceptionMessageMatches('/aes-256-ctr.*aes-256-gcm/');
		$this->createDispatchTargetCoder('aes-256-ctr');
	}
}
