<?php
/*
 * Copyright (c) 2012-2016, Hofmänner New Media.
 * DO NOT ALTER OR REMOVE COPYRIGHT NOTICES OR THIS FILE HEADER.
 *
 * This file is part of the N2N FRAMEWORK.
 *
 * The N2N FRAMEWORK is free software: you can redistribute it and/or modify it under the terms of
 * the GNU Lesser General Public License as published by the Free Software Foundation, either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * N2N is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details: http://www.gnu.org/licenses/
 *
 * The following people participated in this project:
 *
 * Andreas von Burg.....: Architect, Lead Developer
 * Bert Hofmänner.......: Idea, Frontend UI, Community Leader, Marketing
 * Thomas Günther.......: Developer, Hangar
 */
namespace n2n\web\dispatch\target\build;

use n2n\util\StringUtils;
use n2n\util\GzuncompressFailedException;
use n2n\util\JsonDecodeFailedException;
use n2n\util\crypt\symmetric\SymmetricAlgorithm;
use n2n\util\crypt\symmetric\SymmetricCryptUtils;
use n2n\util\crypt\symmetric\EncryptedSecret;
use n2n\util\crypt\PlainSecret;
use n2n\util\crypt\ex\DecryptionFailedException;
use n2n\util\attr\AttributesException;

/**
 * Encodes dispatch targets into codes which are sent to the client (e.g. in hidden form fields) and decodes them
 * again. If a {@see KeyFactory} is set, codes are encrypted and authenticated (AES-GCM), so a client can neither read
 * nor change them.
 */
class DispatchTargetCoder {

	/**
	 * Binds codes to their purpose, so secrets encrypted with the same key for something else are rejected.
	 */
	const AAD = 'n2n-web-dispatch-target';

	private ?string $key = null;

	/**
	 * @param KeyFactory|null $keyFactory null disables encryption and authentication: codes can then be read and
	 * 		changed by the client. The key is created lazily on the first encode or decode.
	 */
	public function __construct(private readonly ?KeyFactory $keyFactory = null,
			private readonly SymmetricAlgorithm $algorithm = SymmetricAlgorithm::AES_256_GCM) {
	}

	public function getKeyFactory(): ?KeyFactory {
		return $this->keyFactory;
	}

	public function getAlgorithm(): SymmetricAlgorithm {
		return $this->algorithm;
	}

	private function getKey(): ?string {
		if ($this->key === null && $this->keyFactory !== null) {
			$this->key = $this->keyFactory->createKey();
		}

		return $this->key;
	}

	public function encode(array $props): string {
		$data = gzcompress(json_encode($props));

		$key = $this->getKey();
		if ($key === null) {
			return base64_encode($data);
		}

		return SymmetricCryptUtils::encrypt(new PlainSecret($data), $key, self::AAD, $this->algorithm)
				->toCompactString();
	}

	/**
	 * @throws DispatchTargetDecodingException if the code is malformed, was changed or was created with another key.
	 */
	public function decode(string $code): array {
		try {
			$props = StringUtils::jsonDecode(StringUtils::gzuncompress($this->decryptCode($code)), true);
		} catch (GzuncompressFailedException|JsonDecodeFailedException|DecryptionFailedException
				|AttributesException $e) {
			throw $this->createDispatchTargetDecodingException($e);
		}

		if (!is_array($props)) {
			throw $this->createDispatchTargetDecodingException();
		}

		return $props;
	}

	/**
	 * @throws DecryptionFailedException
	 * @throws AttributesException
	 * @throws DispatchTargetDecodingException
	 */
	private function decryptCode(string $code): string {
		$key = $this->getKey();
		if ($key === null) {
			$data = base64_decode($code, true);
			if ($data === false) {
				throw $this->createDispatchTargetDecodingException();
			}
			return $data;
		}

		return SymmetricCryptUtils::decrypt(EncryptedSecret::fromCompactString($code), $key, self::AAD,
				$this->algorithm)->reveal();
	}

	/**
	 * Creates a simple DispatchTargetDecodingException
	 * @param \Exception $e
	 * @return DispatchTargetDecodingException
	 */
	private function createDispatchTargetDecodingException(?\Exception $e = null): DispatchTargetDecodingException {
		return new DispatchTargetDecodingException('Dispatch target could not be decoded.', 0, $e);
	}
	
// 	/**
// 	 * @param DispatchTarget $dispatchTarget
// 	 * @return string
// 	 */
// 	public function encode(DispatchTarget $dispatchTarget) {
// 		$encoder = new DispatchTargetEncoder($dispatchTarget);
// 		$encoder->setCipher($this->cipher);
// 		return $encoder->encode();
// 	}
// 	/**
// 	 * @param array $encodedStrings
// 	 * @return DispatchTarget
// 	 * @throws DispatchTargetDecodingException
// 	 */
// 	public function decode(array $encodedStrings) {
// 		$decoder = new DispatchTargetDecoder($encodedStrings);
// 		$decoder->setCipher($this->cipher);
// 		$decoder->decode();
		
// 		$dispatchTarget = new DispatchTarget($decoder->getClassName());
// 		$dispatchTarget->setProps($decoder->getProps());
// 		$dispatchTarget->setMethodNames($decoder->getMethodNames());
// 		return $dispatchTarget;
// 	}
}
