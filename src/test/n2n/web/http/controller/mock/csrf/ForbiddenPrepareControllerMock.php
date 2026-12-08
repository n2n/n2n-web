<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\ForbiddenException;

class ForbiddenPrepareControllerMock extends CallRecordingControllerMock {

	function prepare() {
		$this->calls[] = __FUNCTION__;
		throw new ForbiddenException();
	}

	function doSomething() {
		$this->calls[] = __FUNCTION__;
	}

	function notFound() {
		$this->calls[] = __FUNCTION__;
	}
}
