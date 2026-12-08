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
namespace n2n\web\http\attribute;

/**
 * Disables CSRF protection for the annotated controller method. If a controller class is annotated, CSRF protection
 * is disabled for all of its methods.
 *
 * Pass false to explicitly enable CSRF protection again, e.g. for a method of a controller whose class is annotated
 * with #[CsrfProtectionDisabled] or for a controller which extends such a class. The attribute closest to the method
 * takes precedence.
 */
#[\Attribute(\Attribute::TARGET_CLASS|\Attribute::TARGET_METHOD)]
class CsrfProtectionDisabled {

	public function __construct(private bool $disabled = true) {
	}

	public function isDisabled(): bool {
		return $this->disabled;
	}
}
