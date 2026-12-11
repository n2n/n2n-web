<?php

namespace n2n\web\http;

use n2n\core\config\WebConfig;
use n2n\util\net\Cidr;
use n2n\util\net\IpAddress;
use n2n\util\ex\ParseException;
use n2n\util\type\ArgUtils;

/**
 * Describes a reverse proxy in front of the application, whose headers determine host and protocol of the
 * request (see {@see VarsRequest}).
 */
class ProxyConfig {

	/**
	 * @param string $hostHeaderName name of the http header which contains the host, e.g. X-FORWARDED-HOST
	 * 		(case-insensitive)
	 * @param string $protocolHeaderName name of the http header which contains the protocol, e.g.
	 * 		X-FORWARDED-PROTO (case-insensitive)
	 * @param Cidr[]|null $trustedAddrs addresses of the proxies. Null means no restriction: the headers of every
	 * 		request are trusted.
	 */
	function __construct(public readonly string $hostHeaderName = WebConfig::PROXY_HOST_HEADER_NAME_DEFAULT,
			public readonly string $protocolHeaderName = WebConfig::PROXY_PROTOCOL_HEADER_NAME_DEFAULT,
			public readonly ?array $trustedAddrs = WebConfig::PROXY_TRUSTED_ADDRS_DEFAULT) {
		ArgUtils::valArray($this->trustedAddrs, Cidr::class, true);
	}

	/**
	 * @return ProxyConfig|null null if the proxy is not enabled.
	 */
	static function fromWebConfig(WebConfig $webConfig): ?ProxyConfig {
		if (!$webConfig->isProxyEnabled()) {
			return null;
		}

		return new ProxyConfig($webConfig->getProxyHostHeaderName(), $webConfig->getProxyProtocolHeaderName(),
				$webConfig->getProxyTrustedAddrs());
	}

	/**
	 * @param string|null $remoteAddr usually REMOTE_ADDR
	 * @return bool true if requests from this address may set host and protocol through the proxy headers.
	 */
	function isTrusted(?string $remoteAddr): bool {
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

		foreach ($this->trustedAddrs as $trustedAddr) {
			if ($trustedAddr->contains($ipAddress)) {
				return true;
			}
		}

		return false;
	}
}
