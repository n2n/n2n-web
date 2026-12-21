<?php

namespace n2n\web\http;

use n2n\util\net\Cidr;
use n2n\util\net\IpAddress;
use PHPUnit\Framework\TestCase;
use n2n\core\config\WebConfig;
use n2n\core\config\web\ProxyConfig;

class VarsRequestProxyTest extends TestCase {

	private function createRequest(array $serverVars, ?ProxySetting $proxySetting): VarsRequest {
		return new VarsRequest(array_merge(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/app/page',
				'SCRIPT_NAME' => '/app/index.php', 'HTTP_HOST' => 'backend.local', 'REQUEST_SCHEME' => 'http',
				'REMOTE_ADDR' => '10.1.2.3'], $serverVars), [], [], [], '', $proxySetting);
	}

	private static function proxySetting(?array $trustedAddrs = null): ProxySetting {
		return new ProxySetting('X-FORWARDED-HOST', 'X-FORWARDED-PROTO', 'X-FORWARDED-FOR', $trustedAddrs);
	}

	private function assertHostUrl(string $expected, VarsRequest $request): void {
		$this->assertSame($expected, (string) $request->getHostUrl());
	}

	private static function forwardedHeaders(): array {
		return ['HTTP_X_FORWARDED_HOST' => 'www.example.com', 'HTTP_X_FORWARDED_PROTO' => 'https'];
	}

	function testHeadersIgnoredWithoutProxySetting() {
		$request = $this->createRequest(self::forwardedHeaders(), null);

		$this->assertFalse($request->isFromTrustedProxy());
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersUsedWithoutTrustedAddrsRestriction() {
		$request = $this->createRequest(self::forwardedHeaders(), self::proxySetting());

		$this->assertTrue($request->isFromTrustedProxy());
		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersUsedFromTrustedAddr() {
		$request = $this->createRequest(self::forwardedHeaders(),
				self::proxySetting(trustedAddrs: [Cidr::create('192.0.2.1', true), Cidr::create('10.0.0.0/8')]));

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersUsedFromIpv4MappedTrustedAddr() {
		$request = $this->createRequest(['REMOTE_ADDR' => '::ffff:10.1.2.3'] + self::forwardedHeaders(),
				self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]));

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testHeadersIgnoredFromUntrustedAddr() {
		$request = $this->createRequest(['REMOTE_ADDR' => '203.0.113.9'] + self::forwardedHeaders(),
				self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]));

		$this->assertFalse($request->isFromTrustedProxy());
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersIgnoredIfNoTrustedAddrs() {
		$request = $this->createRequest(self::forwardedHeaders(), self::proxySetting(trustedAddrs: []));

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testHeadersIgnoredWithoutOrInvalidRemoteAddr() {
		$proxySetting = self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]);

		$this->assertHostUrl('http://backend.local',
				$this->createRequest(['REMOTE_ADDR' => 'garbage'] + self::forwardedHeaders(), $proxySetting));

		$request = new VarsRequest(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/app/page',
				'SCRIPT_NAME' => '/app/index.php', 'HTTP_HOST' => 'backend.local', 'REQUEST_SCHEME' => 'http']
				+ self::forwardedHeaders(), [], [], [], '', $proxySetting);
		$this->assertHostUrl('http://backend.local', $request);
	}

	function testCustomHeaderNames() {
		$request = $this->createRequest(['HTTP_X_MY_HOST' => 'custom.example.com', 'HTTP_X_MY_PROTO' => 'https']
				+ self::forwardedHeaders(), new ProxySetting('X-My-Host', 'x-my-proto', 'X-FORWARDED-FOR'));

		$this->assertHostUrl('https://custom.example.com', $request);
	}

	function testRightmostValueOfListUsed() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => 'evil.example , www.example.com ',
				'HTTP_X_FORWARDED_PROTO' => 'http, HTTPS'], self::proxySetting());

		$this->assertHostUrl('https://www.example.com', $request);
	}

	function testClientValuePrependedToProxyValueIgnored() {
		// a client sends "X-Forwarded-Host: '" and the proxy appends its own value
		$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => "', portal.example.com",
				'HTTP_X_FORWARDED_PROTO' => "', https", 'HTTP_X_FORWARDED_FOR' => "', 34.19.137.152"],
				self::proxySetting());

		$this->assertHostUrl('https://portal.example.com', $request);
		$this->assertSame('34.19.137.152', $request->getRemoteIp());
	}

	function testEmptyRightmostValueFallsBack() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => 'evil.example, ',
				'HTTP_X_FORWARDED_PROTO' => 'https,'], self::proxySetting());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testInvalidProtocolIgnored() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_PROTO' => 'javascript'], self::proxySetting());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testMissingHeadersFallBack() {
		$request = $this->createRequest([], self::proxySetting());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testOriginIgnored() {
		$request = $this->createRequest(['HTTP_ORIGIN' => 'https://evil.example'], self::proxySetting());

		$this->assertHostUrl('http://backend.local', $request);
	}

	function testFromWebConfig() {
		$this->assertNull(ProxySetting::fromWebConfig(new WebConfig()));

		$trustedAddrs = [Cidr::create('10.0.0.0/8')];
		$proxySetting = ProxySetting::fromWebConfig(new WebConfig(proxyConfig: new ProxyConfig(true,
				'X-MY-HOST', 'X-MY-PROTO', $trustedAddrs, 'X-MY-FOR')));

		$this->assertSame('X-MY-HOST', $proxySetting->hostHeaderName);
		$this->assertSame('X-MY-PROTO', $proxySetting->protocolHeaderName);
		$this->assertSame($trustedAddrs, $proxySetting->trustedAddrs);
		$this->assertSame('X-MY-FOR', $proxySetting->remoteAddrHeaderName);
	}

	function testRemoteIpWithoutProxySetting() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_FOR' => '198.51.100.7'], null);

		$this->assertSame('10.1.2.3', $request->getRemoteIp());
	}

	function testRemoteIpFromUntrustedAddr() {
		$request = $this->createRequest(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7'],
				self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]));

		$this->assertSame('203.0.113.9', $request->getRemoteIp());
	}

	function testRemoteIpWithoutTrustedAddrsRestrictionUsesRightmost() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 198.51.100.7'], self::proxySetting());

		$this->assertSame('198.51.100.7', $request->getRemoteIp());
	}

	function testRemoteIpSkipsTrustedProxies() {
		$proxySetting = self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]);

		// spoofed 6.6.6.6 sent by the client, client 198.51.100.7, then two trusted proxies
		$request = $this->createRequest(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 198.51.100.7, 10.0.0.5, 10.0.0.6'],
				$proxySetting);
		$this->assertSame('198.51.100.7', $request->getRemoteIp());

		// all trusted: leftmost
		$request = $this->createRequest(['HTTP_X_FORWARDED_FOR' => '10.0.0.4, 10.0.0.5'], $proxySetting);
		$this->assertSame('10.0.0.4', $request->getRemoteIp());
	}

	function testRemoteIpWithPortsAndIpv6() {
		$this->assertSame('198.51.100.7', $this->createRequest(['HTTP_X_FORWARDED_FOR' => '198.51.100.7:4711'],
				self::proxySetting())->getRemoteIp());
		$this->assertSame('2001:db8::1', $this->createRequest(['HTTP_X_FORWARDED_FOR' => '[2001:db8::1]:4711'],
				self::proxySetting())->getRemoteIp());
		$this->assertSame('2001:db8::1', $this->createRequest(['HTTP_X_FORWARDED_FOR' => '2001:db8::1'],
				self::proxySetting())->getRemoteIp());
	}

	function testRemoteIpInvalidEntryFallsBack() {
		$proxySetting = self::proxySetting(trustedAddrs: [Cidr::create('10.0.0.0/8')]);

		$this->assertSame('10.1.2.3', $this->createRequest(['HTTP_X_FORWARDED_FOR' => 'unknown'], $proxySetting)
				->getRemoteIp());
		$this->assertSame('10.1.2.3', $this->createRequest(['HTTP_X_FORWARDED_FOR' => '198.51.100.7, garbage, 10.0.0.5'],
				$proxySetting)->getRemoteIp());
		$this->assertSame('10.1.2.3', $this->createRequest(['HTTP_X_FORWARDED_FOR' => ' '], $proxySetting)
				->getRemoteIp());
	}

	function testRemoteIpMissingHeaderFallsBack() {
		$this->assertSame('10.1.2.3', $this->createRequest([], self::proxySetting())->getRemoteIp());
	}

	function testRemoteIpCustomHeaderName() {
		$request = $this->createRequest(['HTTP_X_REAL_IP' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6'],
				new ProxySetting('X-FORWARDED-HOST', 'X-FORWARDED-PROTO', 'X-Real-IP'));

		$this->assertSame('198.51.100.7', $request->getRemoteIp());
	}

	function testDetermineClientAddr() {
		$proxySetting = self::proxySetting([Cidr::create('10.0.0.0/8')]);

		$clientAddr = $proxySetting->determineClientAddr('6.6.6.6, [2001:db8::1]:4711, 10.0.0.5');
		$this->assertInstanceOf(IpAddress::class, $clientAddr);
		$this->assertTrue(IpAddress::create('2001:db8::1')->equals($clientAddr));

		$this->assertNull($proxySetting->determineClientAddr('unknown'));
	}

	function testDetermineHeaderValue() {
		$this->assertSame('www.example.com', ProxySetting::determineHeaderValue('www.example.com'));
		$this->assertSame('www.example.com', ProxySetting::determineHeaderValue("', evil.example , www.example.com "));
		$this->assertNull(ProxySetting::determineHeaderValue('www.example.com, '));
		$this->assertNull(ProxySetting::determineHeaderValue(''));
		$this->assertNull(ProxySetting::determineHeaderValue(null));
	}

	function testClientIp() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 2001:db8::1, 10.0.0.5'],
				self::proxySetting([Cidr::create('10.0.0.0/8')]));
		$this->assertTrue(IpAddress::create('2001:db8::1')->equals($request->getClientIp()));
		$this->assertSame('2001:db8::1', $request->getRemoteIp());

		$request = $this->createRequest([], null);
		$this->assertTrue(IpAddress::create('10.1.2.3')->equals($request->getClientIp()));
	}

	function testClientIpInvalidRemoteAddr() {
		$this->expectException(IncompleRequestException::class);
		$this->createRequest(['REMOTE_ADDR' => 'garbage'], null)->getClientIp();
	}

	function testDetermineAuthority() {
		$authority = ProxySetting::determineAuthority("', evil.example, www.example.com:8443 ");
		$this->assertSame('www.example.com', $authority->getHost());
		$this->assertSame(8443, $authority->getPort());

		$authority = ProxySetting::determineAuthority('[2001:db8::1]:8080');
		$this->assertSame('[2001:db8::1]', $authority->getHost());
		$this->assertSame(8080, $authority->getPort());

		$this->assertSame('exämple.ch', ProxySetting::determineAuthority('exämple.ch')->getHost());

		foreach ([null, '', 'www.example.com, ', "'", 'ex ample.com', 'user@www.example.com',
				'www.example.com/path', 'www.example.com?x=1', 'www.example.com#x', 'ex<ample.com'] as $headerValue) {
			$this->assertNull(ProxySetting::determineAuthority($headerValue), (string) $headerValue);
		}
	}

	function testProxyHostWithPort() {
		$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => 'www.example.com:8443',
				'HTTP_X_FORWARDED_PROTO' => 'https'], self::proxySetting());

		$this->assertHostUrl('https://www.example.com:8443', $request);
	}

	function testInvalidProxyHostFallsBack() {
		foreach (["'", 'user@evil.example', 'evil.example/x', 'ex ample.com'] as $host) {
			$request = $this->createRequest(['HTTP_X_FORWARDED_HOST' => $host], self::proxySetting());
			$this->assertHostUrl('http://backend.local', $request);
		}
	}

	function testDetermineProtocol() {
		$this->assertSame('https', ProxySetting::determineProtocol('https'));
		$this->assertSame('https', ProxySetting::determineProtocol("', http, HTTPS "));
		$this->assertSame('http', ProxySetting::determineProtocol('HTTP'));

		foreach ([null, '', 'https, ', 'javascript', 'ftp', "'"] as $headerValue) {
			$this->assertNull(ProxySetting::determineProtocol($headerValue), (string) $headerValue);
		}
	}
}
