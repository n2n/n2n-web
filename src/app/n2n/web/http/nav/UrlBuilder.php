<?php
/*
 * Copyright (c) 2012-2016, Hofmänner New Media.
 * DO NOT ALTER OR REMOVE COPYRIGHT NOTICES OR THIS FILE HEADER.
 *
 * This file is part of the N2N FRAMEWORK.
 *
 * The N2N FRAMEWORK is free software: you can redistribute it and/or modify it under the terms of
 * the GNU Lesser General Public License as published by the Free Software Foundation, either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * N2N is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details: http://www.gnu.org/licenses/
 *
 * The following people participated in this project:
 *
 * Andreas von Burg.....: Architect, Lead Developer
 * Bert Hofmänner.......: Idea, Frontend UI, Community Leader, Marketing
 * Thomas Günther.......: Developer, Hangar
 */
namespace n2n\web\http\nav;

use n2n\web\http\controller\ControllerContext;
use n2n\util\uri\Url;
use n2n\core\container\N2nContext;
use n2n\util\uri\Linkable;
use n2n\util\uri\UnavailableUrlException;

class UrlBuilder {
	/**
	 * Schemes which are allowed by default. Urls without scheme (relative urls) are always allowed.
	 */
	const DEFAULT_ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

	/**
	 * @param mixed $arg
	 * @param N2nContext $n2nContext
	 * @param ControllerContext $controllerContext
	 * @param string $suggestedLabel
	 * @param string[]|null $allowedSchemes see {@see self::buildUrl()}
	 * @throws UnavailableUrlException
	 * @throws \InvalidArgumentException
	 * @return string
	 * @deprecated use {@see self::buildUrl()} and convert the result to a string.
	 */
	public static function buildUrlStr($arg, ?N2nContext $n2nContext = null,
			?ControllerContext $controllerContext = null, ?string &$suggestedLabel = null,
			?array $allowedSchemes = self::DEFAULT_ALLOWED_SCHEMES): string {
		return (string) self::buildUrl($arg, $n2nContext, $controllerContext, $suggestedLabel, $allowedSchemes);
	}

	/**
	 * @param string|UrlComposer|Linkable $arg
	 * @param N2nContext $n2nContext
	 * @param ControllerContext $controllerContext
	 * @param string $suggestedLabel
	 * @param string[]|null $allowedSchemes schemes the url may have (case-insensitive). Urls without scheme
	 * 		(relative urls) are always allowed. Pass null to disable the check.
	 * @throws UnavailableUrlException
	 * @throws \InvalidArgumentException if the url is invalid or its scheme is not allowed.
	 * @return Url
	 */
	public static function buildUrl($arg, ?N2nContext $n2nContext = null,
			?ControllerContext $controllerContext = null, ?string &$suggestedLabel = null,
			?array $allowedSchemes = self::DEFAULT_ALLOWED_SCHEMES): Url {
		if ($arg === null) {
			throw new UnavailableUrlException(false);
		}

		if ($arg instanceof UrlComposer && $n2nContext !== null) {
			$url = $arg->toUrl($n2nContext, $controllerContext, $suggestedLabel);
		} else if ($arg instanceof Linkable) {
			$url = $arg->toUrl($suggestedLabel);
		} else {
			$url = Url::create($arg, true);
		}

		self::valScheme($url, $allowedSchemes);

		return $url;
	}

	/**
	 * @param Url $url
	 * @param string[]|null $allowedSchemes
	 * @throws \InvalidArgumentException
	 */
	private static function valScheme(Url $url, ?array $allowedSchemes): void {
		if ($allowedSchemes === null || !$url->hasScheme()) {
			return;
		}

		$scheme = mb_strtolower($url->getScheme());
		foreach ($allowedSchemes as $allowedScheme) {
			if ($scheme === mb_strtolower($allowedScheme)) {
				return;
			}
		}

		throw new \InvalidArgumentException('Url scheme \'' . $url->getScheme() . '\' is not allowed. Allowed schemes: '
				. implode(', ', $allowedSchemes));
	}
}
