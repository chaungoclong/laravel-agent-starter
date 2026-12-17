<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Product;

use App\Modules\Product\GetPricingSummary\GetPricingSummaryData;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryQuery;
use App\Modules\Product\GetPricingSummary\PricingSummaryReader;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use LogicException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;
use stdClass;

final class GetPricingSummaryQueryTest extends TestCase
{
    private const string KEY = 'product:1:pricing:summary:v1';

    public function test_cache_hit_does_not_lock_or_read_database(): void
    {
        $data = new GetPricingSummaryData(1, '10.50', 'USD');
        $cache = $this->createMock(Repository::class);
        $cache->expects(self::once())->method('get')
            ->with(self::KEY, self::isInstanceOf(stdClass::class))->willReturn($data);
        $cache->expects(self::never())->method('getStore');
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::never())->method('read');

        self::assertSame($data, (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1));
    }

    public function test_cache_miss_fills_cache_once(): void
    {
        $data = new GetPricingSummaryData(1, '10.50', 'USD');
        $cache = new CacheRepository(new ArrayStore);
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::once())->method('read')->with(1)->willReturn($data);
        $query = new GetPricingSummaryQuery($cache, $reader, new NullLogger);

        self::assertSame($data, $query->execute(1));
        self::assertSame($data, $cache->get(self::KEY));
        self::assertSame($data, $query->execute(1));
    }

    public function test_second_check_returns_value_filled_by_another_worker(): void
    {
        $data = new GetPricingSummaryData(1, '10.50', 'USD');
        $cache = $this->createMock(Repository::class);
        $reads = 0;
        $cache->expects(self::exactly(2))->method('get')
            ->willReturnCallback(function (string $key, object $miss) use (&$reads, $data): object {
                self::assertSame(self::KEY, $key);
                self::assertInstanceOf(stdClass::class, $miss);

                return ++$reads === 1 ? $miss : $data;
            });
        $cache->expects(self::never())->method('put');

        $lock = $this->createMock(Lock::class);
        $lock->expects(self::once())->method('block')->willReturnCallback(
            static fn (int $seconds, callable $callback): GetPricingSummaryData => $callback(),
        );
        $store = $this->createMockForIntersectionOfInterfaces([Store::class, LockProvider::class]);
        $store->expects(self::once())->method('lock')->with('lock:'.self::KEY, 10)->willReturn($lock);
        $cache->method('getStore')->willReturn($store);

        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::never())->method('read');

        self::assertSame($data, (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1));
    }

    public function test_unsupported_store_fails_without_reading_database(): void
    {
        $cache = $this->createMock(Repository::class);
        $cache->method('get')->willReturnCallback(static fn (string $key, object $miss): object => $miss);
        $cache->method('getStore')->willReturn($this->createMock(Store::class));
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::never())->method('read');

        $this->expectException(LogicException::class);
        (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1);
    }

    public function test_lock_timeout_never_falls_back_to_unlocked_read(): void
    {
        $cache = $this->createMock(Repository::class);
        $cache->method('get')->willReturnCallback(static fn (string $key, object $miss): object => $miss);
        $lock = $this->createMock(Lock::class);
        $lock->expects(self::once())->method('block')->willThrowException(new LockTimeoutException);
        $store = $this->createMockForIntersectionOfInterfaces([Store::class, LockProvider::class]);
        $store->method('lock')->willReturn($lock);
        $cache->method('getStore')->willReturn($store);
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::never())->method('read');

        $this->expectException(LockTimeoutException::class);
        (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1);
    }

    public function test_reader_failure_releases_lock_without_caching(): void
    {
        $store = new ArrayStore;
        $cache = new CacheRepository($store);
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->method('read')->willThrowException(new RuntimeException('Database unavailable'));

        try {
            (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1);
            self::fail('Expected exception.');
        } catch (RuntimeException $exception) {
            self::assertSame('Database unavailable', $exception->getMessage());
        }

        self::assertNull($cache->get(self::KEY));
        $lock = $store->lock('lock:'.self::KEY, 10);
        self::assertTrue($lock->get());
        $lock->release();
    }

    public function test_invalid_cached_payload_is_replaced(): void
    {
        $cache = new CacheRepository(new ArrayStore);
        $cache->put(self::KEY, ['legacy' => true], 300);
        $data = new GetPricingSummaryData(1, '10.50', 'USD');
        $reader = $this->createMock(PricingSummaryReader::class);
        $reader->expects(self::once())->method('read')->willReturn($data);

        self::assertSame($data, (new GetPricingSummaryQuery($cache, $reader, new NullLogger))->execute(1));
        self::assertSame($data, $cache->get(self::KEY));
    }
}
