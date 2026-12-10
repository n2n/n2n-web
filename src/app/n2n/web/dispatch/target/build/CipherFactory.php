<?php

namespace n2n\web\dispatch\target\build;

use n2n\util\crypt\Cipher;

/**
 * Creates the {@see Cipher} used by {@see DispatchTargetCoder}. The coder calls {@see self::createCipher()} lazily
 * on the first encode or decode, so requests which never encode or decode a dispatch target don't pay for it
 * (e.g. reading key files).
 */
interface CipherFactory {

	function createCipher(): Cipher;
}
