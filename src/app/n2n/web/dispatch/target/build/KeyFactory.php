<?php

namespace n2n\web\dispatch\target\build;

/**
 * Creates the secret key used by {@see DispatchTargetCoder} to encrypt and authenticate dispatch targets. The coder
 * calls {@see self::createKey()} lazily on the first encode or decode, so requests which never encode or decode a
 * dispatch target don't pay for it (e.g. reading key files).
 */
interface KeyFactory {

	/**
	 * @return string raw key bytes. The length must match the key length of the algorithm the coder uses.
	 */
	function createKey(): string;
}
