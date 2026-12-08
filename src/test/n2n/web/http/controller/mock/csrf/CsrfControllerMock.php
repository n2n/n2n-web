<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;
use n2n\web\http\PageNotFoundException;
use n2n\web\http\ForbiddenException;

class CsrfControllerMock extends CallRecordingControllerMock {

	function doProtected() {
		$this->calls[] = __FUNCTION__;
	}

	#[CsrfProtectionDisabled]
	function doUnprotected() {
		$this->calls[] = __FUNCTION__;
	}

	#[CsrfProtectionDisabled]
	function doPageNotFound() {
		$this->calls[] = __FUNCTION__;
		throw new PageNotFoundException();
	}

	#[CsrfProtectionDisabled]
	function doForbidden() {
		$this->calls[] = __FUNCTION__;
		throw new ForbiddenException();
	}

	function notFound() {
		$this->calls[] = __FUNCTION__;
	}
}
