<?php

namespace n2n\web\http\csp;

enum PolicyDirective: string {
	case CHILD_SRC = 'child-src';
	case CONNECT_SRC = 'connect-src';
	case DEFAULT_SRC = 'default-src';
	case FONT_SRC = 'font-src';
	case FRAME_SRC = 'frame-src';
	case IMG_SRC = 'img-src';
	case MANIFEST_SRC = 'manifest-src';
	case MEDIA_SRC = 'media-src';
	case OBJECT_SRC = 'object-src';
	case PREFETCH_SRC = 'prefetch-src';
	case SCRIPT_SRC = 'script-src';
	case SCRIPT_SRC_ELEM = 'script-src-elem';
	case SCRIPT_SRC_ATTR = 'script-src-attr';
	case STYLE_SRC = 'style-src';
	case STYLE_SRC_ELEM = 'style-src-elem';
	case STYLE_SRC_ATTR = 'style-src-attr';
	case WORKER_SRC = 'worker-src';
	case FRAME_ANCESTORS = 'frame-ancestors';
	case SANDBOX = 'sandbox';
	case BASE_URI = 'base-uri';
	case FORM_ACTION = 'form-action';
	case REQUIRE_TRUSTED_TYPES_FOR = 'require-trusted-types-for';
	case TRUSTED_TYPES = 'trusted-types';
	case UPGRADE_INSECURE_REQUESTS = 'upgrade-insecure-requests';

	/**
	 * @return bool true if the directive takes a source list (e.g. <code>'self'</code>, hosts, hashes).
	 */
	function isSourceList(): bool {
		return match ($this) {
			self::SANDBOX, self::REQUIRE_TRUSTED_TYPES_FOR, self::TRUSTED_TYPES, self::UPGRADE_INSECURE_REQUESTS
					=> false,
			default => true
		};
	}
}
