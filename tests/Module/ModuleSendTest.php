<?php

declare(strict_types=1);

namespace neto737\HestiaCP\Tests\Module;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use neto737\HestiaCP\Client;
use neto737\HestiaCP\Module\Backups;
use neto737\HestiaCP\Module\Crons;
use neto737\HestiaCP\Module\Databases;
use neto737\HestiaCP\Module\Dns;
use neto737\HestiaCP\Module\Mails;
use neto737\HestiaCP\Module\Packages;
use neto737\HestiaCP\Module\Users;
use neto737\HestiaCP\Module\Webs;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;

/**
 * Calls every module method through a mocked client and checks the request it sends and the value it returns.
 * Arguments use distinct values (and non-default booleans) so a swapped or dropped argument fails here.
 *
 * @phpstan-type HistoryEntry array{request: RequestInterface, options: array<array-key, mixed>}
 * @phpstan-type ModuleCall \Closure(Client): mixed
 */
class ModuleSendTest extends \PHPUnit\Framework\TestCase {

	private const string LIST_BODY = '{"first": {"NAME": "First"}, "second": {"NAME": "Second"}}';

	/** @var array<array-key, HistoryEntry> */
	private array $history = [];

	private function createClient(Response ...$responses): Client {
		$this->history = [];
		$stack = HandlerStack::create(new MockHandler($responses));
		$stack->push(Middleware::tap(function (RequestInterface $request, array $options): void {
			$this->history[] = ['request' => $request, 'options' => $options];
		}));

		// a legacy hash, because with an access key every command is sent with returncode=no, and
		// returncode=yes here shows that the method runs a command that returns its exit code
		return Client::simpleFactory('https://someHost', 'API_KEY', null, ['handler' => $stack]);
	}

	/**
	 * @param array<string, string> $args
	 * @param 'yes'|'no' $returnCode
	 */
	private function assertRequest(string $cmd, array $args, string $returnCode): void {
		$this->assertCount(1, $this->history);

		parse_str((string) $this->history[0]['request']->getBody(), $params);
		$this->assertSame(['hash' => 'API_KEY'] + $args + ['returncode' => $returnCode, 'cmd' => $cmd], $params);
	}

	/**
	 * Methods that run a command and return true on success.
	 *
	 * @return iterable<string, array{ModuleCall, string, array<string, string>}>
	 */
	public static function processProvider(): iterable {
		yield 'Users::add' => [
			fn (Client $c) => $c->getModuleUser()->add('bob', 'secret', 'bob@example.com', 'gold', 'Bob', 'Smith'),
			'v-add-user',
			['arg1' => 'bob', 'arg2' => 'secret', 'arg3' => 'bob@example.com', 'arg4' => 'gold', 'arg5' => 'Bob', 'arg6' => 'Smith']
		];
		yield 'Users::changePassword' => [
			fn (Client $c) => $c->getModuleUser()->changePassword('bob', 'secret'),
			'v-change-user-password',
			['arg1' => 'bob', 'arg2' => 'secret']
		];
		yield 'Users::changeContact' => [
			fn (Client $c) => $c->getModuleUser()->changeContact('bob', 'bob@example.com'),
			'v-change-user-contact',
			['arg1' => 'bob', 'arg2' => 'bob@example.com']
		];
		yield 'Users::changePackage' => [
			fn (Client $c) => $c->getModuleUser()->changePackage('bob', 'gold', true),
			'v-change-user-package',
			['arg1' => 'bob', 'arg2' => 'gold', 'arg3' => 'yes']
		];
		yield 'Users::suspend' => [
			fn (Client $c) => $c->getModuleUser()->suspend('bob', true),
			'v-suspend-user',
			['arg1' => 'bob', 'arg2' => 'yes']
		];
		yield 'Users::unsuspend' => [
			fn (Client $c) => $c->getModuleUser()->unsuspend('bob', true),
			'v-unsuspend-user',
			['arg1' => 'bob', 'arg2' => 'yes']
		];
		yield 'Users::delete' => [
			fn (Client $c) => $c->getModuleUser()->delete('bob', false, true),
			'v-delete-user',
			['arg1' => 'bob', 'arg2' => 'no', 'arg3' => 'yes']
		];
		yield 'Users::backup' => [
			fn (Client $c) => $c->getModuleUser()->backup(),
			'v-backup-users',
			[]
		];

		yield 'Backups::backup' => [
			fn (Client $c) => $c->getModuleBackup('alice')->backup(false),
			'v-backup-user',
			['arg1' => 'alice', 'arg2' => 'no']
		];
		yield 'Backups::delete' => [
			fn (Client $c) => $c->getModuleBackup('alice')->delete('alice.2026-10-15.tar'),
			'v-delete-user-backup',
			['arg1' => 'alice', 'arg2' => 'alice.2026-10-15.tar']
		];
		yield 'Backups::deleteExclusions' => [
			fn (Client $c) => $c->getModuleBackup('alice')->deleteExclusions('web'),
			'v-delete-user-backup-exclusions',
			['arg1' => 'alice', 'arg2' => 'web']
		];

		yield 'Databases::add' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->add('alice_db', 'alice_dbuser', 'secret', 'pgsql', 'db2.example.com', 'LATIN1'),
			'v-add-database',
			['arg1' => 'alice', 'arg2' => 'alice_db', 'arg3' => 'alice_dbuser', 'arg4' => 'secret', 'arg5' => 'pgsql', 'arg6' => 'db2.example.com', 'arg7' => 'LATIN1']
		];
		yield 'Databases::changePassword' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->changePassword('alice_db', 'secret'),
			'v-change-database-password',
			['arg1' => 'alice', 'arg2' => 'alice_db', 'arg3' => 'secret']
		];
		yield 'Databases::suspend' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->suspend('alice_db'),
			'v-suspend-database',
			['arg1' => 'alice', 'arg2' => 'alice_db']
		];
		yield 'Databases::unsuspend' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->unsuspend('alice_db'),
			'v-unsuspend-database',
			['arg1' => 'alice', 'arg2' => 'alice_db']
		];
		yield 'Databases::delete' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->delete('alice_db'),
			'v-delete-database',
			['arg1' => 'alice', 'arg2' => 'alice_db']
		];
		yield 'Databases::deleteDatabases' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->deleteDatabases(),
			'v-delete-databases',
			['arg1' => 'alice']
		];

		yield 'Crons::addJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->addJob('0', '3', '1', '2', '1-5', 'uptime', 12, true),
			'v-add-cron-job',
			['arg1' => 'alice', 'arg2' => '0', 'arg3' => '3', 'arg4' => '1', 'arg5' => '2', 'arg6' => '1-5', 'arg7' => 'uptime', 'arg8' => '12', 'arg9' => 'yes']
		];
		yield 'Crons::changeJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->changeJob(12, '0', '3', '1', '2', '1-5', 'uptime'),
			'v-change-cron-job',
			['arg1' => 'alice', 'arg2' => '12', 'arg3' => '0', 'arg4' => '3', 'arg5' => '1', 'arg6' => '2', 'arg7' => '1-5', 'arg8' => 'uptime']
		];
		yield 'Crons::suspendJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->suspendJob(12, true),
			'v-suspend-cron-job',
			['arg1' => 'alice', 'arg2' => '12', 'arg3' => 'yes']
		];
		yield 'Crons::unsuspendJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->unsuspendJob(12, false),
			'v-unsuspend-cron-job',
			['arg1' => 'alice', 'arg2' => '12', 'arg3' => 'no']
		];
		yield 'Crons::deleteJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->deleteJob(12, true),
			'v-delete-cron-job',
			['arg1' => 'alice', 'arg2' => '12', 'arg3' => 'yes']
		];

		yield 'Dns::addDomain' => [
			fn (Client $c) => $c->getModuleDns('alice')->addDomain('example.com', '192.0.2.10', ['ns1.example.org', 'ns2.example.org', 'ns3.example.org'], true, true),
			'v-add-dns-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '192.0.2.10', 'arg4' => 'ns1.example.org', 'arg5' => 'ns2.example.org', 'arg6' => 'ns3.example.org', 'arg7' => '', 'arg8' => '', 'arg9' => '', 'arg10' => '', 'arg11' => '', 'arg12' => 'yes', 'arg13' => 'yes']
		];
		yield 'Dns::deleteDomain' => [
			fn (Client $c) => $c->getModuleDns('alice')->deleteDomain('example.com', true),
			'v-delete-dns-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Dns::suspendDomain' => [
			fn (Client $c) => $c->getModuleDns('alice')->suspendDomain('example.com'),
			'v-suspend-dns-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Dns::unsuspendDomain' => [
			fn (Client $c) => $c->getModuleDns('alice')->unsuspendDomain('example.com'),
			'v-unsuspend-dns-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Dns::changeDomainIp' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainIp('example.com', '192.0.2.20', true),
			'v-change-dns-domain-ip',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '192.0.2.20', 'arg4' => 'yes']
		];
		yield 'Dns::changeDomainTtl' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainTtl('example.com', 3600, true),
			'v-change-dns-domain-ttl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '3600', 'arg4' => 'yes']
		];
		yield 'Dns::changeDomainExpiration' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainExpiration('example.com', '2027-10-18'),
			'v-change-dns-domain-exp',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '2027-10-18']
		];
		yield 'Dns::changeDomainSoa' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainSoa('example.com', 'ns1.example.org', true),
			'v-change-dns-domain-soa',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'ns1.example.org', 'arg4' => 'yes']
		];
		yield 'Dns::changeDomainTemplate' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainTemplate('example.com', 'gmail', true),
			'v-change-dns-domain-tpl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'gmail', 'arg4' => 'yes']
		];
		yield 'Dns::changeDomainDnssec' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeDomainDnssec('example.com', true),
			'v-change-dns-domain-dnssec',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Dns::addRecord' => [
			fn (Client $c) => $c->getModuleDns('alice')->addRecord('example.com', '@', 'MX', 'mail.example.com', 20, 30, true, 300),
			'v-add-dns-record',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '@', 'arg4' => 'MX', 'arg5' => 'mail.example.com', 'arg6' => '20', 'arg7' => '30', 'arg8' => 'yes', 'arg9' => '300']
		];
		yield 'Dns::changeRecord' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeRecord('example.com', 30, '@', 'MX', 'mail.example.com', 20, true, 300),
			'v-change-dns-record',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '30', 'arg4' => '@', 'arg5' => 'MX', 'arg6' => 'mail.example.com', 'arg7' => '20', 'arg8' => 'yes', 'arg9' => '300']
		];
		yield 'Dns::changeRecordId' => [
			fn (Client $c) => $c->getModuleDns('alice')->changeRecordId('example.com', 30, 31, true),
			'v-change-dns-record-id',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '30', 'arg4' => '31', 'arg5' => 'yes']
		];
		yield 'Dns::suspendRecord' => [
			fn (Client $c) => $c->getModuleDns('alice')->suspendRecord('example.com', 30),
			'v-suspend-dns-record',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '30']
		];
		yield 'Dns::unsuspendRecord' => [
			fn (Client $c) => $c->getModuleDns('alice')->unsuspendRecord('example.com', 30),
			'v-unsuspend-dns-record',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '30']
		];
		yield 'Dns::deleteRecord' => [
			fn (Client $c) => $c->getModuleDns('alice')->deleteRecord('example.com', 30, true),
			'v-delete-dns-record',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '30', 'arg4' => 'yes']
		];

		yield 'Mails::addAccount' => [
			fn (Client $c) => $c->getModuleMail('alice')->addAccount('example.com', 'info', 'secret', 2048),
			'v-add-mail-account',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'secret', 'arg5' => '2048']
		];
		yield 'Mails::changeAccountPassword' => [
			fn (Client $c) => $c->getModuleMail('alice')->changeAccountPassword('example.com', 'info', 'secret'),
			'v-change-mail-account-password',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'secret']
		];
		yield 'Mails::suspendAccount' => [
			fn (Client $c) => $c->getModuleMail('alice')->suspendAccount('example.com', 'info'),
			'v-suspend-mail-account',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];
		yield 'Mails::unsuspendAccount' => [
			fn (Client $c) => $c->getModuleMail('alice')->unsuspendAccount('example.com', 'info'),
			'v-unsuspend-mail-account',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];
		yield 'Mails::deleteAccount' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteAccount('example.com', 'info'),
			'v-delete-mail-account',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];
		yield 'Mails::addDomain' => [
			fn (Client $c) => $c->getModuleMail('alice')->addDomain('example.com', false, true, false, 1024, true, true, 'sel'),
			'v-add-mail-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'no', 'arg4' => 'yes', 'arg5' => 'no', 'arg6' => '1024', 'arg7' => 'yes', 'arg8' => 'yes', 'arg9' => 'sel']
		];
		yield 'Mails::suspendDomain' => [
			fn (Client $c) => $c->getModuleMail('alice')->suspendDomain('example.com'),
			'v-suspend-mail-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Mails::unsuspendDomain' => [
			fn (Client $c) => $c->getModuleMail('alice')->unsuspendDomain('example.com'),
			'v-unsuspend-mail-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Mails::deleteDomain' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteDomain('example.com'),
			'v-delete-mail-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Mails::addAccountAlias' => [
			fn (Client $c) => $c->getModuleMail('alice')->addAccountAlias('example.com', 'info', 'sales'),
			'v-add-mail-account-alias',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'sales']
		];
		yield 'Mails::deleteAccountAlias' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteAccountAlias('example.com', 'info', 'sales'),
			'v-delete-mail-account-alias',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'sales']
		];
		yield 'Mails::addAccountForward' => [
			fn (Client $c) => $c->getModuleMail('alice')->addAccountForward('example.com', 'info', 'bob@example.org'),
			'v-add-mail-account-forward',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'bob@example.org']
		];
		yield 'Mails::deleteAccountForward' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteAccountForward('example.com', 'info', 'bob@example.org'),
			'v-delete-mail-account-forward',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'bob@example.org']
		];
		yield 'Mails::addAccountForwardOnly' => [
			fn (Client $c) => $c->getModuleMail('alice')->addAccountForwardOnly('example.com', 'info'),
			'v-add-mail-account-fwd-only',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];
		yield 'Mails::deleteAccountForwardOnly' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteAccountForwardOnly('example.com', 'info'),
			'v-delete-mail-account-fwd-only',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];
		yield 'Mails::addAccountAutoreply' => [
			fn (Client $c) => $c->getModuleMail('alice')->addAccountAutoreply('example.com', 'info', 'Away until Monday.'),
			'v-add-mail-account-autoreply',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'Away until Monday.']
		];
		yield 'Mails::deleteAccountAutoreply' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteAccountAutoreply('example.com', 'info'),
			'v-delete-mail-account-autoreply',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info']
		];

		yield 'Webs::addDomain' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomain('example.com', '10.0.0.1', 'www.example.com', 'jpg,png', true),
			'v-add-web-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '10.0.0.1', 'arg4' => 'yes', 'arg5' => 'www.example.com', 'arg6' => 'jpg,png']
		];
		yield 'Webs::suspendDomain' => [
			fn (Client $c) => $c->getModuleWeb('alice')->suspendDomain('example.com', true),
			'v-suspend-web-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::unsuspendDomain' => [
			fn (Client $c) => $c->getModuleWeb('alice')->unsuspendDomain('example.com', true),
			'v-unsuspend-web-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::deleteDomain' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomain('example.com'),
			'v-delete-web-domain',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Webs::addDomainLetsEncrypt' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainLetsEncrypt('example.com', 'www.example.com', true, 'rsa'),
			'v-add-letsencrypt-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'www.example.com', 'arg4' => 'yes', 'arg5' => 'rsa']
		];
		yield 'Webs::deleteDomainLetsEncrypt' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainLetsEncrypt('example.com', true, true),
			'v-delete-letsencrypt-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes', 'arg4' => 'yes']
		];
		yield 'Webs::addDomainFtp' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainFtp('example.com', 'ftpuser', 'secret', '/public_html'),
			'v-add-web-domain-ftp',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'ftpuser', 'arg4' => 'secret', 'arg5' => '/public_html']
		];
		yield 'Webs::changeDomainFtpPassword' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainFtpPassword('example.com', 'ftpuser', 'secret'),
			'v-change-web-domain-ftp-password',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'ftpuser', 'arg4' => 'secret']
		];
		yield 'Webs::changeDomainFtpPath' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainFtpPath('example.com', 'ftpuser', '/public_html'),
			'v-change-web-domain-ftp-path',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'ftpuser', 'arg4' => '/public_html']
		];
		yield 'Webs::deleteDomainFtp' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainFtp('example.com', 'ftpuser'),
			'v-delete-web-domain-ftp',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'ftpuser']
		];
		yield 'Webs::addDomainAlias' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainAlias('example.com', 'www.example.com,shop.example.com', true),
			'v-add-web-domain-alias',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'www.example.com,shop.example.com', 'arg4' => 'yes']
		];
		yield 'Webs::deleteDomainAlias' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainAlias('example.com', 'www.example.com', false),
			'v-delete-web-domain-alias',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'www.example.com', 'arg4' => 'no']
		];
		yield 'Webs::addDomainSsl' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainSsl('example.com', '/tmp/ssl', 'single', true),
			'v-add-web-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '/tmp/ssl', 'arg4' => 'single', 'arg5' => 'yes']
		];
		yield 'Webs::changeDomainSslCert' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainSslCert('example.com', '/tmp/ssl', true),
			'v-change-web-domain-sslcert',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '/tmp/ssl', 'arg4' => 'yes']
		];
		yield 'Webs::changeDomainSslHome' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainSslHome('example.com', 'single', true),
			'v-change-web-domain-sslhome',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'single', 'arg4' => 'yes']
		];
		yield 'Webs::deleteDomainSsl' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainSsl('example.com', true),
			'v-delete-web-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::addDomainSslForce' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainSslForce('example.com', true),
			'v-add-web-domain-ssl-force',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::deleteDomainSslForce' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainSslForce('example.com', true),
			'v-delete-web-domain-ssl-force',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::addDomainSslHsts' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainSslHsts('example.com', true),
			'v-add-web-domain-ssl-hsts',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::deleteDomainSslHsts' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainSslHsts('example.com', true),
			'v-delete-web-domain-ssl-hsts',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::changeDomainTemplate' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainTemplate('example.com', 'hosting', true),
			'v-change-web-domain-tpl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'hosting', 'arg4' => 'yes']
		];
		yield 'Webs::changeDomainBackendTemplate' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainBackendTemplate('example.com', 'PHP-8_3', true),
			'v-change-web-domain-backend-tpl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'PHP-8_3', 'arg4' => 'yes']
		];
		yield 'Webs::changeDomainProxyTemplate' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainProxyTemplate('example.com', 'caching', 'jpg,png', true),
			'v-change-web-domain-proxy-tpl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'caching', 'arg4' => 'jpg,png', 'arg5' => 'yes']
		];
		yield 'Webs::addDomainProxy' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainProxy('example.com', 'caching', 'jpg,png', true),
			'v-add-web-domain-proxy',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'caching', 'arg4' => 'jpg,png', 'arg5' => 'yes']
		];
		yield 'Webs::deleteDomainProxy' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainProxy('example.com', true),
			'v-delete-web-domain-proxy',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::changeDomainIp' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainIp('example.com', '192.0.2.20', true),
			'v-change-web-domain-ip',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '192.0.2.20', 'arg4' => 'yes']
		];
		yield 'Webs::addDomainRedirect' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainRedirect('example.com', 'www.example.com', 302, true),
			'v-add-web-domain-redirect',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'www.example.com', 'arg4' => '302', 'arg5' => 'yes']
		];
		yield 'Webs::deleteDomainRedirect' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainRedirect('example.com', true),
			'v-delete-web-domain-redirect',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'yes']
		];
		yield 'Webs::addDomainHttpAuth' => [
			fn (Client $c) => $c->getModuleWeb('alice')->addDomainHttpAuth('example.com', 'guard', 'secret', true),
			'v-add-web-domain-httpauth',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'guard', 'arg4' => 'secret', 'arg5' => 'yes']
		];
		yield 'Webs::changeDomainHttpAuthPassword' => [
			fn (Client $c) => $c->getModuleWeb('alice')->changeDomainHttpAuthPassword('example.com', 'guard', 'secret', true),
			'v-change-web-domain-httpauth',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'guard', 'arg4' => 'secret', 'arg5' => 'yes']
		];
		yield 'Webs::deleteDomainHttpAuth' => [
			fn (Client $c) => $c->getModuleWeb('alice')->deleteDomainHttpAuth('example.com', 'guard', true),
			'v-delete-web-domain-httpauth',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'guard', 'arg4' => 'yes']
		];

		yield 'Mails::changeAccountQuota' => [
			fn (Client $c) => $c->getModuleMail('alice')->changeAccountQuota('example.com', 'info', 2048),
			'v-change-mail-account-quota',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => '2048']
		];
		yield 'Mails::addDomainCatchall' => [
			fn (Client $c) => $c->getModuleMail('alice')->addDomainCatchall('example.com', 'all@example.org'),
			'v-add-mail-domain-catchall',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'all@example.org']
		];
		yield 'Mails::changeDomainCatchall' => [
			fn (Client $c) => $c->getModuleMail('alice')->changeDomainCatchall('example.com', 'all@example.org'),
			'v-change-mail-domain-catchall',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'all@example.org']
		];
		yield 'Mails::deleteDomainCatchall' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteDomainCatchall('example.com'),
			'v-delete-mail-domain-catchall',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		yield 'Mails::deleteDomainSsl' => [
			fn (Client $c) => $c->getModuleMail('alice')->deleteDomainSsl('example.com'),
			'v-delete-mail-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com']
		];
		foreach ([
			'addDomainAntispam' => 'v-add-mail-domain-antispam',
			'deleteDomainAntispam' => 'v-delete-mail-domain-antispam',
			'addDomainAntivirus' => 'v-add-mail-domain-antivirus',
			'deleteDomainAntivirus' => 'v-delete-mail-domain-antivirus',
			'deleteDomainDkim' => 'v-delete-mail-domain-dkim',
			'addDomainRejectSpam' => 'v-add-mail-domain-reject',
			'deleteDomainRejectSpam' => 'v-delete-mail-domain-reject'
		] as $method => $cmd) {
			yield 'Mails::' . $method => [
				fn (Client $c) => $c->getModuleMail('alice')->$method('example.com'),
				$cmd,
				['arg1' => 'alice', 'arg2' => 'example.com']
			];
		}
		yield 'Mails::addDomainDkim' => [
			fn (Client $c) => $c->getModuleMail('alice')->addDomainDkim('example.com', 4096, 's2026'),
			'v-add-mail-domain-dkim',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '4096', 'arg4' => 's2026']
		];
		yield 'Mails::addDomainSsl' => [
			fn (Client $c) => $c->getModuleMail('alice')->addDomainSsl('example.com', '/tmp', true),
			'v-add-mail-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '/tmp', 'arg4' => 'yes']
		];
		yield 'Mails::changeDomainSslCert' => [
			fn (Client $c) => $c->getModuleMail('alice')->changeDomainSslCert('example.com', '/tmp', true),
			'v-change-mail-domain-sslcert',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => '/tmp', 'arg4' => 'yes']
		];

		yield 'Users::changeName' => [
			fn (Client $c) => $c->getModuleUser()->changeName('bob', 'Bob', 'Smith'),
			'v-change-user-name',
			['arg1' => 'bob', 'arg2' => 'Bob', 'arg3' => 'Smith']
		];
		yield 'Users::changeShell' => [
			fn (Client $c) => $c->getModuleUser()->changeShell('bob', 'bash'),
			'v-change-user-shell',
			['arg1' => 'bob', 'arg2' => 'bash']
		];
		yield 'Users::changeLanguage' => [
			fn (Client $c) => $c->getModuleUser()->changeLanguage('bob', 'de'),
			'v-change-user-language',
			['arg1' => 'bob', 'arg2' => 'de']
		];
		yield 'Users::changeRole' => [
			fn (Client $c) => $c->getModuleUser()->changeRole('bob', 'admin'),
			'v-change-user-role',
			['arg1' => 'bob', 'arg2' => 'admin']
		];

		yield 'Packages::copy' => [
			fn (Client $c) => $c->getModulePackage()->copy('gold', 'silver'),
			'v-copy-user-package',
			['arg1' => 'gold', 'arg2' => 'silver']
		];
		yield 'Packages::rename' => [
			fn (Client $c) => $c->getModulePackage()->rename('gold', 'platinum'),
			'v-rename-user-package',
			['arg1' => 'gold', 'arg2' => 'platinum']
		];
		yield 'Packages::delete' => [
			fn (Client $c) => $c->getModulePackage()->delete('gold'),
			'v-delete-user-package',
			['arg1' => 'gold']
		];
	}

	/**
	 * Methods that return a list, or a single entry of it (detail).
	 *
	 * @return iterable<string, array{ModuleCall, string, array<string, string>, bool}>
	 */
	public static function listProvider(): iterable {
		yield 'Users::list' => [
			fn (Client $c) => $c->getModuleUser()->list(),
			'v-list-users',
			['arg1' => 'json'],
			false
		];
		yield 'Users::detail' => [
			fn (Client $c) => $c->getModuleUser()->detail('bob'),
			'v-list-user',
			['arg1' => 'bob', 'arg2' => 'json'],
			true
		];
		yield 'Users::stats' => [
			fn (Client $c) => $c->getModuleUser()->stats('bob'),
			'v-list-user-stats',
			['arg1' => 'bob', 'arg2' => 'json'],
			false
		];

		yield 'Packages::list' => [
			fn (Client $c) => $c->getModulePackage()->list(),
			'v-list-user-packages',
			['arg1' => 'json'],
			false
		];
		yield 'Packages::detail' => [
			fn (Client $c) => $c->getModulePackage()->detail('gold'),
			'v-list-user-package',
			['arg1' => 'gold', 'arg2' => 'json'],
			true
		];

		yield 'Backups::listBackups' => [
			fn (Client $c) => $c->getModuleBackup('alice')->listBackups(),
			'v-list-user-backups',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];
		yield 'Backups::listBackup' => [
			fn (Client $c) => $c->getModuleBackup('alice')->listBackup('alice.2026-10-15.tar'),
			'v-list-user-backup',
			['arg1' => 'alice', 'arg2' => 'alice.2026-10-15.tar', 'arg3' => 'json'],
			true
		];
		yield 'Backups::listBackupExclusions' => [
			fn (Client $c) => $c->getModuleBackup('alice')->listBackupExclusions(),
			'v-list-user-backup-exclusions',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];

		yield 'Databases::listDatabase' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->listDatabase('alice_db'),
			'v-list-database',
			['arg1' => 'alice', 'arg2' => 'alice_db', 'arg3' => 'json'],
			true
		];
		yield 'Databases::listDatabases' => [
			fn (Client $c) => $c->getModuleDatabase('alice')->listDatabases(),
			'v-list-databases',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];

		yield 'Crons::listJobs' => [
			fn (Client $c) => $c->getModuleCron('alice')->listJobs(),
			'v-list-cron-jobs',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];
		yield 'Crons::listJob' => [
			fn (Client $c) => $c->getModuleCron('alice')->listJob(12),
			'v-list-cron-job',
			['arg1' => 'alice', 'arg2' => '12', 'arg3' => 'json'],
			true
		];

		yield 'Dns::listDomains' => [
			fn (Client $c) => $c->getModuleDns('alice')->listDomains(),
			'v-list-dns-domains',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];
		yield 'Dns::listDomain' => [
			fn (Client $c) => $c->getModuleDns('alice')->listDomain('example.com'),
			'v-list-dns-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Dns::listDnssecPublicKey' => [
			fn (Client $c) => $c->getModuleDns('alice')->listDnssecPublicKey('example.com'),
			'v-list-dnssec-public-key',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Dns::listRecords' => [
			fn (Client $c) => $c->getModuleDns('alice')->listRecords('example.com'),
			'v-list-dns-records',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			false
		];
		yield 'Dns::listTemplates' => [
			fn (Client $c) => $c->getModuleDns('alice')->listTemplates(),
			'v-list-dns-templates',
			['arg1' => 'json'],
			false
		];
		yield 'Dns::listTemplate' => [
			fn (Client $c) => $c->getModuleDns('alice')->listTemplate('gmail'),
			'v-list-dns-template',
			['arg1' => 'gmail', 'arg2' => 'json'],
			false
		];

		yield 'Mails::listAccounts' => [
			fn (Client $c) => $c->getModuleMail('alice')->listAccounts('example.com'),
			'v-list-mail-accounts',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			false
		];
		yield 'Mails::listDomainDkim' => [
			fn (Client $c) => $c->getModuleMail('alice')->listDomainDkim('example.com'),
			'v-list-mail-domain-dkim',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			false
		];
		yield 'Mails::listDomainSsl' => [
			fn (Client $c) => $c->getModuleMail('alice')->listDomainSsl('example.com'),
			'v-list-mail-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Mails::listDomainDkimDns' => [
			fn (Client $c) => $c->getModuleMail('alice')->listDomainDkimDns('example.com'),
			'v-list-mail-domain-dkim-dns',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			false
		];
		yield 'Mails::listDomains' => [
			fn (Client $c) => $c->getModuleMail('alice')->listDomains(),
			'v-list-mail-domains',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];
		yield 'Mails::listDomain' => [
			fn (Client $c) => $c->getModuleMail('alice')->listDomain('example.com'),
			'v-list-mail-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Mails::listAccount' => [
			fn (Client $c) => $c->getModuleMail('alice')->listAccount('example.com', 'info'),
			'v-list-mail-account',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'json'],
			true
		];
		yield 'Mails::listAccountAutoreply' => [
			fn (Client $c) => $c->getModuleMail('alice')->listAccountAutoreply('example.com', 'info'),
			'v-list-mail-account-autoreply',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'info', 'arg4' => 'json'],
			true
		];

		yield 'Webs::listDomains' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listDomains(),
			'v-list-web-domains',
			['arg1' => 'alice', 'arg2' => 'json'],
			false
		];
		yield 'Webs::listDomain' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listDomain('example.com'),
			'v-list-web-domain',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Webs::listDomainSsl' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listDomainSsl('example.com'),
			'v-list-web-domain-ssl',
			['arg1' => 'alice', 'arg2' => 'example.com', 'arg3' => 'json'],
			true
		];
		yield 'Webs::listTemplates' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listTemplates(),
			'v-list-web-templates',
			['arg1' => 'json'],
			false
		];
		yield 'Webs::listBackendTemplates' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listBackendTemplates(),
			'v-list-web-templates-backend',
			['arg1' => 'json'],
			false
		];
		yield 'Webs::listProxyTemplates' => [
			fn (Client $c) => $c->getModuleWeb('alice')->listProxyTemplates(),
			'v-list-web-templates-proxy',
			['arg1' => 'json'],
			false
		];
	}

	/**
	 * @param ModuleCall $call
	 * @param array<string, string> $args
	 */
	#[DataProvider('processProvider')]
	public function testProcessMethod(\Closure $call, string $cmd, array $args): void {
		$client = $this->createClient(new Response(200, ['Hestia-Exit-Code' => '0'], '0'));

		$this->assertTrue($call($client));
		$this->assertRequest($cmd, $args, 'yes');
	}

	/**
	 * @param ModuleCall $call
	 * @param array<string, string> $args
	 */
	#[DataProvider('listProvider')]
	public function testListMethod(\Closure $call, string $cmd, array $args, bool $detail): void {
		$client = $this->createClient(new Response(200, ['Hestia-Exit-Code' => '0'], self::LIST_BODY));

		$expected = ['first' => ['NAME' => 'First'], 'second' => ['NAME' => 'Second']];
		$this->assertSame($detail ? $expected['first'] : $expected, $call($client));
		$this->assertRequest($cmd, $args, 'no');
	}

	public function testBackupsUpdateExclusions(): void {
		$client = $this->createClient(new Response(200, [], 'OK'), new Response(200, [], '0'));

		$this->assertTrue($client->getModuleBackup('alice')->updateExclusions([
			'WEB' => ['example.com:public_html/cache', 'example.net'],
			'DB' => ['*']
		]));

		$this->assertCount(2, $this->history);
		parse_str((string) $this->history[0]['request']->getBody(), $params);
		$this->assertSame([
			'hash' => 'API_KEY',
			'arg1' => "WEB='example.com:public_html/cache,example.net'\nDNS=''\nMAIL=''\nDB='*'\nCRON=''\nUSER=''",
			'arg2' => 'hestiacp-api-backup-exclusions-alice',
			'returncode' => 'no',
			'cmd' => 'v-make-tmp-file'
		], $params);

		parse_str((string) $this->history[1]['request']->getBody(), $params);
		$this->assertSame([
			'hash' => 'API_KEY',
			'arg1' => 'alice',
			'arg2' => '/tmp/hestiacp-api-backup-exclusions-alice',
			'returncode' => 'yes',
			'cmd' => 'v-update-user-backup-exclusions'
		], $params);
	}

	public function testBackupsUpdateExclusionsEmptyClearsAll(): void {
		$client = $this->createClient(new Response(200, [], 'OK'), new Response(200, [], '0'));

		$this->assertTrue($client->getModuleBackup('alice')->updateExclusions([]));
		parse_str((string) $this->history[0]['request']->getBody(), $params);
		$this->assertSame("WEB=''\nDNS=''\nMAIL=''\nDB=''\nCRON=''\nUSER=''", $params['arg1']);
	}

	// nothing is written when the tmp file fails
	public function testBackupsUpdateExclusionsStopsWhenTmpFileFails(): void {
		$client = $this->createClient(new Response(403, ['Hestia-Exit-Code' => '10'], 'Error: Unable to create temporary file'));

		try {
			$client->getModuleBackup('alice')->updateExclusions(['DB' => ['*']]);
			$this->fail('AuthorizationException expected');
		} catch (\neto737\HestiaCP\Exceptions\AuthorizationException) {
			$this->assertCount(1, $this->history);
		}
	}

	/**
	 * @return iterable<string, array{array<string, list<string>>}>
	 */
	public static function invalidExclusionsProvider(): iterable {
		yield 'unknown type' => [['FILES' => ['x']]];
		yield 'lowercase type' => [['web' => ['example.com']]];
		yield 'empty entry' => [['DB' => ['']]];
		yield 'quote' => [['USER' => ["it's"]]];
		yield 'comma' => [['DB' => ['a,b']]];
		yield 'newline' => [['DNS' => ["example.com\nDB='*'"]]];
	}

	/**
	 * @param array<string, list<string>> $exclusions
	 */
	#[DataProvider('invalidExclusionsProvider')]
	public function testBackupsUpdateExclusionsInvalid(array $exclusions): void {
		$client = $this->createClient();

		try {
			$client->getModuleBackup('alice')->updateExclusions($exclusions);
			$this->fail('InvalidArgumentException expected');
		} catch (\neto737\HestiaCP\Exceptions\InvalidArgumentException) {
			$this->assertCount(0, $this->history);
		}
	}

	public function testPackagesAdd(): void {
		$client = $this->createClient(new Response(200, [], 'OK'), new Response(200, [], '0'));

		$this->assertTrue($client->getModulePackage()->add('gold', ['WEB_DOMAINS' => 5, 'DISK_QUOTA' => 'unlimited', 'NS' => 'ns1.example.com,ns2.example.com']));

		$this->assertCount(2, $this->history);
		parse_str((string) $this->history[0]['request']->getBody(), $params);
		$this->assertSame([
			'hash' => 'API_KEY',
			'arg1' => "WEB_DOMAINS='5'\nDISK_QUOTA='unlimited'\nNS='ns1.example.com,ns2.example.com'",
			'arg2' => 'hestiacp-api-package-gold',
			'returncode' => 'no',
			'cmd' => 'v-make-tmp-file'
		], $params);

		parse_str((string) $this->history[1]['request']->getBody(), $params);
		$this->assertSame([
			'hash' => 'API_KEY',
			'arg1' => '/tmp/hestiacp-api-package-gold',
			'arg2' => 'gold',
			'returncode' => 'yes',
			'cmd' => 'v-add-user-package'
		], $params);
	}

	public function testPackagesAddRewrite(): void {
		$client = $this->createClient(new Response(200, [], 'OK'), new Response(200, [], '0'));

		$this->assertTrue($client->getModulePackage()->add('gold', ['WEB_DOMAINS' => 5], true));
		parse_str((string) $this->history[1]['request']->getBody(), $params);
		$this->assertSame('yes', $params['arg3']);
	}

	/**
	 * @return iterable<string, array{array<string, int|string>}>
	 */
	public static function invalidPackageSettingsProvider(): iterable {
		yield 'lowercase key' => [['web_domains' => 5]];
		yield 'key with a space' => [['WEB DOMAINS' => 5]];
		yield 'quote' => [['NS' => "ns1.example.com'"]];
		yield 'newline' => [['SHELL' => "nologin\nBACKUPS='99'"]];
		yield 'carriage return' => [['SHELL' => "nologin\rx"]];
	}

	/**
	 * @param array<string, int|string> $settings
	 */
	#[DataProvider('invalidPackageSettingsProvider')]
	public function testPackagesAddInvalid(array $settings): void {
		$client = $this->createClient();

		try {
			$client->getModulePackage()->add('gold', $settings);
			$this->fail('InvalidArgumentException expected');
		} catch (\neto737\HestiaCP\Exceptions\InvalidArgumentException) {
			$this->assertCount(0, $this->history);
		}
	}

	/**
	 * Keeps the providers in sync with the modules, so a new module method can't be added without a test.
	 */
	public function testEveryModuleMethodIsCovered(): void {
		$methods = [];
		foreach ([Users::class, Backups::class, Databases::class, Mails::class, Webs::class, Packages::class, Crons::class, Dns::class] as $module) {
			$reflection = new \ReflectionClass($module);
			foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
				if ($method->getDeclaringClass()->getName() === $module && !$method->isConstructor()) {
					$methods[] = $reflection->getShortName() . '::' . $method->getName();
				}
			}
		}

		$tested = [
			...array_keys(iterator_to_array(self::processProvider())),
			...array_keys(iterator_to_array(self::listProvider())),
			// methods that send more than one request, tested on their own
			'Backups::updateExclusions',
			'Packages::add'
		];

		sort($methods);
		sort($tested);
		$this->assertSame($methods, $tested);
	}
}
