<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use CacheHelper;

/**
 * Unit tests for the file-based CacheHelper in includes/helpers.php.
 * A throwaway temporary directory is used so nothing touches the real cache.
 */
class CacheHelperTest extends TestCase
{
    /** @var string */
    private $dir;

    /** @var CacheHelper */
    private $cache;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rt_cache_' . uniqid('', true);
        $this->cache = new CacheHelper($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testConstructorCreatesDirectory(): void
    {
        $this->assertDirectoryExists($this->dir);
    }

    public function testGetReturnsNullForMissingKey(): void
    {
        $this->assertNull($this->cache->get('does-not-exist'));
    }

    public function testSetAndGetRoundTrip(): void
    {
        $this->cache->set('greeting', 'hello');
        $this->assertSame('hello', $this->cache->get('greeting'));
    }

    public function testSetAndGetPreservesComplexValues(): void
    {
        $value = ['a' => 1, 'b' => [2, 3], 'c' => true];
        $this->cache->set('complex', $value);
        $this->assertSame($value, $this->cache->get('complex'));
    }

    public function testExpiredEntriesReturnNull(): void
    {
        $this->cache->set('temp', 'value', -1);
        $this->assertNull($this->cache->get('temp'));
    }

    public function testDeleteRemovesEntry(): void
    {
        $this->cache->set('k', 'v');
        $this->cache->delete('k');
        $this->assertNull($this->cache->get('k'));
    }

    public function testClearRemovesAllEntries(): void
    {
        $this->cache->set('a', 1);
        $this->cache->set('b', 2);
        $this->cache->clear();
        $this->assertNull($this->cache->get('a'));
        $this->assertNull($this->cache->get('b'));
    }
}
