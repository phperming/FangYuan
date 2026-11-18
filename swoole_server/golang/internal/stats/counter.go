package stats

import (
	"sync"
	"sync/atomic"
)

// KV 一个待同步计数
type KV struct {
	Key   string
	Delta int64
}

const counterShards = 16

// Counter 进程内请求统计计数器（替代 Swoole\Table 的 increment 列）
// 热路径只做一次原子加；后台协程定期 SnapshotAndReset 批量刷 Redis
type Counter struct {
	shards [counterShards]struct {
		sync.Mutex
		m map[string]*int64
	}
}

func NewCounter() *Counter {
	c := &Counter{}
	for i := 0; i < counterShards; i++ {
		c.shards[i].m = make(map[string]*int64, 8192)
	}
	return c
}

func shardOf(key string) int {
	var h uint32
	for i := 0; i < len(key); i++ {
		h = h*131 + uint32(key[i])
	}
	return int(h % counterShards)
}

func (c *Counter) Incr(key string, delta int64) {
	s := &c.shards[shardOf(key)]
	s.Lock()
	p, ok := s.m[key]
	if !ok {
		p = new(int64)
		s.m[key] = p
	}
	s.Unlock()
	atomic.AddInt64(p, delta)
}

// SnapshotAndReset 取出全部计数并清零（对齐 PHP clearTable：先减后同步，避免重复计数）
func (c *Counter) SnapshotAndReset() []KV {
	out := make([]KV, 0, 4096)
	for i := 0; i < counterShards; i++ {
		s := &c.shards[i]
		s.Lock()
		for k, p := range s.m {
			if v := atomic.SwapInt64(p, 0); v != 0 {
				out = append(out, KV{Key: k, Delta: v})
			}
		}
		s.Unlock()
	}
	return out
}
