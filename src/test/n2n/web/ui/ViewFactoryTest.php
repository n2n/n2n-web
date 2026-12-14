<?php

namespace n2n\web\ui;

use n2n\core\config\WebConfig;
use n2n\core\container\N2nContext;
use n2n\core\module\Module;
use n2n\web\ui\mock\ViewMock;
use n2n\web\ui\view\View;
use n2n\web\ui\view\ViewCacheStore;
use PHPUnit\Framework\TestCase;

class ViewFactoryTest extends TestCase {

	private function createView(bool $viewContentSecurityPolicyEnabled): View {
		$viewFactory = new ViewFactory();
		(new \ReflectionMethod(ViewFactory::class, '_init'))->invoke($viewFactory,
				$this->createMock(N2nContext::class),
				new WebConfig(viewClassNames: ['mock' => ViewMock::class],
						viewContentSecurityPolicyEnabled: $viewContentSecurityPolicyEnabled),
				$this->createMock(ViewCacheStore::class));

		return (new \ReflectionMethod(ViewFactory::class, 'createView'))->invoke($viewFactory,
				'/views/script.mock.php', 'n2n\web\ui\script', null, $this->createMock(Module::class));
	}

	function testContentSecurityPolicyEnabled() {
		$view = $this->createView(true);

		$this->assertInstanceOf(ViewMock::class, $view);
		$this->assertFalse($view->isContentSecurityPolicyDisabled());
	}

	function testContentSecurityPolicyDisabled() {
		$this->assertTrue($this->createView(false)->isContentSecurityPolicyDisabled());
	}
}
