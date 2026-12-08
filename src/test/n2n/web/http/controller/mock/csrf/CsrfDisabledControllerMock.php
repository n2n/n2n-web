<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;
use n2n\web\http\attribute\Intercept;

#[CsrfProtectionDisabled]
#[Intercept(InterceptorMock::class)]
class CsrfDisabledControllerMock extends CallRecordingControllerMock {

	function doUnprotected() {
		$this->calls[] = __FUNCTION__;
	}

	#[CsrfProtectionDisabled(false)]
	function doProtected() {
		$this->calls[] = __FUNCTION__;
	}
}
