#!/bin/sh
set -eu
cp -R /source/app /source/bin /source/tests /source/database /source/public /source/resources /source/composer.json /workspace/
if [ -f /source/composer.lock ]; then cp /source/composer.lock /workspace/; fi
cd /workspace
rm -f config.php educ.config.php
rm -rf vendor
composer install --no-interaction --prefer-dist
composer audit
php -r 'foreach (["pdo_mysql","dom","soap","curl","mbstring","openssl","sodium"] as $e) if (!extension_loaded($e)) exit(1); file_put_contents("config.php", "<?php return ".var_export(["dsn"=>"mysql:host=mysql;dbname=faktivo_ci;charset=utf8mb4","user"=>"faktivo_ci","password"=>"ci-only"],true).";");'
php bin/readiness.php
php tests/run.php > /tmp/faktivo-tests.log
cat /tmp/faktivo-tests.log
if grep -q '^SKIP' /tmp/faktivo-tests.log; then exit 1; fi
FAKTIVO_TEST_DB=1 php tests/mysql.php
