<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Product;

use App\Models\Product;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryHandler;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryQuery;
use App\Modules\Product\GetPricingSummary\PricingSummaryData;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use LogicException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use stdClass;

final class GetPricingSummaryHandlerTest extends TestCase
{
    private const string KEY = 'product:1:pricing:summary:v2';

    public function test_cache_hit_does_not_lock_or_read_database(): void
    {
        $data = new PricingSummaryData(1, '10.50', 'USD');
        $cache = $this->createMock(Repository::class);
        $cache->expects(self::once())->method('get')
            ->with(self::KEY, self::isInstanceOf(stdClass::class))->willReturn($data);
        $cache->expects(self::never())->method('getStore');

        self::assertSame($data, (new GetPricingSummaryHandler($cache, new Product, new NullLogger))->handle(new GetPricingSummaryQuery(1)));
    }

    public function test_second_check_returns_value_filled_by_another_worker(): void
    {
        $data = new PricingSummaryData(1, '10.50', 'USD');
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
            static fn (int $seconds, callable $callback): PricingSummaryData => $callback(),
        );
        $store = $this->createMockForIntersectionOfInterfaces([Store::class, LockProvider::class]);
        $store->expects(self::once())->method('lock')->with('lock:'.self::KEY, 10)->willReturn($lock);
        $cache->method('getStore')->willReturn($store);

        self::assertSame($data, (new GetPricingSummaryHandler($cache, new Product, new NullLogger))->handle(new GetPricingSummaryQuery(1)));
    }

    public function test_unsupported_store_fails_without_reading_database(): void
    {
        $cache = $this->createMock(Repository::class);
        $cache->method('get')->willReturnCallback(static fn (string $key, object $miss): object => $miss);
        $cache->method('getStore')->willReturn($this->createMock(Store::class));

        $this->expectException(LogicException::class);
        (new GetPricingSummaryHandler($cache, new Product, new NullLogger))->handle(new GetPricingSummaryQuery(1));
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

        $this->expectException(LockTimeoutException::class);
        (new GetPricingSummaryHandler($cache, new Product, new NullLogger))->handle(new GetPricingSummaryQuery(1));
    }
}
