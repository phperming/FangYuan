package limiter

import (
	"strconv"
	"sync"
	"sync/atomic"
	"time"
)

// PerSec 秒级固定窗口限流器（通用 key 版）：key+当前秒窗口内原子计数，超阈值拒绝。
// 零网络IO，进程内，适合接入层热路径（如单IP限流）；PerUser 基于它实现。
type PerSec struct {
	mu      sync.Mutex
	buckets map[string]*bucket
	limit   int
}

type bucket struct {
	win   int64 // 秒级窗口
	count atomic.Int32
}

func NewPerSec(limitPerSec int) *PerSec {
	p := &PerSec{buckets: make(map[string]*bucket, 4096), limit: limitPerSec}
	go p.gc()
	return p
}

// Allow key 在窗口内未超 limit 返回 true
func (p *PerSec) Allow(key string) bool {
	now := time.Now().Unix()
	p.mu.Lock()
	b, ok := p.buckets[key]
	if !ok {
		b = &bucket{}
		p.buckets[key] = b
	}
	p.mu.Unlock()
	for {
		w := b.win
		if w != now {
			if !atomic.CompareAndSwapInt64(&b.win, w, now) {
				continue
			}
			b.count.Store(0)
		}
		break
	}
	return b.count.Add(1) <= int32(p.limit)
}

func (p *PerSec) gc() {
	t := time.NewTicker(30 * time.Second)
	defer t.Stop()
	for range t.C {
		now := time.Now().Unix()
		p.mu.Lock()
		for k, b := range p.buckets {
			if atomic.LoadInt64(&b.win) < now-60 {
				delete(p.buckets, k)
			}
		}
		p.mu.Unlock()
	}
}

// PerUser 每用户每秒限流器（基于 PerSec，替代 PHP 用 Redis 实现的 sms:new_before_limit_num）
type PerUser struct{ ps *PerSec }

func NewPerUser(limitPerSec int) *PerUser { return &PerUser{ps: NewPerSec(limitPerSec)} }

// Allow uid 在窗口内未超 limit 返回 true
func (p *PerUser) Allow(uid uint64) bool { return p.ps.Allow(strconv.FormatUint(uid, 10)) }

// AuthFail 鉴权失败熔断：同一 key（IP/clientId）在分钟窗口内失败次数超限后进入熔断，
// 熔断期间拒绝鉴权；攻击持续尝试会自动续期，停止攻击超过 blockFor 后自动恢复。
// 零网络 IO，热路径无额外往返。
type AuthFail struct {
	mu      sync.Mutex
	buckets map[string]*failBucket
	limit   int32
	blockNs int64 // 熔断时长（纳秒）
	stop    chan struct{}
	wg      sync.WaitGroup
}

type failBucket struct {
	slot  atomic.Int64 // 分钟窗口
	count atomic.Int32 // 当前窗口内失败次数
	until atomic.Int64 // 熔断截止（UnixNano），0 表示未熔断
}

func NewAuthFail(limitPerMin int, blockFor time.Duration) *AuthFail {
	if limitPerMin <= 0 {
		limitPerMin = 20
	}
	if blockFor <= 0 {
		blockFor = 10 * time.Minute
	}
	a := &AuthFail{
		buckets: make(map[string]*failBucket, 1024),
		limit:   int32(limitPerMin),
		blockNs: int64(blockFor),
		stop:    make(chan struct{}),
	}
	a.wg.Add(1)
	go a.gc()
	return a
}

// Close 停止后台 gc goroutine（进程退出/测试清理）
func (a *AuthFail) Close() {
	close(a.stop)
	a.wg.Wait()
}

// Blocked 是否处于熔断期
func (a *AuthFail) Blocked(key string) bool {
	if key == "" {
		return false
	}
	a.mu.Lock()
	b, ok := a.buckets[key]
	a.mu.Unlock()
	if !ok {
		return false
	}
	return time.Now().UnixNano() < b.until.Load()
}

// Record 记录一次鉴权失败；当前分钟窗口内超阈值即触发/续期熔断
func (a *AuthFail) Record(key string) {
	if key == "" {
		return
	}
	now := time.Now()
	slot := now.Unix() / 60
	a.mu.Lock()
	b, ok := a.buckets[key]
	if !ok {
		b = &failBucket{}
		a.buckets[key] = b
	}
	a.mu.Unlock()
	for {
		w := b.slot.Load()
		if w != slot {
			if !b.slot.CompareAndSwap(w, slot) {
				continue
			}
			b.count.Store(0)
		}
		break
	}
	if b.count.Add(1) > a.limit {
		b.until.Store(now.UnixNano() + a.blockNs)
	}
}

// Reset 清零某 key 的失败计数并解除熔断（改密/解封后用）
func (a *AuthFail) Reset(key string) {
	if key == "" {
		return
	}
	a.mu.Lock()
	defer a.mu.Unlock()
	if b, ok := a.buckets[key]; ok {
		b.count.Store(0)
		b.until.Store(0)
	}
}

func (a *AuthFail) gc() {
	defer a.wg.Done()
	t := time.NewTicker(time.Minute)
	defer t.Stop()
	for {
		select {
		case <-a.stop:
			return
		case now := <-t.C:
			a.gcOnce(now)
		}
	}
}

func (a *AuthFail) gcOnce(now time.Time) {
	a.mu.Lock()
	defer a.mu.Unlock()
	for k, b := range a.buckets {
		stale := b.slot.Load() < now.Unix()/60-5
		until := b.until.Load()
		if until == 0 && stale {
			// 长期无失败的桶直接删
			delete(a.buckets, k)
		} else if until > 0 && until < now.UnixNano()-a.blockNs {
			// 熔断已结束超过一个熔断周期、期间无新失败：重置为未熔断
			b.until.Store(0)
			b.count.Store(0)
		}
	}
}
