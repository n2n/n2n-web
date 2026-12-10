<?php

namespace n2n\web\dispatch\target\build;

use n2n\util\crypt\symmetric\SymmetricAlgorithm;
use n2n\core\VarStore;
use n2n\core\N2N;
use n2n\util\io\IoUtils;

/**
 * Creates a key which is stored in the {@see VarStore}. It is generated on first use (or if the stored key has an
 * invalid length) and shared across all requests.
 */
class VarStoreKeyFactory implements KeyFactory {

	const CRYPT_FOLDER = 'crypt';
	const KEY_FILE_PREFIX = 'dispatch-target-';
	const KEY_FILE_SUFFIX = '.key';

	function __construct(private SymmetricAlgorithm $algorithm, private VarStore $varStore) {
	}

	function createKey(): string {
		$keyLength = openssl_cipher_key_length($this->algorithm->value);

		$keyFsPath = $this->varStore->requestFileFsPath(VarStore::CATEGORY_SRV, N2N::NS, self::CRYPT_FOLDER,
				self::KEY_FILE_PREFIX . $this->algorithm->value . self::KEY_FILE_SUFFIX, true, true, shared: true);

		$key = IoUtils::getContents($keyFsPath);
		if (strlen($key) !== $keyLength) {
			$key = random_bytes($keyLength);
			IoUtils::putContentsSafe($keyFsPath, $key);
		}

		return $key;
	}
}
