<?php
namespace n2n\web\http\controller\mock\csrf;

use n2n\web\http\controller\ControllerAdapter;

abstract class CallRecordingControllerMock extends ControllerAdapter {
	public array $calls = [];
}
