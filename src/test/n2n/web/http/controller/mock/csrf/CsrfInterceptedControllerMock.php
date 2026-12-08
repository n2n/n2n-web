<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;
use n2n\web\http\attribute\Intercept;

#[Intercept(InterceptorMock::class)]
class CsrfInterceptedControllerMock extends CallRecordingControllerMock {

	#[CsrfProtectionDisabled]
	function doUnprotected() {
		$this->calls[] = __FUNCTION__;
	}
}
