<?php
namespace n2n\web\http\controller;

use PHPUnit\Framework\TestCase;
use n2n\web\http\HttpContext;
use n2n\web\http\SimpleRequest;
use n2n\web\http\ManagedResponse;
use n2n\web\http\Supersystem;
use n2n\web\http\Method;
use n2n\web\http\AcceptRange;
use n2n\web\http\Request;
use n2n\web\http\ForbiddenException;
use n2n\web\http\PageNotFoundException;
use n2n\web\http\impl\SimpleSession;
use n2n\web\http\controller\impl\ControllingUtils;
use n2n\web\http\controller\mock\csrf\CallRecordingControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfNoNotFoundControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfPrepareControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfDisabledPrepareControllerMock;
use n2n\web\http\controller\mock\csrf\ForbiddenPrepareControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfDisabledControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfReenabledControllerMock;
use n2n\web\http\controller\mock\csrf\CsrfInterceptedControllerMock;
use n2n\web\http\controller\mock\csrf\InterceptorMock;
use n2n\web\http\controller\mock\csrf\CsrfDisabledNotFoundControllerMock;
use n2n\core\container\N2nContext;
use n2n\l10n\N2nLocale;
use n2n\util\uri\Url;
use n2n\util\uri\Path;
use n2n\util\uri\Query;

class ControllerExecutionProcessTest extends TestCase {
	private HttpContext $httpContext;
	private N2nContext $n2nContext;
	private InterceptorMock $interceptor;

	function setUp(): void {
		$request = new SimpleRequest(Url::create('https://www.holeradio.ch/context'));
		$response = new ManagedResponse($request);

		$this->interceptor = new InterceptorMock();
		$this->n2nContext = $this->createMock(N2nContext::class);
		$this->n2nContext->method('lookup')->willReturnCallback(function (string $id) {
			$this->assertEquals(InterceptorMock::class, $id);
			return $this->interceptor;
		});

		$this->httpContext = new HttpContext($request, $response, new SimpleSession(), Url::create(['assets']),
				new Supersystem([new N2nLocale('de_CH')]), [], $this->n2nContext);
	}

	private function createProcess(CallRecordingControllerMock $controller, array $cmdPathParts,
			bool $csrfSettled, int $httpMethod = Method::POST): ControllerExecutionProcess {
		$controllingPlan = new ControllingPlan($this->httpContext);
		$controllerContext = new ControllerContext(new Path($cmdPathParts), new Path(['context']), $controller);
		$controllerContext->setControllingPlan($controllingPlan);

		$invokerFactory = new ActionInvokerFactory(new Path($cmdPathParts), new Path(['context']),
				$this->createMock(Request::class), $httpMethod, new Query([]), new Query([]),
				AcceptRange::createFromStr('*/*'), $this->n2nContext);
		$invokerFactory->setConstantValues([]);

		$interpreter = new ControllerInterpreter(new \ReflectionClass($controller), $invokerFactory,
				new InterceptorFactory($this->n2nContext));

		return new ControllerExecutionProcess(new ControllingUtils(get_class($controller), $controllerContext),
				$interpreter, $controller, $csrfSettled);
	}

	// execution flow

	function testMainMethodInvoked() {
		$controller = new CsrfControllerMock();
		$this->assertTrue($this->createProcess($controller, ['protected'], true)->execute());
		$this->assertEquals(['doProtected'], $controller->calls);
	}

	function testNotFoundIfNoMethodMatches() {
		$controller = new CsrfControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unknown'], true)->execute());
		$this->assertEquals(['notFound'], $controller->calls);
	}

	function testFalseIfNoMethodAndNoNotFoundMethod() {
		$controller = new CsrfNoNotFoundControllerMock();
		$this->assertFalse($this->createProcess($controller, ['unknown'], true)->execute());
		$this->assertEquals([], $controller->calls);
	}

	function testNotFoundAfterPageNotFoundException() {
		$controller = new CsrfControllerMock();
		$this->assertTrue($this->createProcess($controller, ['pagenotfound'], true)->execute());
		$this->assertEquals(['doPageNotFound', 'notFound'], $controller->calls);
	}

	function testNon404StatusExceptionOfMainRethrown() {
		$controller = new CsrfControllerMock();
		try {
			$this->createProcess($controller, ['forbidden'], true)->execute();
			$this->fail('ForbiddenException expected.');
		} catch (ForbiddenException $e) {
			$this->assertEquals(['doForbidden'], $controller->calls);
		}
	}

	function testNon404StatusExceptionOfPrepareNotSwallowedByNotFound() {
		$controller = new ForbiddenPrepareControllerMock();
		try {
			$this->createProcess($controller, ['something'], true)->execute();
			$this->fail('ForbiddenException expected.');
		} catch (ForbiddenException $e) {
			$this->assertEquals(['prepare'], $controller->calls);
		}
	}

	function testPrepareInvokedBeforeMain() {
		$controller = new CsrfDisabledPrepareControllerMock();
		$this->assertTrue($this->createProcess($controller, ['protected'], true)->execute());
		$this->assertEquals(['prepare', 'doProtected'], $controller->calls);
	}

	function testBlockingControllerInterceptor() {
		$this->interceptor->result = false;
		$controller = new CsrfDisabledControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unprotected'], true)->execute());
		$this->assertEquals(1, $this->interceptor->invokeCount);
		$this->assertEquals([], $controller->calls);
	}

	// csrf

	function testCsrfSettledProtectedMethodInvoked() {
		$controller = new CsrfControllerMock();
		$this->assertTrue($this->createProcess($controller, ['protected'], true)->execute());
		$this->assertEquals(['doProtected'], $controller->calls);
	}

	function testCsrfNotSettledProtectedMethodRejected() {
		$controller = new CsrfControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['protected'], false)->execute();
		} finally {
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledDisabledMethodInvoked() {
		$controller = new CsrfControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unprotected'], false)->execute());
		$this->assertEquals(['doUnprotected'], $controller->calls);
	}

	/**
	 * notFound() is detected by execMain() (DETECT_ALL includes DETECT_NOT_FOUND_METHOD) and is therefore CSRF checked
	 * like any other action method.
	 */
	function testCsrfNotSettledNotFoundRejected() {
		$controller = new CsrfControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['unknown'], false)->execute();
		} finally {
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledDisabledNotFoundInvoked() {
		$controller = new CsrfDisabledNotFoundControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unknown'], false)->execute());
		$this->assertEquals(['notFound'], $controller->calls);
	}

	function testCsrfNotSettledDisabledNotFoundButProtectedMainRejected() {
		$controller = new CsrfDisabledNotFoundControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['protected'], false)->execute();
		} finally {
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledProtectedPrepareRejected() {
		$controller = new CsrfPrepareControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['unprotected'], false)->execute();
		} finally {
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledDisabledPrepareInvoked() {
		$controller = new CsrfDisabledPrepareControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unprotected'], false)->execute());
		$this->assertEquals(['prepare', 'doUnprotected'], $controller->calls);
	}

	function testCsrfNotSettledDisabledPrepareButProtectedMainRejected() {
		$controller = new CsrfDisabledPrepareControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['protected'], false)->execute();
		} finally {
			$this->assertEquals(['prepare'], $controller->calls);
		}
	}

	function testCsrfNotSettledDisabledControllerWithInterceptor() {
		$controller = new CsrfDisabledControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unprotected'], false)->execute());
		$this->assertEquals(1, $this->interceptor->invokeCount);
		$this->assertEquals(['doUnprotected'], $controller->calls);
	}

	function testCsrfNotSettledReenabledMethodInDisabledController() {
		$controller = new CsrfDisabledControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['protected'], false)->execute();
		} finally {
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledReenabledSubController() {
		$controller = new CsrfReenabledControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['unprotected'], false)->execute();
		} finally {
			$this->assertEquals(0, $this->interceptor->invokeCount);
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfNotSettledInterceptedControllerRejected() {
		$controller = new CsrfInterceptedControllerMock();
		$this->expectException(ForbiddenException::class);
		try {
			$this->createProcess($controller, ['unprotected'], false)->execute();
		} finally {
			$this->assertEquals(0, $this->interceptor->invokeCount);
			$this->assertEquals([], $controller->calls);
		}
	}

	function testCsrfSettledInterceptedControllerInvoked() {
		$controller = new CsrfInterceptedControllerMock();
		$this->assertTrue($this->createProcess($controller, ['unprotected'], true)->execute());
		$this->assertEquals(1, $this->interceptor->invokeCount);
		$this->assertEquals(['doUnprotected'], $controller->calls);
	}
}
