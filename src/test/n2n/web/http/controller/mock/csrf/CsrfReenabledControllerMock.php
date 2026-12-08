<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\attribute\CsrfProtectionDisabled;

#[CsrfProtectionDisabled(false)]
class CsrfReenabledControllerMock extends CsrfDisabledControllerMock {
}
