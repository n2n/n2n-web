<?php
namespace n2n\web\http\controller;

use PHPUnit\Framework\TestCase;
use n2n\web\http\HttpContext;
use n2n\web\http\SimpleRequest;
use n2n\util\uri\Url;
use n2n\web\http\Supersystem;
use n2n\l10n\N2nLocale;
use n2n\util\uri\Path;
use n2n\web\http\mock\MockedCommonController;
use n2n\web\http\impl\SimpleSession;
use n2n\core\container\N2nContext;
use n2n\web\http\ManagedResponse;
use n2n\web\http\BadRequestException;
use n2n\web\dispatch\DispatchContext;
use n2n\core\config\WebConfig;
use n2n\core\VarStore;

class ControllingPlanTest extends TestCase {
	private $httpContext;
	
	function setUp(): void {
		$request = new SimpleRequest(Url::create('https://www.holeradio.ch/context'));
		$response = new ManagedResponse($request);
		
		$n2nContext = $this->getMockBuilder(N2nContext::class)->getMock();
		
		$this->httpContext = new HttpContext($request, $response, new SimpleSession(), Url::create(['assets']), 
				new Supersystem([new N2nLocale('de_CH')]), [], 
				$n2nContext);	
	}
	
	function testInt() {
		$contorllingPlan = new ControllingPlan($this->httpContext);
		
		$controller = new MockedCommonController();
		$contorllingPlan->addMain(new ControllerContext(new Path(['int', '2']), new Path(['context']), $controller));
		
		$result = $contorllingPlan->execute();
		$this->assertNotNull($result);
		$this->assertTrue($controller->num === 2);
	}
	
	function testStringInt() {
		$contorllingPlan = new ControllingPlan($this->httpContext);
		
		$controller = new MockedCommonController();
		$contorllingPlan->addMain(new ControllerContext(new Path(['stringint', '2']), new Path(['context']), $controller));
		
		$result = $contorllingPlan->execute();
		$this->assertNotNull($result);
		$this->assertTrue($controller->num === '2');
	}

	/**
	 * Creates a ControllingPlan whose N2nContext provides a real {@see DispatchContext} (without encryption).
	 */
	private function createPlanWithDispatchContext(array $queryParams): ControllingPlan {
		$request = new SimpleRequest(Url::create('https://www.holeradio.ch/context'));
		$request->setCmdUrl((new Url())->chQuery($queryParams));
		$response = new ManagedResponse($request);

		$n2nContext = $this->createMock(N2nContext::class);
		$n2nContext->method('isHttpContextAvailable')->willReturn(true);

		$httpContext = new HttpContext($request, $response, new SimpleSession(), Url::create(['assets']),
				new Supersystem([new N2nLocale('de_CH')]), [], $n2nContext);

		$webConfig = $this->createMock(WebConfig::class);
		$webConfig->method('getDispatchTargetCryptAlgorithm')->willReturn(null);
		$webConfig->method('getDispatchPropertyProviderClassNames')->willReturn([]);

		$dispatchContext = new DispatchContext();
		$initMethod = new \ReflectionMethod(DispatchContext::class, '_init');
		$initMethod->invoke($dispatchContext, $webConfig, $this->createMock(VarStore::class), $n2nContext);

		$n2nContext->method('lookup')->willReturnCallback(fn (string $id) => match ($id) {
			DispatchContext::class => $dispatchContext,
			HttpContext::class => $httpContext,
		});

		return new ControllingPlan($httpContext);
	}

	function testUndecodableDispatchTargetIsBadRequest() {
		$controllingPlan = $this->createPlanWithDispatchContext(['dispatch-target' => 'garbage']);
		$controller = new MockedCommonController();
		$controllingPlan->addMain(new ControllerContext(new Path(['int', '2']), new Path(['context']), $controller));

		$result = $controllingPlan->execute();

		$this->assertFalse($result->isSuccessful());
		$this->assertInstanceOf(BadRequestException::class, $result->getStatusException());
		$this->assertNull($controller->num);
	}

	function testArrayDispatchTargetIsBadRequest() {
		$controllingPlan = $this->createPlanWithDispatchContext(['dispatch-target' => ['x']]);
		$controller = new MockedCommonController();
		$controllingPlan->addMain(new ControllerContext(new Path(['int', '2']), new Path(['context']), $controller));

		$result = $controllingPlan->execute();

		$this->assertFalse($result->isSuccessful());
		$this->assertInstanceOf(BadRequestException::class, $result->getStatusException());
		$this->assertNull($controller->num);
	}

	function testNoDispatchTargetExecutes() {
		$controllingPlan = $this->createPlanWithDispatchContext([]);
		$controller = new MockedCommonController();
		$controllingPlan->addMain(new ControllerContext(new Path(['int', '2']), new Path(['context']), $controller));

		$this->assertTrue($controllingPlan->execute()->isSuccessful());
		$this->assertSame(2, $controller->num);
	}
}
