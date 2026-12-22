# Laravel Load File 💽

[![Latest Stable Version](https://poser.pugx.org/ellgreen/laravel-loadfile/v)](//packagist.org/packages/ellgreen/laravel-loadfile)
[![License](https://poser.pugx.org/ellgreen/laravel-loadfile/license)](//packagist.org/packages/ellgreen/laravel-loadfile)

A package to help with loading files into MySQL tables.

This uses MySQL's LOAD DATA statement to load text files quickly into your database.

This is usually **20 times** faster than using INSERT statements according to:
https://dev.mysql.com/doc/refman/8.0/en/insert-optimization.html

### Options

This library currently can handle any of the options in a normal
LOAD DATA statement except for the partitioned table support. This will
be included in a future release of laravel-loadfile.

**Further information on the following options that can be passed to the
load file builder can be found here:**

https://dev.mysql.com/doc/refman/8.0/en/load-data.html

## Installation

**Requires >= PHP 8.2 and >= Laravel 12**

*Older versions of Laravel and PHP are supported through previous releases of this library*

| Package | PHP    | Laravel |
|---------|--------|---------|
| 4.1     | 8.2+ (8.3+ for Laravel 13) | 12, 13 |
| 4.0     | 8.2+   | 12      |
| 3.1     | 8.1+   | 9, 10, 11 |
| 3.0     | 8.1+   | 9, 10   |
| 2.0     | 8.0+   | 8, 9    |
| 1.2     | 7.4, 8.x | 6, 7, 8 |

```bash
composer require ellgreen/laravel-loadfile
```

### Loading files

To use local files you will need to have `local_infile` enabled for
the client and server. To do this on the Laravel side you will need
to add the following to the `options` part of your database config:
```php
'options' => [
    PDO::MYSQL_ATTR_LOCAL_INFILE => true,
],
```

On PHP 8.5 and later `PDO::MYSQL_ATTR_LOCAL_INFILE` is deprecated, use
`Pdo\Mysql::ATTR_LOCAL_INFILE` (available since PHP 8.4) instead.

#### Simple file import

```php
use EllGreen\LaravelLoadFile\Laravel\Facades\LoadFile;

LoadFile::file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns(['forename', 'surname', 'employee_id'])
    ->load();
```

#### Ignoring header row

```php
LoadFile::file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns(['forename', 'surname', 'employee_id'])
    ->ignoreLines(1)
    ->load();
```

#### Specifying field options

```php
LoadFile::file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns(['forename', 'surname', 'employee_id'])
    // like this
    ->fieldsTerminatedBy(',')
    ->fieldsEscapedBy('\\\\')
    ->fieldsEnclosedBy('"')
    // or
    ->fields(',', '"', '\\\\')
    ->load();
```

#### Specifying line options

```php
LoadFile::file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns(['forename', 'surname', 'employee_id'])
    // like this
    ->linesStartingBy('')
    ->linesTerminatedBy('\\n')
    // or
    ->lines('', '\\n')
    ->load();
```

#### Input preprocessing (set)

```php
LoadFile::file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns([
        DB::raw('@forename'),
        DB::raw('@surname'),
        'employee_id',
    ])
    ->set([
        'name' => DB::raw("concat(@forename, ' ', @surname)"),
    ])
    ->load();
```

#### Using a different connection

```php
LoadFile::connection('mysql')
    ->file('/path/to/employees.csv', $local = true)
    ->into('employees')
    ->columns(['forename', 'surname', 'employee_id'])
    ->load();
```

#### Duplicate-key and error handling

```php
LoadFile::connection('mysql')
    ->file('/path/to/employees.csv', $local = true)
    ->replace()
    // or
    ->ignore()
    ->into('employees')
    ->load();
```


## Loading data into Eloquent Models

Simply add the `LoadsFiles` trait to your model like so:

```php
use EllGreen\LaravelLoadFile\Laravel\Traits\LoadsFiles;

class User extends Model
{
    use LoadsFiles;
}
```

Then you can use the following method to load a file into that table:

```php
User::loadFile('/path/to/users.csv', $local = true);
```

### Need to specify options to load the file with?

Add the following method to your Model

```php
class User extends Model
{
    use LoadsFiles;

    public function loadFileOptions(Builder $builder): void
    {
        $builder
            ->fieldsTerminatedBy(',')
            ->ignoreLines(1);
    }
}
```

### Or you can get an instance of the query builder on the fly

```php
User::loadFileBuilder($file, $local)
    ->replace()
    ->ignoreLines(1)
    ->load();
```

## Development

### Check

Runs linting, static analysis, and unit tests.

```shell
composer check
```

### All tests

Runs unit and feature tests against a MySQL database.

**You will need [docker](https://www.docker.com/) installed for the database, and PHP
with the `pdo_mysql` extension and a coverage driver (PCOV or Xdebug).**

```shell
composer test
```

If port 3306 is already in use, choose another one:

```shell
DB_PORT=33060 composer test
```

This tests the PHP and Laravel versions you have installed. CI tests all supported versions.
