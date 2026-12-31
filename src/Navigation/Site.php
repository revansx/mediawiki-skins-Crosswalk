<?php

namespace Skins\Crosswalk\Navigation;

/**
 * One wiki of the family.
 *
 * @license GPL-3.0-or-later
 */
class Site {

	/**
	 * @param string $id Interwiki prefix
	 * @param string $short
	 * @param string $long
	 * @param string $group Heading in the drop-down
	 * @param bool $isThis
	 * @param string|null $landing Page that choosing the site opens. Empty is the page the reader
	 *  is on, null is that of the current process.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $short,
		public readonly string $long,
		public readonly string $group,
		public readonly bool $isThis,
		public readonly ?string $landing = null
	) {
	}

	public function getFullName(): string {
		return $this->long === '' || $this->long === $this->short ? $this->short : "{$this->short} - {$this->long}";
	}
}
