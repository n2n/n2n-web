<?php

namespace n2n\web\ui\mock;

use n2n\web\ui\view\View;

class ViewMock extends View {

	public function getContentType() {
		return 'text/plain';
	}
}
