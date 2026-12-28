<?php

namespace Skins\Crosswalk\Navigation;

/**
 * One wiki of the family.
 *
 * @license GPL-3.0-or-later
 */
class Site {

	public function __construct(
		public readonly string $id,
		public readonly string $short,
		public readonly string $long,
		public readonly string $group,
		public readonly bool $isThis
	) {
	}

	public function getFullName(): string {
		return $this->long === '' || $this->long === $this->short ? $this->short : "{$this->short} - {$this->long}";
	}
}
