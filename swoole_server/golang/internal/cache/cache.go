package cache

import (
	"hash/fnv"
	"sync"
	"time"
)

// Item 本地缓存条目：替代 Swoole\Table 的角色（进程内零网络IO）
type Item struct {
	Value    any   // 已解析好的数据结构，读取方直接类型断言
	ExpireAt int64 // 秒级时间戳
}

const shards = 64

// Local 分片并发 map，降低锁竞争
type Local struct {
	shards [shards]struct {
		sync.RWMutex
		m map[string]Item
	}
}

func NewLocal() *Local {
	c := &Local{}
	for i := 0; i < shards; i++ {
		c.shards[i].m = make(map[string]Item, 1024)
	}
	return c
}

func shardOf(key string) int {
	h := fnv.New32a()
	h.Write([]byte(key))
	return int(h.Sum32() % shards)
}

func (c *Local) Get(key string) (any, bool) {
	s := &c.shards[shardOf(key)]
	s.RLock()
	it, ok := s.m[key]
	s.RUnlock()
	if !ok {
		return nil, false
	}
	if time.Now().Unix() >= it.ExpireAt {
		c.Delete(key)
		return nil, false
	}
	return it.Value, true
}

func (c *Local) Set(key string, v any, ttl time.Duration) {
	s := &c.shards[shardOf(key)]
	s.Lock()
	s.m[key] = Item{Value: v, ExpireAt: time.Now().Add(ttl).Unix()}
	s.Unlock()
}

func (c *Local) Delete(key string) {
	s := &c.shards[shardOf(key)]
	s.Lock()
	delete(s.m, key)
	s.Unlock()
}

// Stats 统计当前条目数（管理端点用）
func (c *Local) Stats() int {
	n := 0
	for i := 0; i < shards; i++ {
		s := &c.shards[i]
		s.RLock()
		n += len(s.m)
		s.RUnlock()
	}
	return n
}
