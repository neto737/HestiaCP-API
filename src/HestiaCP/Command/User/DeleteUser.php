<?php

declare(strict_types=1);

namespace neto737\HestiaCP\Command\User;

use neto737\HestiaCP\Command\ProcessCommand;

class DeleteUser extends ProcessCommand {

	/**
	 * @param bool|null $restart       Restart the web and DNS servers, or null for HestiaCP's default
	 * @param bool|null $deleteBackups Delete the user's backups too, or null for HestiaCP's default (keep them).
	 *                                 Needs HestiaCP 1.10.10 or later; older versions ignore it and keep the backups.
	 */
	public function __construct(
		private readonly string $user,
		private readonly ?bool $restart = null,
		private readonly ?bool $deleteBackups = null
	) {}

	public function getName(): string {
		return 'v-delete-user';
	}

	public function getRequestParams(): array {
		return $this->positional([
			$this->user,
			$this->restart === null ? null : $this->convertBool($this->restart),
			$this->deleteBackups === null ? null : $this->convertBool($this->deleteBackups)
		]);
	}
}
