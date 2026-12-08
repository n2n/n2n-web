<?php
namespace n2n\web\http\controller\mock\csrf;

class CsrfNoNotFoundControllerMock extends CallRecordingControllerMock {

	function doSomething() {
		$this->calls[] = __FUNCTION__;
	}
}
