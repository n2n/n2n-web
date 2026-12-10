<?php

namespace n2n\web\dispatch\target\build;

use n2n\util\crypt\Cipher;
use n2n\util\crypt\EncryptionDescriptor;
use n2n\core\VarStore;
use n2n\core\N2N;
use n2n\util\io\IoUtils;

/**
 * Creates a {@see Cipher} whose key and iv are stored in the {@see VarStore}. They are generated on first use.
 */
class VarStoreCipherFactory implements CipherFactory {

	const CRYPT_FOLDER = 'crypt';
	const CRYPT_KEY_FILE_SUFFIX = '.key';
	const CRYPT_IV_FILE_SUFFIX = '.iv';

	function __construct(private string $algorithm, private VarStore $varStore) {
	}

	function createCipher(): Cipher {
		$encryptionDescriptor = new EncryptionDescriptor($this->algorithm);

		$filePathKey = $this->varStore->requestFileFsPath(VarStore::CATEGORY_SRV, N2N::NS,
				self::CRYPT_FOLDER, $this->algorithm . self::CRYPT_KEY_FILE_SUFFIX, true,
				true, shared: true);
		$filePathIv = $this->varStore->requestFileFsPath(VarStore::CATEGORY_SRV, N2N::NS,
				self::CRYPT_FOLDER, $this->algorithm . self::CRYPT_IV_FILE_SUFFIX, true,
				true, shared: true);

		$key = IoUtils::getContents($filePathKey);
		$iv = IoUtils::getContents($filePathIv);
		if ((strlen($key) != $encryptionDescriptor->getKeySize())
				|| (strlen($iv) != $encryptionDescriptor->getIvSize())) {
			$key = $encryptionDescriptor->generateKey();
			$iv = $encryptionDescriptor->generateIv();
			IoUtils::putContentsSafe($filePathKey, $key);
			IoUtils::putContentsSafe($filePathIv, $iv);
		}

		return new Cipher($encryptionDescriptor, $key, $iv);
	}
}
