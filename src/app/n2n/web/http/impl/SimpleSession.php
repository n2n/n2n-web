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
namespace n2n\web\http\impl;

use n2n\util\StringUtils;
use n2n\web\http\Session;

class SimpleSession implements Session {
// 	const ID_OVERWRITING_GET_PARAM = '_osid';
	const SESSION_CONTEXT_KEY = 'sessionContext';
	const SESSION_COOKIE_SUFFIX = 'Sess';
	const SESSION_VALIDATED_KEY = 'validated';
	
	private $applicationName;
	private $data = [];
	private ?string $csrfToken = null;
	
	/**
	 * 
	 * @param string $applicationName
	 */
	public function __construct(string $applicationName = 'simple') {
		$this->applicationName = $applicationName;
		
		if (!isset($this->data[$this->applicationName])) {
			$this->data[$this->applicationName] = array();
		}
		
		if (!isset($this->data[$this->applicationName][self::SESSION_VALIDATED_KEY])) {
			$this->data[$this->applicationName] = array();
			$this->data[$this->applicationName][self::SESSION_VALIDATED_KEY] = 1;
		}
		
		if (!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY])) {
			$this->data[$this->applicationName][self::SESSION_CONTEXT_KEY] = array();
		}
	}

	function isStarted(): bool {
		return true;
	}

	function start(): void {

	}

	/**
	 * 
	 * @return string
	 */
	public function getId(): string {
		return session_id();
	}
	
	public function has(string $namespace, string $key): bool {
		return isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace])
				&& array_key_exists($key, $this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace]);
	}
	/**
	 * 
	 * @param mixed $namespace
	 * @param string $key
	 * @param string $value
	 */
	public function set(string $namespace, string $key, $value): void {
		if(!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace])) {
			$this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace] = array();
		}

		$this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace][(string) $key] = $value;
	}
	/**
	 * 
	 * @param string $namespace
	 * @param string $key
	 * @return string
	 */
	public function get(string $namespace, string $key): mixed {
		if(!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace])
				|| !isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace][$key])) {
			return null;
		}

		return $this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace][$key];
	}
	/**
	 * 
	 * @param mixed $namespace
	 * @param string $key
	 */
	public function remove(string $namespace, string $key): void {
		if(!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace])) {
			return;
		}
	
		unset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $namespace][(string) $key]);
	}
	/**
	 * 
	 * @param mixed $module
	 * @param string $key
	 * @param mixed $obj
	 */
	public function serialize(string $module, string $key, $obj) {
		if(!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module])) {
			$this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module] = array();
		}

		$this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module][(string) $key] = serialize($obj);
	}
	/**
	 * 
	 * @param mixed $module
	 * @param string $key
	 * @return mixed
	 */
	public function unserialize(string $module, string $key) {
		if(!isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module])
				|| !isset($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module][$key])) {
			return null;
		}

		return StringUtils::unserialize($this->data[$this->applicationName][self::SESSION_CONTEXT_KEY][(string) $module][$key]);
	}

	function close(): void {
	}

	function setCsrfToken(?string $csrfToken): static {
		$this->csrfToken = $csrfToken;
		return $this;
	}

	function getCsrfToken(): ?string {
		return $this->csrfToken;
	}
}
