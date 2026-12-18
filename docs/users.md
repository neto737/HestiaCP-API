# Users

```php
$users = $client->getModuleUser();
```

The user module works on all users, so it takes no username.

## Listing

```php
$users->list(); // ['admin' => ['NAME' => '...', 'CONTACT' => '...', ...], ...]

$admin = $users->detail('admin'); // ['NAME' => '...', 'CONTACT' => '...', ...]
echo $admin['CONTACT'];
```

`list()` returns every user, keyed by username. `detail()` returns the fields of one user.

```php
$users->stats('admin'); // ['2026-10-01' => ['U_DISK' => '...', 'U_BANDWIDTH' => '...', ...], ...]
```

`stats()` returns the user's monthly usage statistics, keyed by date.

## Adding

```php
$users->add('other_user', 'pa$$word', 'some@email.com');

// with a package, first name and last name
$users->add('other_user', 'pa$$word', 'some@email.com', 'default', 'John', 'Doe');
```

If the package is `null`, the user gets the `default` package.

## Changing the password, contact email or package

```php
$users->changePassword('other_user', 'otherPa$$word');

$users->changeContact('other_user', 'new@email.com');

$users->changePackage('other_user', 'gold');
$users->changePackage('other_user', 'gold', true); // even if the user's current usage exceeds the package limits
```

To see the available packages, use the [package module](packages.md).

## Changing the name, shell, language or role

```php
$users->changeName('other_user', 'Jane', 'Doe'); // the last name is optional

$users->changeShell('other_user', 'bash'); // nologin keeps the user from logging in with SSH

$users->changeLanguage('other_user', 'de'); // the control panel's language

$users->changeRole('other_user', 'admin'); // user, admin or dns-cluster
```

## Suspending and deleting

```php
$users->suspend('other_user');
$users->unsuspend('other_user');

$users->delete('other_user');                      // keeps the user's backups
$users->delete('other_user', deleteBackups: true); // deletes them too
```

`suspend()` and `unsuspend()` take an optional second argument, `$restart` (default `false`), that restarts the affected services.

`delete()` takes two optional arguments after the username:

- `$restart`: `false` doesn't restart the web and DNS servers. `null` (default) leaves it to HestiaCP, which restarts them, or schedules the restart when the server is set up for scheduled restarts.
- `$deleteBackups`: `true` also deletes the backups listed by `listBackups()` in the [backup module](backups.md). `null` (default) and `false` keep them. It needs HestiaCP 1.10.10 or later: older versions ignore it and keep the backups. `delete()` returns `true` even when HestiaCP couldn't delete one of the backups, for example from a remote server.

## Backing up all users

```php
$users->backup(); // true when the backup has finished
```

This backs up every user on the server and waits until it's done, with no timeout. To back up one user, use the [backup module](backups.md).

All methods except `list()`, `detail()` and `stats()` return `true` on success and throw an exception on failure (see [Error handling](errors.md)).
