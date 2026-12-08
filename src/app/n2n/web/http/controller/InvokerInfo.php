<?php

namespace n2n\web\http\controller;

use n2n\reflection\magic\MagicMethodInvoker;

class InvokerInfo {
	private $invoker;
	private $numSinglePathParts;
	private $queryParams;
	private $interceptors = array();
	private bool $csrfProtectionDisabled = false;

	public function __construct(MagicMethodInvoker $invoker, int $numSinglePathParts, array $queryParams) {
		$this->invoker = $invoker;
		$this->numSinglePathParts = $numSinglePathParts;
		$this->queryParams = $queryParams;
	}

	public function getInvoker() {
		return $this->invoker;
	}

	public function setNumSinglePathParts($numSinglePathParts) {
		$this->numSinglePathParts = $numSinglePathParts;
	}

	public function getNumSinglePathParts() {
		return $this->numSinglePathParts;
	}

	public function getQueryParams() {
		return $this->queryParams;
	}

	/**
	 * @param Interceptor[] $interceptors
	 */
	public function setInterceptors(array $interceptors) {
		$this->interceptors = $interceptors;
	}

	/**
	 * @return Interceptor[]
	 */
	public function getInterceptors() {
		return $this->interceptors;
	}

	public function setCsrfProtectionDisabled(bool $csrfProtectionDisabled): static {
		$this->csrfProtectionDisabled = $csrfProtectionDisabled;
		return $this;
	}

	public function isCsrfProtectionDisabled(): bool {
		return $this->csrfProtectionDisabled;
	}
}