<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;

class CsrfDisabledNotFoundControllerMock extends CallRecordingControllerMock {

	function doProtected() {
		$this->calls[] = __FUNCTION__;
	}

	#[CsrfProtectionDisabled]
	function notFound() {
		$this->calls[] = __FUNCTION__;
	}
}
