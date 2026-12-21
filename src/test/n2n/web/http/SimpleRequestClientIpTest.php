<?php

namespace n2n\web\http;

use n2n\util\ex\IllegalStateException;
use n2n\util\net\IpAddress;
use n2n\util\uri\Url;
use PHPUnit\Framework\TestCase;

class SimpleRequestClientIpTest extends TestCase {

	function testClientIp() {
		$clientIp = IpAddress::create('2001:db8::1');
		$request = (new SimpleRequest(Url::create('https://www.example.com/')))->setClientIp($clientIp);

		$this->assertSame($clientIp, $request->getClientIp());
		$this->assertSame('2001:db8::1', $request->getRemoteIp());
	}

	function testDeprecatedSetRemoteIp() {
		$request = new SimpleRequest(Url::create('https://www.example.com/'));
		$request->setRemoteIp('192.0.2.1');

		$this->assertTrue(IpAddress::create('192.0.2.1')->equals($request->getClientIp()));
		$this->assertSame('192.0.2.1', $request->getRemoteIp());

		$this->expectException(\InvalidArgumentException::class);
		$request->setRemoteIp('garbage');
	}

	function testClientIpNotDefined() {
		$this->expectException(IllegalStateException::class);
		(new SimpleRequest(Url::create('https://www.example.com/')))->getClientIp();
	}
}
