<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;

class CsrfPrepareControllerMock extends CallRecordingControllerMock {

	function prepare() {
		$this->calls[] = __FUNCTION__;
	}

	#[CsrfProtectionDisabled]
	function doUnprotected() {
		$this->calls[] = __FUNCTION__;
	}
}
