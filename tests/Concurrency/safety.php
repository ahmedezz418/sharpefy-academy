<?php

function concurrencySafety(): void
{
    if (getenv('AFIIDAH_MYSQL_TESTS') !== '1' || ! app()->environment('testing')
        || config('database.default') !== 'mysql'
        || config('database.connections.mysql.database') !== 'afiidah_007_concurrency_test'
        || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)
        || config('database.connections.mysql.url')) {
        throw new RuntimeException('Refusing concurrency suite outside the dedicated local test database');
    }
}
