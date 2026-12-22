<?php

namespace n2n\web\http\controller;

use PHPUnit\Framework\TestCase;
use n2n\web\http\mock\MockedStringBackedEnum;
use n2n\web\http\StatusException;
use n2n\web\http\mock\MockedPureEnum;
use DateTimeImmutable;
use n2n\spec\valobj\err\IllegalValueException;
use InvalidArgumentException;
use n2n\web\http\controller\mock\MockedBoolValueObject;
use n2n\web\http\controller\mock\MockedIntValueObject;
use n2n\web\http\controller\mock\MockedFloatValueObject;
use n2n\web\http\controller\mock\MockedStringValueObject;
use n2n\web\http\controller\mock\MockedSecretValueObject;

class ParamTest extends TestCase {
	protected function setUp(): void {
	}

	/**
	 * @throws StatusException
	 */
	function testToBackedEnum() {
		$this->assertEquals(MockedStringBackedEnum::VALUE1,
				(new ParamGet('value-1'))->toEnum(MockedStringBackedEnum::cases()));

		$this->expectException(StatusException::class);
		(new ParamGet('VALUE1'))->toEnum(MockedStringBackedEnum::cases());

	}

	/**
	 * @throws StatusException
	 */
	function testToPseudoEnum() {
		$this->assertEquals('v1', (new ParamGet('v1'))->toEnum(['v1', 'v2']));

		$this->expectException(StatusException::class);
		(new ParamGet('v3'))->toEnum(['v1', 'v2']);
	}

	/**
	 * @throws StatusException
	 */
	function testToPureEnum() {
		$this->assertEquals(MockedPureEnum::CASE1,
				(new ParamGet('CASE1'))->toEnum(MockedPureEnum::cases()));

		$this->expectException(StatusException::class);
		(new ParamGet('CASE3'))->toEnum(MockedPureEnum::cases());

	}

	/**
	 * @throws StatusException
	 */
	function testParseDateTimeImmutable() {
		$this->assertEquals(new DateTimeImmutable('2024-11-17 23:00:00'),
				(new ParamGet('2024-11-17 23:00:00'))->parseDateTimeImmutable());

		$this->expectException(StatusException::class);
		(new ParamGet('2024-11-17'))->parseDateTimeImmutable();

	}

	/**
	 * @throws StatusException
	 */
	function testToBoolValueObject() {
		$this->assertEquals(new MockedBoolValueObject(true),
				(new ParamGet('1')->toBoolValueObject(MockedBoolValueObject::class)));
		$this->assertEquals(new MockedBoolValueObject(false),
				(new ParamGet('0')->toBoolValueObject(MockedBoolValueObject::class)));
		$this->expectException(StatusException::class);
		(new ParamGet('10')->toBoolValueObject(MockedBoolValueObject::class));
	}

	/**
	 * @throws StatusException
	 * @throws IllegalValueException
	 */
	function testToIntValueObject() {
		$this->assertEquals(new MockedIntValueObject(10),
				(new ParamGet('10')->toIntValueObject(MockedIntValueObject::class)));
		$this->expectException(StatusException::class);
		(new ParamGet('10.5')->toIntValueObject(MockedIntValueObject::class));
	}

	/**
	 * @throws StatusException
	 * @throws IllegalValueException
	 */
	function testToFloatValueObject() {
		$this->assertEquals(new MockedFloatValueObject(10.5),
				(new ParamGet('10.5')->toFloatValueObject(MockedFloatValueObject::class)));
		$this->expectException(StatusException::class);
		(new ParamGet('10.5.5')->toFloatValueObject(MockedFloatValueObject::class));
	}

	/**
	 * @throws StatusException
	 */
	function testToStringValueObject() {
		$this->assertEquals(new MockedStringValueObject('blubb'),
				(new ParamGet('blubb')->toStringValueObject(MockedStringValueObject::class)));
		$this->expectException(StatusException::class);
		$this->expectExceptionMessage('Value type not allowed with constraints');
		(new ParamGet(['aa'])->toStringValueObject(MockedStringValueObject::class));
	}

	/**
	 * @throws StatusException
	 */
	function testToValueObjectExpectExceptionBecauseMissingImplementation() {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Class must implement');
		(new ParamGet('blubb')->toStringValueObject(MockedIntValueObject::class));
	}

	/**
	 * @throws StatusException
	 */
	function testToValueObjectExpectExceptionBecauseInvalidClassName() {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Invalid value object class name passed');
		(new ParamGet('blubb')->toStringValueObject('missingClass'));
	}

	/**
	 * @throws StatusException
	 */
	function testToValueObjectExpectExceptionBecauseInvalidClass() {
		$this->expectException(StatusException::class);
		$this->expectExceptionMessage('you need to provide the correct secret value');
		(new ParamGet('blubb')->toStringValueObject(MockedSecretValueObject::class));
	}


	function testInvalidUtf8() {
		$param = new ParamGet("ab\xff");

		$this->assertNull($param->getValue());
		$this->assertSame("ab\xff", $param->getRawValue());
		$this->assertSame('', (string) $param);
		$this->assertFalse($param->isNotEmptyString());
		$this->assertFalse($param->isEmptyString());
		$this->assertFalse($param->isNumeric());

		try {
			$param->toIntOrNull();
			$this->fail('StatusException expected');
		} catch (StatusException $e) {
		}

		try {
			$param->toNotEmptyString();
			$this->fail('StatusException expected');
		} catch (StatusException $e) {
		}

		try {
			$param->toIntOrReject();
			$this->fail('StatusException expected');
		} catch (StatusException $e) {
		}

		$this->expectException(StatusException::class);
		$param->parseJson();
	}

	function testToString() {
		$this->assertSame('Grüezi', (new ParamGet('Grüezi'))->toString());
		$this->assertSame("a\tb\r\n", (new ParamGet("a\tb\r\n"))->toString());
		$this->assertSame('', (new ParamGet(''))->toString());

		foreach (["ab\xff", "a\0b", "a\x1bb", ['a']] as $rawValue) {
			try {
				(new ParamGet($rawValue))->toString(400);
				$this->fail('StatusException expected');
			} catch (StatusException $e) {
				$this->assertSame(400, $e->getStatus());
			}
		}
	}

	function testToCleanString() {
		$this->assertSame('Grüezi', (new ParamGet('Grüezi'))->toCleanString());
		$this->assertSame("a\tb\r\n", (new ParamGet("a\tb\r\n"))->toCleanString());
		$this->assertSame('', (new ParamGet(''))->toCleanString());

		foreach (["ab\xff", "a\0b", "a\x1bb", ['a']] as $rawValue) {
			try {
				(new ParamGet($rawValue))->toCleanString(400);
				$this->fail('StatusException expected');
			} catch (StatusException $e) {
				$this->assertSame(400, $e->getStatus());
			}
		}
	}

	function testEmptyString() {
		$param = new ParamGet('');

		$this->assertTrue($param->isEmptyString());
		$this->assertFalse($param->isNotEmptyString());
		$this->assertNull($param->toIntOrNull());
		$this->assertNull($param->toFloatOrNull());
		$this->assertNull($param->toNotEmptyStringOrNull());

		$this->assertFalse((new ParamGet(' '))->isEmptyString());
	}

	function testNonPrintablesRejected() {
		$param = new ParamGet("a\0b");

		$this->assertFalse($param->isNotEmptyString());
		$this->assertSame('ab', $param->getValue());
		$this->assertSame('ab', (string) $param);

		foreach (['toNotEmptyString', 'toNotEmptyStringOrNull', 'splitToStringArray', 'parseJson'] as $method) {
			try {
				$param->$method();
				$this->fail('StatusException expected: ' . $method);
			} catch (StatusException $e) {
			}
		}
	}

	function testToCleanStringArray() {
		$this->assertSame(['a' => 'Grüezi', 'b' => "x\ty"],
				(new ParamGet(['a' => 'Grüezi', 'b' => "x\ty"]))->toCleanStringArray());
		$this->assertSame(['a', 'b'], (new ParamGet(['a', 'b']))->toStringArray());

		foreach (['a', ['a' => "x\0y"], ["a\0" => 'x'], ['a' => "x\xff"], ['a' => ['nested']]] as $rawValue) {
			try {
				(new ParamGet($rawValue))->toCleanStringArray(400);
				$this->fail('StatusException expected');
			} catch (StatusException $e) {
				$this->assertSame(400, $e->getStatus());
			}
		}
	}

	function testToNotEmptyStringArray() {
		$this->assertSame(['a', 'b'], (new ParamGet(['a', 'b']))->toNotEmptyStringArray());

		foreach ([['a', ''], ['a', "\0"], 'a'] as $rawValue) {
			try {
				(new ParamGet($rawValue))->toNotEmptyStringArray();
				$this->fail('StatusException expected');
			} catch (StatusException $e) {
			}
		}
	}

	function testToIntArray() {
		$this->assertSame(['a' => 1, 'b' => 2], (new ParamGet(['a' => '1', 'b' => '2']))->toIntArray());

		foreach ([['1', "2\0"], ["a\0" => '1'], ['1', 'x'], '1'] as $rawValue) {
			try {
				(new ParamGet($rawValue))->toIntArray();
				$this->fail('StatusException expected');
			} catch (StatusException $e) {
			}
		}
	}

	function testToArray() {
		$this->assertSame(['a' => ['b' => 'c']], (new ParamGet(['a' => ['b' => 'c']]))->toArray());

		$this->expectException(StatusException::class);
		(new ParamGet(['a' => ['b' => "c\0"]]))->toArray();
	}
}

