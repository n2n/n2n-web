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
namespace n2n\web\http\controller;

use n2n\web\http\StatusException;
use n2n\web\http\Response;
use n2n\web\http\ForbiddenException;
use n2n\web\http\controller\impl\ControllingUtils;
use n2n\util\type\TypeUtils;

/**
 * Executes a {@link Controller}: runs the controller interceptors, the prepare methods, the matching action methods
 * and, if no action method matches or a 404 {@link StatusException} is thrown, the notFound method.
 */
class ControllerExecutionProcess {

	public function __construct(private ControllingUtils $cu,
			private ControllerInterpreter $interpreter, private Controller $controller,
			private bool $csrfSettled) {
	}

	/**
	 * @return bool true if the request was handled by the controller, false if no matching method was found.
	 * @throws StatusException
	 */
	public function execute(): bool {
		$this->cu->resetCacheControl();

		$caughtStatusException = null;
		try {
			if (!$this->execPrepare() || $this->execMain()) {
				return true;
			}
		} catch (StatusException $e) {
			if ($e->getStatus() != Response::STATUS_404_NOT_FOUND) {
				throw $e;
			}

			$caughtStatusException = $e;
		}

		try {
			$notFoundInvokerInfos = $this->interpreter->interpret(ControllerInterpreter::DETECT_NOT_FOUND_METHOD);

			if (!empty($notFoundInvokerInfos)) {
				$this->invokeAll($notFoundInvokerInfos);
				return true;
			}
		} catch (StatusException $e) {
			$caughtStatusException = $e;
		}

		if ($caughtStatusException !== null) {
			throw $caughtStatusException;
		}

		return false;
	}

	/**
	 * Runs the controller interceptors and the prepare methods.
	 *
	 * @return bool false if an interceptor blocked the execution, true if the execution should continue.
	 * @throws StatusException
	 */
	private function execPrepare(): bool {
		$controllerInterceptors = $this->interpreter->findControllerInterceptors();
		if (!empty($controllerInterceptors)) {
			if (!$this->csrfSettled && !$this->interpreter->isCsrfProtectionDisabledForController()) {
				throw new ForbiddenException('CSRF protection not settled. Could not execute '
						. get_class(current($controllerInterceptors)));
			}

			if (!$this->cu->intercept(...$controllerInterceptors)) {
				return false;
			}
		}

		$prepareInvokerInfos = $this->interpreter->interpret(ControllerInterpreter::DETECT_PREPARE_METHOD);
		$this->ensureCsrfSettled($prepareInvokerInfos);

		foreach ($prepareInvokerInfos as $prepareInvokerInfo) {
			$this->cu->setInvokerInfo($prepareInvokerInfo);
			if (!$this->cu->intercept(...$prepareInvokerInfo->getInterceptors())) {
				return false;
			}

			$prepareInvokerInfo->getInvoker()->invoke($this->controller);
		}

		return true;
	}

	/**
	 * Runs the action methods which match the request.
	 *
	 * @return bool true if matching action methods were found, false if none matches.
	 * @throws StatusException
	 */
	private function execMain(): bool {
		$invokerInfos = $this->interpreter->interpret(ControllerInterpreter::DETECT_ALL & ~ ControllerInterpreter::DETECT_PREPARE_METHOD);
		if (empty($invokerInfos)) {
			return false;
		}

		$this->ensureCsrfSettled($invokerInfos);

		$this->invokeAll($invokerInfos);
		return true;
	}

	/**
	 * @param InvokerInfo[] $invokerInfos
	 * @throws ForbiddenException if CSRF protection is not settled and not disabled for one of the passed invokers.
	 */
	private function ensureCsrfSettled(array $invokerInfos): void {
		if ($this->csrfSettled) {
			return;
		}

		foreach ($invokerInfos as $invokerInfo) {
			if (!$invokerInfo->isCsrfProtectionDisabled()) {
				throw new ForbiddenException('CSRF protection not settled. Could not execute:'
						. TypeUtils::prettyReflMethName($invokerInfo->getInvoker()->getMethod()));
			}
		}
	}

	/**
	 * @param InvokerInfo[] $invokerInfos
	 */
	private function invokeAll(array $invokerInfos): void {
		foreach ($invokerInfos as $invokerInfo) {
			$this->cu->setInvokerInfo($invokerInfo);

			if (!$this->cu->intercept(...$invokerInfo->getInterceptors())) continue;

			$invokerInfo->getInvoker()->invoke($this->controller);
		}
	}
}
