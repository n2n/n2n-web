<?php

namespace n2n\web\http;

use n2n\core\config\WebConfig;
use n2n\util\net\Cidr;
use n2n\util\net\IpAddress;
use n2n\util\ex\ParseException;
use n2n\util\type\ArgUtils;
use n2n\util\ex\IllegalStateException;

/**
 * Describes a reverse proxy in front of the application, whose headers determine host, protocol and remote address
 * of the request (see {@see VarsRequest}).
 */
class ProxySetting {

	/**
	 * @param string $hostHeaderName name of the http header which contains the host, e.g. X-FORWARDED-HOST
	 * 		(case-insensitive)
	 * @param string $protocolHeaderName name of the http header which contains the protocol, e.g.
	 * 		X-FORWARDED-PROTO (case-insensitive)
	 * @param string $remoteAddrHeaderName name of the http header which contains the client address and the
	 * 		addresses of the proxies in between, e.g. X-FORWARDED-FOR (case-insensitive)
	 * @param Cidr[]|null $trustedAddrs addresses of the proxies. Null means no restriction: the headers of every
	 * 		request are trusted.
	 */
	function __construct(public readonly string $hostHeaderName, public readonly string $protocolHeaderName,
			public readonly string $remoteAddrHeaderName, public readonly ?array $trustedAddrs = null) {
		ArgUtils::valArray($this->trustedAddrs, Cidr::class, true);
	}

	/**
	 * @return ProxySetting|null null if the proxy is not enabled.
	 */
	static function fromWebConfig(WebConfig $webConfig): ?ProxySetting {
		$coreProxyConfig = $webConfig->getProxyConfig();
		if (!$coreProxyConfig->isEnabled()) {
			return null;
		}

		return new ProxySetting($coreProxyConfig->getHostHeaderName(), $coreProxyConfig->getProtocolHeaderName(),
				$coreProxyConfig->getRemoteAddrHeaderName(), $coreProxyConfig->getTrustedAddrs());
	}

	/**
	 * @param string|null $remoteAddr usually REMOTE_ADDR
	 * @return bool true if requests from this address may set host and protocol through the proxy headers.
	 */
	function isRemoteAddrAccepted(?string $remoteAddr): bool {
		if ($this->trustedAddrs === null) {
			return true;
		}

		if ($remoteAddr === null) {
			return false;
		}

		try {
			$ipAddress = IpAddress::parse($remoteAddr);
		} catch (ParseException $e) {
			return false;
		}

		return $this->isTrustedIpAddress($ipAddress);
	}

	private function isTrustedIpAddress(IpAddress $ipAddress): bool {
		IllegalStateException::assertTrue($this->trustedAddrs !== null);
		foreach ($this->trustedAddrs as $trustedAddr) {
			if ($trustedAddr->contains($ipAddress)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Proxies may append to a header sent by the client instead of overwriting it (e.g.
	 * <code>X-Forwarded-Host: evil.example, www.example.com</code>). Only the rightmost value was set by the proxy in
	 * front of the application, everything left of it may come from the client.
	 *
	 * @param string|null $headerValue value of a proxy header like X-Forwarded-Host or X-Forwarded-Proto
	 * @return string|null the trimmed rightmost value, or null if there is none or it is empty.
	 */
	static function determineHeaderValue(?string $headerValue): ?string {
		if ($headerValue === null) {
			return null;
		}

		$values = explode(',', $headerValue);
		$value = trim(end($values));
		return $value === '' ? null : $value;
	}

	/**
	 * Determines the client address from the value of the remote address header (e.g.
	 * <code>X-Forwarded-For: client, proxy1, proxy2</code>).
	 * @param string $headerValue
	 * @return IpAddress|null the client address, or null if the value contains no usable address.
	 */
	function determineClientAddr(string $headerValue): ?IpAddress {
		$ipAddress = null;
		// TODO:: the right
		foreach (array_reverse(explode(',', $headerValue)) as $addrStr) {
			try {
				$ipAddress = self::parseForwardedAddr($addrStr);
			} catch (ParseException $e) {
				// An invalid entry could hide anything on its left, so nothing beyond it is trusted.
				return null;
			}

			if ($this->trustedAddrs === null || !$this->isTrustedIpAddress($ipAddress)) {
				return $ipAddress;
			}
		}

		// All addresses are trusted proxies: the leftmost one is the nearest to the client.
		return $ipAddress;
	}

	/**
	 *
	 * @throws ParseException
	 */
	private static function parseForwardedAddr(string $addrStr): ?IpAddress {
		$addrStr = trim($addrStr);

		$matches = null;
		// Some proxies add ports (<code>192.0.2.1:1234</code>, <code>[2001:db8::1]:1234</code>).
		if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $addrStr, $matches)
				|| preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $addrStr, $matches)) {
			$addrStr = $matches[1];
		}

		return IpAddress::parse($addrStr);
	}
}
