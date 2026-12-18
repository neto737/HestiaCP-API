# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Users: `delete()` and `DeleteUser` take `$restart` and `$deleteBackups`, for example `delete('jane', deleteBackups: true)` to delete the user's backups too (HestiaCP 1.10.10 or later; older versions ignore it and keep the backups). Each is only sent when set, so HestiaCP keeps its own defaults.

### Changed

- Docs: updated for HestiaCP 1.10.11. Redirects accept only the status codes 301, 302, 303, 307 and 308 ([docs/web.md](docs/web.md#redirects)), DNSSEC no longer needs a DNS cluster setting on servers without a cluster ([docs/dns.md](docs/dns.md#dnssec)), and legacy API keys and passwords are turned off on new servers and will be removed in HestiaCP 1.11 ([docs/authentication.md](docs/authentication.md#credentials)).

## [3.0.0] - 2026-11-20

This release removes what 2.1.0 deprecated, cleans up the structure and contains breaking changes, marked **BC break** below. See [UPGRADING.md](UPGRADING.md) for how to migrate from v2. It also adds mail quotas, catch-all addresses, mail domain settings and SSL, web redirects and HTTP authentication, user profile changes and package management. Every module method was tested against a live HestiaCP 1.10.9 server.

### Added

- Backups: `updateExclusions()` replaces the backup exclusion list, for example `updateExclusions(['WEB' => ['example.com:public_html/cache'], 'DB' => ['*']])`. It writes the list to a file on the server with the new `MakeTmpFile` command (`v-make-tmp-file`, handled by HestiaCP's API itself), then runs the new `Backup\UpdateUserBackupExclusions` command (`v-update-user-backup-exclusions`), which reads it.
- Mail: `addAccount()` and `AddMailAccount` take an optional mailbox quota in MB, `addAccount('example.com', 'info', 'pa$$word', 1024)`. `0` means unlimited, like HestiaCP's default when the quota isn't set.
- Mail: `addDomain()` and `AddMailDomain` take the rest of `v-add-mail-domain`'s options: the DKIM key size, `$restart`, rejecting spam and the DKIM selector, for example `addDomain('example.com', dkimSize: 4096, dkimSelector: 's2026')`. Each is only sent when set, so HestiaCP keeps its own defaults.
- Databases: `add()` and `AddDatabase` take an optional database host and character set, for example `add('wordpress', 'wp', 'pa$$word', charset: 'LATIN1')`. Without a host, HestiaCP picks one; without a character set, it uses UTF8MB4.
- Mail: `changeAccountQuota()` changes a mailbox's size limit in MB, `0` for unlimited (`Mail\ChangeMailAccountQuota`, `v-change-mail-account-quota`).
- Mail: the catch-all address, `addDomainCatchall()`, `changeDomainCatchall()` and `deleteDomainCatchall()` (`Mail\AddMailDomainCatchall`, `Mail\ChangeMailDomainCatchall`, `Mail\DeleteMailDomainCatchall`; `v-add-mail-domain-catchall`, `v-change-mail-domain-catchall`, `v-delete-mail-domain-catchall`).
- Mail: turning a domain's features on and off after it was added: `addDomainAntispam()`, `deleteDomainAntispam()`, `addDomainAntivirus()`, `deleteDomainAntivirus()`, `addDomainDkim()`, `deleteDomainDkim()`, `addDomainRejectSpam()` and `deleteDomainRejectSpam()`. `addDomainDkim()` takes the key size and selector, like `addDomain()`. The command classes are `Mail\AddMailDomainAntispam`, `Mail\DeleteMailDomainAntispam`, `Mail\AddMailDomainAntivirus`, `Mail\DeleteMailDomainAntivirus`, `Mail\AddMailDomainDkim`, `Mail\DeleteMailDomainDkim`, `Mail\AddMailDomainReject` and `Mail\DeleteMailDomainReject` (`v-add-mail-domain-antispam`, `v-delete-mail-domain-antispam`, `v-add-mail-domain-antivirus`, `v-delete-mail-domain-antivirus`, `v-add-mail-domain-dkim`, `v-delete-mail-domain-dkim`, `v-add-mail-domain-reject`, `v-delete-mail-domain-reject`).
- Mail: SSL certificates for a mail domain, `listDomainSsl()`, `addDomainSsl()`, `changeDomainSslCert()` and `deleteDomainSsl()` (`Mail\ListMailDomainSsl`, `Mail\AddMailDomainSsl`, `Mail\ChangeMailDomainSslCert`, `Mail\DeleteMailDomainSsl`; `v-list-mail-domain-ssl`, `v-add-mail-domain-ssl`, `v-change-mail-domain-sslcert`, `v-delete-mail-domain-ssl`).
- Web: `changeDomainIp()` (`Web\ChangeWebDomainIp`, `v-change-web-domain-ip`).
- Web: redirects, `addDomainRedirect()` and `deleteDomainRedirect()`, with the HTTP status code (default `301`) (`Web\AddWebDomainRedirect`, `Web\DeleteWebDomainRedirect`; `v-add-web-domain-redirect`, `v-delete-web-domain-redirect`).
- Web: HTTP authentication, `addDomainHttpAuth()`, `changeDomainHttpAuthPassword()` and `deleteDomainHttpAuth()` (`Web\AddWebDomainHttpAuth`, `Web\ChangeWebDomainHttpAuth`, `Web\DeleteWebDomainHttpAuth`; `v-add-web-domain-httpauth`, `v-change-web-domain-httpauth`, `v-delete-web-domain-httpauth`). The password is marked `#[\SensitiveParameter]`.
- Users: `changeName()`, `changeShell()`, `changeLanguage()` and `changeRole()` (`User\ChangeUserName`, `User\ChangeUserShell`, `User\ChangeUserLanguage`, `User\ChangeUserRole`; `v-change-user-name`, `v-change-user-shell`, `v-change-user-language`, `v-change-user-role`).
- Packages: `add()` adds a package, or replaces one with `$rewrite`, from its settings, for example `add('gold', ['DISK_QUOTA' => 10240] + $packages->detail('default'))`. Like `updateExclusions()`, it writes them to a file on the server with `MakeTmpFile`, then runs the new `Package\AddUserPackage` command (`v-add-user-package`). `copy()`, `rename()` and `delete()` run `Package\CopyUserPackage`, `Package\RenameUserPackage` and `Package\DeleteUserPackage` (`v-copy-user-package`, `v-rename-user-package`, `v-delete-user-package`). [docs/packages.md](docs/packages.md) describes two HestiaCP 1.10.9 bugs they run into: renaming leaves the package's users on the old name, and deleting `gold` also moves the users of `gold-plus` to the default package.
- Web: [docs/web.md](docs/web.md#uploading-a-certificate) shows how to upload your own certificate through the API with `MakeTmpFile`, for `addDomainSsl()` and `Mails::addDomainSsl()`.
- Web: `deleteDomainLetsEncrypt()` and `DeleteLetsEncryptDomain` take `$mail`, to delete the mail domain's Let's Encrypt certificate instead of the web domain's, like `addDomainLetsEncrypt()` does when adding one. It's only sent when `true`, because HestiaCP reads any value, `no` included, as the mail domain.

### Changed

- **BC break:** requires PHP 8.3 or later. PHP 8.2 reaches end of life on 31 December 2026. CI runs on PHP 8.3 to 8.5, and the lowest-dependencies run moved to PHP 8.3.

- **BC break:** commands are stateless. `ICommand::process()` takes the response, `process(ResponseInterface $response): mixed`, and `Client::send()` passes it in, instead of storing it on the command with `setLastResponse()` first. Sending the same command instance twice no longer overwrites the first result. `Command::defaultProcess()`, `Command::getResponseCode()` and `Command::codeException()` take the response too. Classes that implement `ICommand` or override `process()` must update their signatures.

- **BC break:** `Command::defaultProcess()` and `Command::getResponseCode()` are protected instead of public. Only command subclasses use them; code that called them from outside a command must move the check into a command's `process()`.

- **BC break:** the client no longer caches modules. Each `getModule*()` call creates a new module, so two calls never return the same instance, even for the same user. Modules hold no state of their own, so this only matters to code that compares module instances.

- **BC break:** `InvalidResponseException` extends `ClientException` instead of `ProcessException`. A response that isn't from HestiaCP is a setup problem, not a failed command, so `catch (ProcessException $e)` no longer catches it. `Client::send()` rethrows it as is.

- **BC break:** a list command whose body isn't valid JSON, or isn't a JSON object or array, throws `InvalidResponseException` instead of `ProcessException` with code `0`. HestiaCP never sends such a body, so like a body that isn't an exit code, it means the host isn't HestiaCP. The message no longer holds the body; for invalid JSON, `getPrevious()` returns the `JsonException`.

- **BC break:** the exceptions extend PHP's standard exceptions: `Exceptions\InvalidArgumentException` extends `\InvalidArgumentException` and `Exceptions\RuntimeException`, with its subclasses, extends `\RuntimeException`. `Exceptions\Exception` is now a marker interface that every exception implements, instead of their base class. `catch (Exceptions\Exception $e)` still catches all of them, and `catch (\InvalidArgumentException $e)` or `catch (\RuntimeException $e)` now catches them too. Code that instantiates or extends `Exceptions\Exception` must change.

- **BC break:** the `ResponseCode::$messages` static property is replaced by a private constant. Any code could overwrite the messages at runtime, for every client in the process. Use `ResponseCode::getMessage($code)` to read a message.

- **BC break:** class constants are typed: the `ResponseCode` codes are `int`, and `Command::FORMAT_JSON`, `AddLetsEncryptDomain::KEY_ALGO_*` and `AddWebDomainSsl::SSL_HOME_*` are `string`. A subclass that redeclares one of them must declare it with the same type.

- **BC break:** with an access key, commands that return their exit code, such as `ProcessCommand` and `RawCommand`, are sent with `returncode=no`. HestiaCP sends the exit code in the `Hestia-Exit-Code` header anyway, and the body now holds HestiaCP's error message, so a failed command's `ProcessException` says why it failed, for example `Object doesn't exist (Error: /tmp/ssl/example.com.crt not found)` instead of only `Object doesn't exist`. The legacy API key and password still ask for the exit code as the body, because their endpoint sends no header. A custom command whose `process()` reads the exit code from the body must call `getResponseCode()` instead. `Credentials::isAccessKey()` is new.

- PHPStan runs at level 8 instead of 6, so it also checks how `null` values are handled.

- Tested against HestiaCP 1.10.9.

- A live test suite, `composer test:live`, runs the modules against a real HestiaCP server, with an access key and, when given, a legacy API key and a password. `composer test` doesn't run it. See the README.

### Removed

- **BC break:** the command class names grouped by verb (`Add\User`, `Lists\Users`, `Suspend\MailAccount`, …), deprecated since 2.1.0. The `Add`, `Change`, `Delete`, `Lists`, `Suspend` and `Unsuspend` namespaces are gone, as are `Backup\User` and `Backup\Users`. Use the names grouped by module (`User\AddUser`, `User\ListUsers`, `Mail\SuspendMailAccount`, …); [UPGRADING.md](UPGRADING.md) lists each replacement.

- **BC break:** `ICommand::setLastResponse()`, and `Command::getResponseText()` and `Command::getStatusCode()`. A command no longer keeps the response; override `process()` to read it.

- **BC break:** the `Credentials` constructor and its setters (`setAccessKey()`, `setApiKey()`, `setUser()`, `setPassword()`), deprecated since 2.1.0. The constructor is private: use `Credentials::accessKey()`, `Credentials::legacyHash()` or `Credentials::password()`. `Credentials` is immutable; to use other credentials, create a new `Host` and `Client`.

- **BC break:** `Host::setHostname()`, `Host::setPort()`, `Host::setCredentials()` and `Client::setHost()`. `Host` is immutable, like `Credentials`, and a client stays bound to the host it was created with, so a client shared by several parts of an application can't be switched to another server while in use. To connect to another server, or with other credentials, create a new `Host` and `Client`.

- **BC break:** `Command::ARG_1` … `ARG_6`, deprecated since 2.1.0. Use `positional()` to build the `arg1`, `arg2`, … request parameters.

- **BC break:** the empty `Module\IModule` marker interface. Type-hint the abstract `Module\Module` class instead, which every module extends.

### Fixed

- With a legacy API key or a password, a list command that fails throws `ProcessException` with HestiaCP's error message, for example `Command failed (Error: user jane doesn't exist)`, instead of `InvalidResponseException` ("Response is not JSON"). HestiaCP's legacy endpoint answers a failed command with HTTP 200 and the error text, and doesn't send the exit code, so the exception's code is `0`. A list command that prints nothing, which the legacy endpoint answers with `OK`, for example an unknown command, throws `ProcessException` too.

### Security

- Passwords, secret keys and legacy hashes are marked `#[\SensitiveParameter]`, so stack traces and logged exceptions show `SensitiveParameterValue` instead of the value. This covers the `Credentials` named constructors, `Client::simpleFactory()` (both `$user`, which holds the key when no password is given, and `$password`), the module methods that take a password, and the commands `AddUser`, `ChangeUserPassword`, `AddMailAccount`, `ChangeMailAccountPassword`, `AddDatabase`, `ChangeDatabasePassword`, `AddWebDomainFtp` and `ChangeWebDomainFtpPassword`.
- `Credentials::__debugInfo()` masks the password, legacy hash and secret key as `********` in `var_dump()` and `print_r()`.
- The client no longer follows redirects. HestiaCP's API never redirects; a redirect usually means the hostname starts with `http://`, which HestiaCP answers with a redirect to HTTPS after the credentials were already sent unencrypted. Guzzle followed it as a `GET` without the command, and HestiaCP failed with exit code 405. A redirect without an exit code now throws `InvalidResponseException` with the redirect target, for example `Unexpected redirect (HTTP 302 to https://panel.example.com:8083/api/)`.

## [2.1.0] - 2026-10-18

### Added

- `RawCommand` and `RawListCommand` run any HestiaCP script by name, for scripts with no command class: `new RawCommand('v-add-firewall-rule', ['DROP', '203.0.113.7', '25'])` returns `true`, and `new RawListCommand('v-list-firewall', ['json'])` returns the decoded JSON. A name that isn't a HestiaCP script name throws an `InvalidArgumentException`.
- Databases: `changePassword()`, `suspend()` and `unsuspend()`, with the command classes `ChangeDatabasePassword`, `SuspendDatabase` and `UnsuspendDatabase` (`v-change-database-password`, `v-suspend-database`, `v-unsuspend-database`).
- Users: `changeContact()`, `changePackage()` and `stats()`, with the command classes `ChangeUserContact`, `ChangeUserPackage` and `ListUserStats` (`v-change-user-contact`, `v-change-user-package`, `v-list-user-stats`).
- Package module, `Client::getModulePackage()`: `list()` and `detail()`, with the command classes `Package\ListUserPackages` and `Package\ListUserPackage` (`v-list-user-packages`, `v-list-user-package`).
- Cron module, `Client::getModuleCron($user)`: `listJobs()`, `listJob()`, `addJob()`, `changeJob()`, `suspendJob()`, `unsuspendJob()` and `deleteJob()`, with the command classes in `Command\Cron` (`v-list-cron-jobs`, `v-list-cron-job`, `v-add-cron-job`, `v-change-cron-job`, `v-suspend-cron-job`, `v-unsuspend-cron-job`, `v-delete-cron-job`). The optional `$restart` argument is only sent when set, so each script keeps HestiaCP's own default.
- Web: `listDomain()`, aliases (`addDomainAlias()`, `deleteDomainAlias()`), SSL (`listDomainSsl()`, `addDomainSsl()`, `changeDomainSslCert()`, `changeDomainSslHome()`, `deleteDomainSsl()`, `addDomainSslForce()`, `deleteDomainSslForce()`, `addDomainSslHsts()`, `deleteDomainSslHsts()`), templates (`listTemplates()`, `listBackendTemplates()`, `listProxyTemplates()`, `changeDomainTemplate()`, `changeDomainBackendTemplate()`, `changeDomainProxyTemplate()`) and the proxy (`addDomainProxy()`, `deleteDomainProxy()`), with the command classes in `Command\Web` (`v-list-web-domain`, `v-add-web-domain-alias`, `v-delete-web-domain-alias`, `v-list-web-domain-ssl`, `v-add-web-domain-ssl`, `v-change-web-domain-sslcert`, `v-change-web-domain-sslhome`, `v-delete-web-domain-ssl`, `v-add-web-domain-ssl-force`, `v-delete-web-domain-ssl-force`, `v-add-web-domain-ssl-hsts`, `v-delete-web-domain-ssl-hsts`, `v-list-web-templates`, `v-list-web-templates-backend`, `v-list-web-templates-proxy`, `v-change-web-domain-tpl`, `v-change-web-domain-backend-tpl`, `v-change-web-domain-proxy-tpl`, `v-add-web-domain-proxy`, `v-delete-web-domain-proxy`). Like the cron module, the optional `$restart` argument is only sent when set. The proxy methods throw an `InvalidArgumentException` when `$restart` is set without `$extensions`, because HestiaCP would read the empty extensions as none.
- Mail: `listDomain()`, `listAccount()`, aliases (`addAccountAlias()`, `deleteAccountAlias()`), forwarding (`addAccountForward()`, `deleteAccountForward()`, `addAccountForwardOnly()`, `deleteAccountForwardOnly()`) and autoreplies (`listAccountAutoreply()`, `addAccountAutoreply()`, `deleteAccountAutoreply()`), with the command classes in `Command\Mail` (`v-list-mail-domain`, `v-list-mail-account`, `v-add-mail-account-alias`, `v-delete-mail-account-alias`, `v-add-mail-account-forward`, `v-delete-mail-account-forward`, `v-add-mail-account-fwd-only`, `v-delete-mail-account-fwd-only`, `v-list-mail-account-autoreply`, `v-add-mail-account-autoreply`, `v-delete-mail-account-autoreply`).
- DNS module, `Client::getModuleDns($user)`: domains (`listDomains()`, `listDomain()`, `addDomain()`, `deleteDomain()`, `suspendDomain()`, `unsuspendDomain()`, `changeDomainIp()`, `changeDomainTtl()`, `changeDomainExpiration()`, `changeDomainSoa()`, `changeDomainTemplate()`), DNSSEC (`changeDomainDnssec()`, `listDnssecPublicKey()`), records (`listRecords()`, `addRecord()`, `changeRecord()`, `changeRecordId()`, `suspendRecord()`, `unsuspendRecord()`, `deleteRecord()`) and templates (`listTemplates()`, `listTemplate()`), with the command classes in `Command\Dns` (`v-list-dns-domains`, `v-list-dns-domain`, `v-add-dns-domain`, `v-delete-dns-domain`, `v-suspend-dns-domain`, `v-unsuspend-dns-domain`, `v-change-dns-domain-ip`, `v-change-dns-domain-ttl`, `v-change-dns-domain-exp`, `v-change-dns-domain-soa`, `v-change-dns-domain-tpl`, `v-change-dns-domain-dnssec`, `v-list-dnssec-public-key`, `v-list-dns-records`, `v-add-dns-record`, `v-change-dns-record`, `v-change-dns-record-id`, `v-suspend-dns-record`, `v-unsuspend-dns-record`, `v-delete-dns-record`, `v-list-dns-templates`, `v-list-dns-template`). Like the cron module, the optional `$restart` argument is only sent when set. `addDomain()` takes the nameservers as an array and throws an `InvalidArgumentException` for exactly one, which HestiaCP would ignore, or more than eight.
- `Command::positional()` builds the `arg1`, `arg2`, … request parameters from a list of arguments. A `null` argument is left out when nothing after it is set and sent as an empty string otherwise. Every built-in command uses it, and it has no limit on the number of arguments.
- `ICommand` is generic for static analysis (`ICommand<T>`, `process()` returns `T`), and `Client::send()` returns the command's result type. `ProcessCommand` is an `ICommand<bool>` and `ListCommand` an `ICommand<array<mixed>>`. Custom commands that extend `Command` directly can declare theirs with `@extends Command<...>`. Docblocks only, nothing changes at runtime.

### Changed

- The command classes are named after the HestiaCP script they run, and grouped by the module that sends them: `v-add-user` is `Command\User\AddUser`, `v-list-mail-accounts` is `Command\Mail\ListMailAccounts`, `v-add-letsencrypt-domain` is `Command\Web\AddLetsEncryptDomain`. Class names no longer collide across namespaces, and the script gives the class name. The constructors are unchanged.
- `AddWebDomain` and `AddWebDomainFtp` no longer send an empty last argument when `proxyExtensions` or `ftpPath` isn't set. HestiaCP treats both the same way.
- `Client::simpleFactory()` splits `ACCESS_KEY:SECRET_KEY` into an access key and secret key, so the credentials report access-key mode and the request sends `access_key` and `secret_key` instead of `hash`. HestiaCP already handled both forms the same way. A value with no colon, or more than one, is still a legacy API key.
- `TestAuthorization` now extends `ProcessCommand` instead of `Command`. Its behaviour is unchanged.
- The command classes use constructor property promotion with `readonly` properties. Their constructors take the same arguments as before.
- `Credentials` stores its mode (access key, legacy hash or password) explicitly instead of inferring it from which fields are `null`. The named constructors no longer go through the public constructor. `setApiKey()` and `setAccessKey()` now also clear the user and password, so `getUser()` and `getPassword()` return `null` after switching away from password mode. Request parameters are unchanged.

### Deprecated

- The command class names grouped by verb (`Add\User`, `Lists\Users`, `Suspend\MailAccount`, …). Each is now an empty subclass of its new name, so existing code keeps working and IDEs and static analysis flag the old name. Each old file names its replacement (`Lists\Users` becomes `User\ListUsers`).
- `Command::ARG_1` … `ARG_6`. Use `positional()` instead.
- The `Credentials` constructor, where a `null` password means a legacy API key, and its setters (`setAccessKey()`, `setApiKey()`, `setUser()`, `setPassword()`). Use `Credentials::accessKey()`, `Credentials::legacyHash()` or `Credentials::password()` instead. `Client::simpleFactory()` uses the named constructors and takes the same arguments as before.

## [2.0.0] - 2026-10-15

This release brings the library up to date with HestiaCP 1.10 and contains breaking changes, marked **BC break** below. See [UPGRADING.md](UPGRADING.md) for how to migrate from v1.

### Added

- Database module (`Client::getModuleDatabase()`): `add()`, `delete()`, `deleteDatabases()`, `listDatabase()` and `listDatabases()`.
- Access-key authentication (HestiaCP 1.6+). Named constructors `Credentials::accessKey($key, $secret)`, `Credentials::legacyHash($hash)` and `Credentials::password($user, $pass)`. `ACCESS_KEY:SECRET_KEY` can also be passed as a single string to `Client::simpleFactory()`.
- `verify` client option: `true` (default), `false`, or a path to a CA bundle.
- Missing exit codes in `ResponseCode` (`E_BACKUP`, `E_API_DISABLED`, `E_FORBIDDEN`, and others), with a generic message for unknown codes.
- `Add\LetsEncryptDomain`: `mail` and `keyAlgo` arguments (`ecdsa-256`, `ecdsa-384` or `rsa`). `keyAlgo` is sent only when set, because HestiaCP 1.10.5 doesn't support it yet.
- `Add\User`: optional `name` and `lastname` arguments.
- `Delete\UserBackupExclusions`: optional `system` argument.
- Tests for the client and command processing, using Guzzle's `MockHandler`.
- GitHub Actions CI on PHP 8.2 to 8.5, plus a lowest-dependencies run on PHP 8.2.
- PHPStan (level 6) and a PHP-CS-Fixer coding-style check, run in CI. `composer check` runs them with the tests.

### Changed

- **BC break:** requires PHP 8.2 or later. PHP 8.1 reached end of life on 31 December 2025.
- **BC break:** list and detail methods return plain associative arrays instead of `Nette\Utils\ArrayHash`. Replace `$item->FIELD` with `$item['FIELD']`.
- **BC break:** exceptions moved from `neto737\HestiaCP\*` to `neto737\HestiaCP\Exceptions\*`, one class per file. Autoloading switched from `classmap` to PSR-4.
- **BC break:** TLS certificates are verified by default. For a self-signed certificate, pass `'verify' => false` or a CA bundle path.
- **BC break:** the hostname must include an `http://` or `https://` scheme. A port, path, query, fragment or user info in it throws `InvalidArgumentException`. A trailing slash is removed, and the scheme and host are lowercased.
- **BC break:** the 4th argument of `Webs::addDomainLetsEncrypt()` is renamed from `$restart` to `$mail`, which is how HestiaCP has always read it. Positional calls behave the same; named arguments must use the new name.
- **BC break:** `getTimeout()` is part of `ICommand`. Classes that implement `ICommand` directly must add it.
- Errors are read from HestiaCP's HTTP status and `Hestia-Exit-Code` header instead of Guzzle exceptions. Exit codes 9 and 10 throw `AuthorizationException`; other non-zero codes throw `ProcessException`; network and timeout failures throw `ClientException` with the original exception as `previous`.
- **BC break:** `Backups::backup()` and `Users::backup()` return `bool` instead of `string`. The backup scripts print a plain-text log, not JSON, so the old return value could not be parsed.
- `Databases::listDatabases()` returns every database instead of only the first one.
- `Add\User` sends a null package as `default`, so the arguments after it keep their positions.
- `Credentials` getters return `?string`.
- Guzzle requirement is `^7.15.2 || ^8.2`. PHPUnit is `^11.5 || ^12.0`.
- `minimum-stability` is `stable` instead of `dev`.
- Implicit nullable parameters (`string $x = null`) replaced with `?string`.
- Every file declares `strict_types=1`. Properties have native types instead of `@var` docblocks.
- **BC break:** `ICommand::process()` returns `mixed`. `ListCommand::process()` returns `array`. The setters in `Client`, `Credentials` and `Host` return `static`. `Module::$client` is typed `Client` and `ResponseCode::$messages` is typed `array`. Custom classes that implement or override these must declare compatible types.
- Documentation links point to `hestiacp.com/docs`.

### Removed

- **BC break:** `nette/utils` dependency.
- **BC break:** `ICommand::processException()` and `Command::processException()`, the unused `Command::throwCodeException()`, and the misspelled `ResponseCode::E_FORBIDEN` alias (use `E_FORBIDDEN`).
- VestaCP-era JSON workarounds in `Lists\MailDomainDkim` and `Lists\MailDomainDkimDns`. HestiaCP outputs valid JSON for both.
- Travis CI configuration.

### Fixed

- `TestAuthorization` sent an empty command, which current HestiaCP rejects. It now runs `v-list-sys-info` and returns `false` on an authentication failure.
- `Backup\User` and `Backup\Users` failed because they expected JSON. `Backup\Users` also sent a `json` argument the script doesn't take.
- PHP 8.1 deprecation warnings from passing `null` to `preg_match()` and `preg_replace()`.
- `getModuleMail()`, `getModuleWeb()`, `getModuleBackup()` and `getModuleDatabase()` cached one module per class, so asking for a second user returned the first user's module and ran its calls against the first user's account. Modules are now cached per user.

## [1.2.0] - 2021-10-13

### Added

- Backup module (`Client::getModuleBackup()`): create, delete and list backups, and list and delete backup exclusions.
- `Users::backup()` to back up all users.

## [1.1.0] - 2021-09-10

### Added

- API key authentication: pass the key as the only credential to `Client::simpleFactory()` or `Credentials`.

## [1.0.1] - 2021-07-01

### Fixed

- `Unsuspend\MailAccount` called `v-suspend-mail-account` instead of `v-unsuspend-mail-account`.

## [1.0.0] - 2021-06-30

First release, with the user, web and mail modules.

[Unreleased]: https://github.com/neto737/HestiaCP-API/compare/v3.0.0...HEAD
[3.0.0]: https://github.com/neto737/HestiaCP-API/compare/v2.1.0...v3.0.0
[2.1.0]: https://github.com/neto737/HestiaCP-API/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/neto737/HestiaCP-API/compare/v1.2.0...v2.0.0
[1.2.0]: https://github.com/neto737/HestiaCP-API/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/neto737/HestiaCP-API/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/neto737/HestiaCP-API/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/neto737/HestiaCP-API/releases/tag/v1.0.0
