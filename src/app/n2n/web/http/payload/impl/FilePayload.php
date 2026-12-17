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
namespace n2n\web\http\payload\impl;

use n2n\web\http\Response;
use n2n\web\http\payload\CspResourcePayload;
use n2n\util\type\ArgUtils;
use n2n\util\io\IoUtils;
use n2n\util\ex\NotYetImplementedException;
use n2n\util\io\Downloadable;
use n2n\util\mime\MimeUtils;
use n2n\util\io\fs\FsPath;

/**
 * Sends a file. By default the response is sandboxed (<code>Content-Security-Policy: sandbox</code>) and the browser
 * must not guess another content type (<code>X-Content-Type-Options: nosniff</code>). So a file opened directly in
 * the browser (e.g. an uploaded html or svg file) can be displayed but can not run scripts on the own origin.
 * See {@see CspResourcePayload} to change or disable these headers.
 */
class FilePayload extends CspResourcePayload {
	private $downloadable;
	private $attachment;
	private $attachmentName;
	private bool $mimeTypeDetectedByExtension = false;
	
	public function __construct(Downloadable $downlodable, bool $attachment = false, ?string $attachmentName = null) {
		ArgUtils::valScalar($attachment, true, 'attachment');
		$this->downloadable = $downlodable;
		$this->attachment = $attachment;
		$this->attachmentName = $attachmentName;
	}
	
	/**
	 * @param bool $mimeTypeDetectedByExtension if true, the mime type is first detected by the extension of the
	 * 		downloadable's name extension ({@see MimeUtils::getMimeTypeByExtension()}). If the extension is missing
	 *      or unknown, {@see Downloadable::getMimeType()} is used.
	 */
	function setMimeTypeDetectedByExtension(bool $mimeTypeDetectedByExtension): static {
		$this->mimeTypeDetectedByExtension = $mimeTypeDetectedByExtension;
		return $this;
	}

	function isMimeTypeDetectedByExtension(): bool {
		return $this->mimeTypeDetectedByExtension;
	}

	private function determineMimeType(): string {
		$extension = null;
		if ($this->mimeTypeDetectedByExtension) {
			$extension = (new FsPath($this->downloadable->getName()))->getExtension();
		}

		$mimeType = null;
		if ($extension !== null) {
			$mimeType = MimeUtils::getMimeTypeByExtension($extension);
		}

		return $mimeType ?? $this->downloadable->getMimeType();
	}

	public function prepareForResponse(Response $response): void {
		parent::prepareForResponse($response);

		$response->setHeader('Content-Type: ' . $this->determineMimeType());
		$response->setHeader('Content-Length: ' . $this->downloadable->getSize());
		
		if ($this->attachment) {
			$attachmentName = $this->attachmentName ?? $this->downloadable->getName();
			if (IoUtils::hasSpecialChars($attachmentName)) {
				throw new NotYetImplementedException('RFC-2231 encoding not yet implemented');
			}
			
			$response->setHeader('Content-Disposition: attachment;filename="' . $attachmentName . '"');
		}
	}
	
	public function toKownPayloadString(): string {
		return $this->downloadable->getName() . ' (' . $this->downloadable->__toString() . ')';
	}
	
	public function responseOut(): void {
		echo $this->downloadable->out();
	}
	
	public function getEtag(): ?string {
		return $this->downloadable->buildHash();
	}
	
	public function getLastModified(): ?\DateTime {
		return $this->downloadable->getLastModified();
	}
}
