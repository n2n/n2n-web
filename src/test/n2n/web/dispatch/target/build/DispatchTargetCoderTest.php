<?php

namespace n2n\web\dispatch\target\build;

use PHPUnit\Framework\TestCase;
use n2n\util\crypt\Cipher;
use n2n\util\crypt\EncryptionDescriptor;

class DispatchTargetCoderTest extends TestCase {

	function testCipherIsCreatedLazilyAndOnce() {
		$cipherFactory = $this->createMock(CipherFactory::class);
		$cipherFactory->expects($this->once())->method('createCipher')
				->willReturn(new Cipher(new EncryptionDescriptor(EncryptionDescriptor::ALGORITHM_AES_256_CTR)));

		$coder = new DispatchTargetCoder($cipherFactory);

		$code = $coder->encode(['k' => 'v']);
		$this->assertSame(['k' => 'v'], $coder->decode($code));
	}

	function testCipherIsNotCreatedWithoutEncodeOrDecode() {
		$cipherFactory = $this->createMock(CipherFactory::class);
		$cipherFactory->expects($this->never())->method('createCipher');

		new DispatchTargetCoder($cipherFactory);
	}

	function testNullCipherFactoryDisablesEncryption() {
		$coder = new DispatchTargetCoder(null);
		$code = $coder->encode(['k' => 'v']);

		$this->assertSame(['k' => 'v'], json_decode(gzuncompress(base64_decode($code)), true));
		$this->assertSame(['k' => 'v'], $coder->decode($code));
	}
}
