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
namespace n2n\impl\web\dispatch\map\val;

use n2n\web\dispatch\map\val\SimplePropertyValidator;
use n2n\util\type\ArgUtils;
use n2n\io\managed\File;
use n2n\util\mime\MimeUtils;

class ValFileExtensions extends SimplePropertyValidator {
	const DEFAULT_ERROR_TEXT_CODE = 'n2n.dispatch.val.ValFileExtensions';

	private $errorMessage;
	private $allowedExtensions;
	private $caseSensitive;
	private $mimeTypeCheck;

	/**
	 * @param array $allowedExtensions
	 * @param mixed $errorMessge
	 * @param bool $caseSensitive
	 * @param bool $mimeTypeChecked if true the mime type detected from the file content must match the
	 * 		mime type registered for its extension ({@see MimeUtils}). Extensions without a registered mime type
	 * 		are not checked.
	 */
	public function __construct(array $allowedExtensions, $errorMessge = null, $caseSensitive = false,
			bool $mimeTypeChecked = true) {
		$this->errorMessage = $errorMessge;
		$this->allowedExtensions = $allowedExtensions;
		$this->caseSensitive = $caseSensitive;
		$this->mimeTypeCheck = $mimeTypeChecked;

		$this->restrictType(array('n2n\impl\web\dispatch\property\FileProperty'));
	}

	protected function validateValue($value) {
		if ($value === null) return;
		ArgUtils::assertTrue($value instanceof File);

		$ext = $value->getOriginalExtension();
		if ($ext !== null && !$this->caseSensitive) $ext = mb_strtolower($ext);

		if ($ext !== null && in_array($ext, $this->allowedExtensions)
				&& (!$this->mimeTypeCheck || $this->mimeTypeMatchesExtension($value, $ext))) {
			return;
		}

		$this->failed($this->errorMessage, self::DEFAULT_ERROR_TEXT_CODE,
				array('allowed_extensions' => implode(', ', $this->allowedExtensions)), 'n2n\impl\web\dispatch');
	}

	private function mimeTypeMatchesExtension(File $file, string $ext): bool {
		$expectedMimeTypes = MimeUtils::getMimeTypesByExtension($ext);
		if (empty($expectedMimeTypes)) {
			return true;
		}

		$mimeType = $file->getFileSource()->getMimeType();

		$mimeType = mb_strtolower(trim(explode(';', $mimeType)[0]));
		foreach ($expectedMimeTypes as $expectedMimeType) {
			if ($mimeType === mb_strtolower($expectedMimeType)) {
				return true;
			}
		}

		return false;
	}
}
