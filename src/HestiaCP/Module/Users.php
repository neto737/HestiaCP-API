<?php

declare(strict_types=1);

namespace neto737\HestiaCP\Module;

use neto737\HestiaCP\Command\User\AddUser;
use neto737\HestiaCP\Command\User\ChangeUserContact;
use neto737\HestiaCP\Command\User\ChangeUserPackage;
use neto737\HestiaCP\Command\User\ChangeUserPassword;
use neto737\HestiaCP\Command\User\SuspendUser;
use neto737\HestiaCP\Command\User\UnsuspendUser;
use neto737\HestiaCP\Command\User\DeleteUser;
use neto737\HestiaCP\Command\User\ListUser;
use neto737\HestiaCP\Command\User\ListUsers;
use neto737\HestiaCP\Command\User\ListUserStats;
use neto737\HestiaCP\Command\User\BackupUsers;
use neto737\HestiaCP\Command\User\ChangeUserName;
use neto737\HestiaCP\Command\User\ChangeUserShell;
use neto737\HestiaCP\Command\User\ChangeUserLanguage;
use neto737\HestiaCP\Command\User\ChangeUserRole;

class Users extends Module {

	/**
	 * This function to obtain the list of all system users.
	 *
	 * @return array<mixed>
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function list(): array {
		return $this->client->send(new ListUsers());
	}

	/**
	 * This function to obtain user parameters.
	 *
	 * @param string $user
	 * @return array<mixed>
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function detail(string $user): array {
		return $this->client->send(new ListUser($user));
	}

	/**
	 * This function obtains the monthly usage statistics of a user, keyed by date.
	 *
	 * @param string $user
	 * @return array<mixed>
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function stats(string $user): array {
		return $this->client->send(new ListUserStats($user));
	}

	/**
	 * This function changes user's password and updates RKEY value.
	 *
	 * @param string $user
	 * @param string $password
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changePassword(string $user, #[\SensitiveParameter] string $password): bool {
		return $this->client->send(new ChangeUserPassword($user, $password));
	}

	/**
	 * This function changes user's contact email.
	 *
	 * @param string $user
	 * @param string $email
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changeContact(string $user, string $email): bool {
		return $this->client->send(new ChangeUserContact($user, $email));
	}

	/**
	 * This function changes user's hosting package.
	 *
	 * @param string $user
	 * @param string $package
	 * @param bool   $force   Change the package even if the user's current usage exceeds its limits
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changePackage(string $user, string $package, bool $force = false): bool {
		return $this->client->send(new ChangeUserPackage($user, $package, $force));
	}

	/**
	 * This function creates new user account.
	 *
	 * @param string 	  $user
	 * @param string 	  $password
	 * @param string 	  $email
	 * @param string|null $package
	 * @param string|null $name
	 * @param string|null $lastname
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function add(string $user, #[\SensitiveParameter] string $password, string $email, ?string $package = null, ?string $name = null, ?string $lastname = null): bool {
		return $this->client->send(new AddUser($user, $password, $email, $package, $name, $lastname));
	}

	/**
	 * This function suspends a certain user and all his objects.
	 *
	 * @param string $user
	 * @param bool 	 $restart
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function suspend(string $user, bool $restart = false): bool {
		return $this->client->send(new SuspendUser($user, $restart));
	}

	/**
	 * This function unsuspends user and all his objects.
	 *
	 * @param string $user
	 * @param bool $restart
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function unsuspend(string $user, bool $restart = false): bool {
		return $this->client->send(new UnsuspendUser($user, $restart));
	}

	/**
	 * This function deletes a certain user and all his resources such as domains, databases, cron jobs, etc.
	 * The user's backups are kept, unless $deleteBackups is true.
	 *
	 * @param string    $user
	 * @param bool|null $restart       Restart the web and DNS servers, or null for HestiaCP's default
	 * @param bool|null $deleteBackups Delete the user's backups too, or null for HestiaCP's default (keep them).
	 *                                 Needs HestiaCP 1.10.10 or later; older versions ignore it and keep the backups.
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function delete(string $user, ?bool $restart = null, ?bool $deleteBackups = null): bool {
		return $this->client->send(new DeleteUser($user, $restart, $deleteBackups));
	}

	/**
	 * This function backups all system users.
	 *
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function backup(): bool {
		return $this->client->send(new BackupUsers());
	}

	/**
	 * This function changes user's first and last name.
	 *
	 * @param string      $user
	 * @param string      $name
	 * @param string|null $lastname
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changeName(string $user, string $name, ?string $lastname = null): bool {
		return $this->client->send(new ChangeUserName($user, $name, $lastname));
	}

	/**
	 * This function changes user's system shell, which decides whether the user can log in with SSH.
	 *
	 * @param string $user
	 * @param string $shell e.g. nologin, bash or sh
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changeShell(string $user, string $shell): bool {
		return $this->client->send(new ChangeUserShell($user, $shell));
	}

	/**
	 * This function changes the language of user's control panel.
	 *
	 * @param string $user
	 * @param string $language Language code, e.g. en or de
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changeLanguage(string $user, string $language): bool {
		return $this->client->send(new ChangeUserLanguage($user, $language));
	}

	/**
	 * This function changes user's role.
	 *
	 * @param string $user
	 * @param string $role user, admin or dns-cluster
	 * @return bool
	 * @throws \neto737\HestiaCP\Exceptions\ClientException
	 * @throws \neto737\HestiaCP\Exceptions\ProcessException
	 */
	public function changeRole(string $user, string $role): bool {
		return $this->client->send(new ChangeUserRole($user, $role));
	}
}
