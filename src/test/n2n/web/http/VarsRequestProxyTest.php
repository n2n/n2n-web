<?php

namespace n2n\web\http;

use n2n\util\net\Cidr;
use PHPUnit\Framework\TestCase;
use n2n\core\config\WebConfig;
use n2n\core\config\web\ProxyConfig as WebProxyConfig;

class VarsRequestProxyTest extends TestCase {

	private function createRequest(array $serverVars, ?ProxyConfig $proxyConfig): VarsRequest {
		return new VarsRequest(array_merge(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/app/page',
				'SCRIPT_NAME' => '/app/index.php', 'HTTP_HOST' => 'backend.local', 'REQUEST_SCHEME' => 'http',
				'REMOTE_ADDR' => '10.1.2.3'], $serverVars), [], [], [], '', $proxyConfig);
	}

	private function assertHostUrl(string $expected, VarsRequest $request): void {
		$this->assertSame($expected, (string) $request->getHostUrl());
	}

	private static function forwardedHeaders(): array {
		return ['HTTP_X_FORWARDED_HOST' => 'www.example.com', 'HTTP_X_FORWARDED_PROTO' => 'https'];
	}

	function testHeadersIgnoredWithoutProxyConfig() {
		$request = $this->createRequest(self::forwardedHeaders(), null);

		$this->assertFalse($request->isFromTrustedProxy());
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersUsedWithoutTrustedAddrsRestriction() {
		$request = $this->createRequest(self::forwardedHeaders(), new ProxyConfig());

		$this->assertTrue($request->isFromTrustedProxy());
		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersUsedFromTrustedAddr() {
		$request = $this->createRequest(self::forwardedHeaders(),
				new ProxyConfig(trustedAddrs: [Cidr::create('192.0.2.1', true), Cidr::create('10.0.0.0/8')]));

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersUsedFromIpv4MappedTrustedAddr() {
		$request = $this->createRequest(['REMOTE_ADDR' => '::ffff:10.1.2.3'] + self::forwardedHeaders(),
				new ProxyConfig(trustedAddrs: [Cidr::create('10.0.0.0/8')]));

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersIgnoredFromUntrustedAddr() {
		$request = $this->createRequest(['REMOTE_ADDR' => '203.0.113.9'] + self::forwardedHeaders(),
				new ProxyConfig(trustedAddrs: [Cidr::create('10.0.0.0/8')]));

		$this->assertFalse($request->isFromTrustedProxy());
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersIgnoredIfNoTrustedAddrs() {
		$request = $this->createRequest(self::forwardedHeaders(), new ProxyConfig(trustedAddrs: []));

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersIgnoredWithoutOrInvalidRemoteAddr() {
		$proxyConfig = new ProxyConfig(trustedAddrs: [Cidr::create('10.0.0.0/8')]);

		$this->assertHostUrl('http://backend.local',
				$this->createRequest(['REMOTE_ADDR' => 'garbage'] + self::forwardedHeaders(), $proxyConfig));

		$request = new VarsRequest(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/app/page',
				'SCRIPT_NAME' => '/app/index.php', 'HTTP_HOST' => 'backend.local', 'REQUEST_SCHEME' => 'http']
				+ self::forwardedHeaders(), [], [], [], '', $proxyConfig);
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testCustomHeaderNames() {
		$request = $this->createRequest(['HTTP_X_MY_HOST' => 'custom.example.com', 'HTTP_X_MY_PROTO' => 'https']
				+ self::forwardedHeaders(), new ProxyConfig('X-My-Host', 'x-my-proto'));

		$this->assertHostUrl('https://custom.example.com', $request);
	}

	function testFirstValueOfListUsed() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => ' www.example.com , other.local',
				'HTTP_X_FORWARDED_PROTO' => 'HTTPS, http'], new ProxyConfig());

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testInvalidProtocolIgnored() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_PROTO' => 'javascript'], new ProxyConfig());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testMissingHeadersFallBack() {
		$request = $this->createRequest([], new ProxyConfig());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testOriginIgnored() {
		$request = $this->createRequest(['HTTP_ORIGIN' => 'https://evil.example'], new ProxyConfig());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testFromWebConfig() {
		$this->assertNull(ProxyConfig::fromWebConfig(new WebConfig()));

		$trustedAddrs = [Cidr::create('10.0.0.0/8')];
		$proxyConfig = ProxyConfig::fromWebConfig(new WebConfig(proxyConfig: new WebProxyConfig(true,
				'X-MY-HOST', 'X-MY-PROTO', $trustedAddrs)));

		$this->assertSame('X-MY-HOST', $proxyConfig->hostHeaderName);
		$this->assertSame('X-MY-PROTO', $proxyConfig->protocolHeaderName);
		$this->assertSame($trustedAddrs, $proxyConfig->trustedAddrs);
	}
}
