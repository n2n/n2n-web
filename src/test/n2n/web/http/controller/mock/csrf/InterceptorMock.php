<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\controller\Interceptor;
use n2n\web\http\controller\impl\ControllingUtils;

class InterceptorMock implements Interceptor {
	public int $invokeCount = 0;

	function __construct(public bool $result = true) {
	}

	function invoke(ControllingUtils $controllingUtils): bool {
		$this->invokeCount++;
		return $this->result;
	}
}
