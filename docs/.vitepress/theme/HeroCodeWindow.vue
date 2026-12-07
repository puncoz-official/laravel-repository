<script setup lang="ts">
import { computed, ref } from 'vue'

interface CodeTab {
  id: string
  filename: string
  lines: string[]
  command: string
  badge: string
  badgeColor: 'green' | 'violet' | 'cyan'
  outputLines: string[]
  summaryLabel: string
  summaryValue: string
  summaryMeta: string
}

const tabs: CodeTab[] = [
  {
    id: 'repository',
    filename: 'PostRepository.php',
    lines: [
      `<span class="hl-kw">class</span> <span class="hl-cls">PostEloquentRepository</span> <span class="hl-kw">extends</span> <span class="hl-cls">LaravelRepository</span>`,
      `    <span class="hl-kw">implements</span> <span class="hl-cls">PostRepository</span>, <span class="hl-cls">CacheableInterface</span>`,
      `{`,
      `    <span class="hl-kw">use</span> <span class="hl-cls">CacheableRepository</span>;`,
      ``,
      `    <span class="hl-kw">protected</span> <span class="hl-var">$cacheMinutes</span> <span class="hl-op">=</span> <span class="hl-num">60</span>;`,
      `    <span class="hl-kw">protected</span> <span class="hl-var">$cacheOnly</span> <span class="hl-op">=</span> [<span class="hl-str">'all'</span>, <span class="hl-str">'paginate'</span>, <span class="hl-str">'find'</span>];`,
      ``,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">model</span>(): <span class="hl-cls">string</span>`,
      `    {`,
      `        <span class="hl-kw">return</span> <span class="hl-cls">Post</span>::<span class="hl-kw">class</span>;`,
      `    }`,
      `}`,
    ],
    command: '$posts = $repository->with(\'comments\')->paginate(15);',
    badge: 'CACHE HIT',
    badgeColor: 'green',
    outputLines: [
      '✓ key: laravel-repository:posts:paginate:p1 (TTL 60m)',
      '✓ auto-invalidated on Post & Comment writes (afterCommit)',
    ],
    summaryLabel: 'Queries:',
    summaryValue: '0 DB hits (served from cache)',
    summaryMeta: 'Duration: 0.4ms',
  },
  {
    id: 'filter',
    filename: 'PostListFilter.php',
    lines: [
      `<span class="hl-kw">class</span> <span class="hl-cls">PostListFilter</span> <span class="hl-kw">extends</span> <span class="hl-cls">Filterable</span>`,
      `{`,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">searchFilter</span>(<span class="hl-cls">Builder</span> <span class="hl-var">$query</span>, ?<span class="hl-cls">string</span> <span class="hl-var">$term</span>): <span class="hl-cls">Builder</span>`,
      `    {`,
      `        <span class="hl-kw">return</span> <span class="hl-var">$query</span><span class="hl-op">-></span><span class="hl-fn">where</span>(<span class="hl-str">'title'</span>, <span class="hl-str">'like'</span>, <span class="hl-str">"%{$term}%"</span>);`,
      `    }`,
      ``,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">statusFilter</span>(<span class="hl-cls">Builder</span> <span class="hl-var">$query</span>, ?<span class="hl-cls">string</span> <span class="hl-var">$status</span>): <span class="hl-cls">Builder</span>`,
      `    {`,
      `        <span class="hl-kw">return</span> <span class="hl-var">$query</span><span class="hl-op">-></span><span class="hl-fn">where</span>(<span class="hl-str">'status'</span>, <span class="hl-var">$status</span>);`,
      `    }`,
      `}`,
    ],
    command: '$repository->filter(new PostListFilter($request->all()))->all();',
    badge: 'FILTERED',
    badgeColor: 'violet',
    outputLines: [
      '✓ search → searchFilter() · status → statusFilter()',
      '✓ preHook → filterMethods → postHook',
    ],
    summaryLabel: 'Criteria:',
    summaryValue: '2 filters applied cleanly',
    summaryMeta: 'Eloquent Builder',
  },
  {
    id: 'transformer',
    filename: 'PostTransformer.php',
    lines: [
      `<span class="hl-kw">class</span> <span class="hl-cls">PostTransformer</span> <span class="hl-kw">extends</span> <span class="hl-cls">TransformerAbstract</span>`,
      `{`,
      `    <span class="hl-kw">protected array</span> <span class="hl-var">$availableIncludes</span> <span class="hl-op">=</span> [<span class="hl-str">'comments'</span>];`,
      ``,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">transform</span>(<span class="hl-cls">Post</span> <span class="hl-var">$post</span>): <span class="hl-cls">array</span>`,
      `    {`,
      `        <span class="hl-kw">return</span> [`,
      `            <span class="hl-str">'id'</span> <span class="hl-op">=></span> <span class="hl-var">$post</span><span class="hl-op">-></span>id,`,
      `            <span class="hl-str">'title'</span> <span class="hl-op">=></span> <span class="hl-var">$post</span><span class="hl-op">-></span>title,`,
      `            <span class="hl-str">'status'</span> <span class="hl-op">=></span> <span class="hl-var">$post</span><span class="hl-op">-></span>status,`,
      `        ];`,
      `    }`,
      `}`,
    ],
    command: '$repository->setTransformer(PostTransformer::class)->setIncludes(\'comments\')->find(1);',
    badge: 'FRACTAL',
    badgeColor: 'cyan',
    outputLines: [
      '✓ Serialized with DataArraySerializer',
      '✓ Transformer & includes tracked in cache key',
    ],
    summaryLabel: 'Output:',
    summaryValue: 'Normalized array + pagination meta',
    summaryMeta: 'League Fractal',
  },
  {
    id: 'controller',
    filename: 'PostController.php',
    lines: [
      `<span class="hl-kw">class</span> <span class="hl-cls">PostController</span> <span class="hl-kw">extends</span> <span class="hl-cls">Controller</span>`,
      `{`,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">__construct</span>(`,
      `        <span class="hl-kw">private</span> <span class="hl-cls">PostRepository</span> <span class="hl-var">$posts</span>`,
      `    ) {}`,
      ``,
      `    <span class="hl-kw">public function</span> <span class="hl-fn">index</span>(<span class="hl-cls">Request</span> <span class="hl-var">$request</span>)`,
      `    {`,
      `        <span class="hl-kw">return</span> <span class="hl-var">$this</span><span class="hl-op">-></span>posts`,
      `            <span class="hl-op">-></span><span class="hl-fn">filter</span>(<span class="hl-kw">new</span> <span class="hl-cls">PostListFilter</span>(<span class="hl-var">$request</span><span class="hl-op">-></span><span class="hl-fn">all</span>()))`,
      `            <span class="hl-op">-></span><span class="hl-fn">orderBy</span>(<span class="hl-str">'created_at'</span>, <span class="hl-str">'desc'</span>)`,
      `            <span class="hl-op">-></span><span class="hl-fn">paginate</span>(<span class="hl-num">15</span>);`,
      `    }`,
      `}`,
    ],
    command: 'php artisan make:repository Post',
    badge: 'CREATED',
    badgeColor: 'green',
    outputLines: [
      '✓ app/Repositories/PostEloquentRepository.php',
      '✓ app/Repositories/PostRepository.php',
    ],
    summaryLabel: 'Bindings:',
    summaryValue: 'Auto-bound via config/bindings/repositories.php',
    summaryMeta: 'Laravel 9–13',
  },
]

const activeId = ref<string>(tabs[0].id)
const activeTab = computed(() => tabs.find((t) => t.id === activeId.value) ?? tabs[0])
</script>

<template>
  <div class="hero-code-shell">
    <div class="hero-code-tabs" role="tablist" aria-label="Code examples">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="tab.id === activeTab.id"
        :class="['hero-code-tab', { active: tab.id === activeTab.id }]"
        @click="activeId = tab.id"
      >
        {{ tab.filename }}
      </button>
    </div>

    <div class="hero-code-body">
      <pre class="hero-code-pre"><code><span
        v-for="(line, idx) in activeTab.lines"
        :key="`${activeTab.id}-${idx}`"
        class="hero-code-line"
        v-html="line || ' '"
      /></code></pre>

      <div class="hero-code-terminal">
        <div class="hero-term-cmd">
          <span class="hero-term-prompt">$</span>
          <span>{{ activeTab.command }}</span>
        </div>
        <div class="hero-term-status">
          <span :class="['hero-term-badge', `badge-${activeTab.badgeColor}`]">
            {{ activeTab.badge }}
          </span>
          <span class="hero-term-title">{{ activeTab.filename }}</span>
        </div>
        <div
          v-for="(out, i) in activeTab.outputLines"
          :key="i"
          class="hero-term-out"
        >
          {{ out }}
        </div>
        <div class="hero-term-summary">
          <span class="hero-term-label">{{ activeTab.summaryLabel }}</span>
          <span class="hero-term-val">{{ activeTab.summaryValue }}</span>
          <span class="hero-term-dot">·</span>
          <span class="hero-term-meta">{{ activeTab.summaryMeta }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.hero-code-shell {
  width: 100%;
  max-width: 580px;
  border-radius: 14px;
  background: #16161b;
  border: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow:
    0 24px 60px -15px rgba(0, 0, 0, 0.45),
    0 0 0 1px rgba(91, 63, 217, 0.12);
  overflow: hidden;
  text-align: left;
  font-family: var(--vp-font-family-mono);
}

.hero-code-tabs {
  display: flex;
  gap: 0.25rem;
  padding: 0 0.75rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  background: rgba(255, 255, 255, 0.02);
  overflow-x: auto;
  scrollbar-width: none;
}

.hero-code-tabs::-webkit-scrollbar {
  display: none;
}

.hero-code-tab {
  position: relative;
  padding: 0.78rem 0.7rem;
  font-size: 0.78rem;
  font-family: var(--vp-font-family-mono);
  color: #8e8e9e;
  white-space: nowrap;
  cursor: pointer;
  background: transparent;
  border: 0;
  transition: color 0.15s ease;
}

.hero-code-tab:hover {
  color: #e4e4ec;
}

.hero-code-tab.active {
  color: #ffffff;
  font-weight: 500;
}

.hero-code-tab.active::after {
  content: '';
  position: absolute;
  left: 0.35rem;
  right: 0.35rem;
  bottom: 0;
  height: 2px;
  background: #8b74f5;
  border-radius: 2px 2px 0 0;
}

.hero-code-body {
  padding: 1.1rem 1.2rem 1.15rem;
}

.hero-code-pre {
  margin: 0;
  padding: 0;
  background: transparent;
  overflow-x: auto;
  font-size: 0.8rem;
  line-height: 1.65;
  color: #e4e4ec;
}

.hero-code-line {
  display: block;
}

:deep(.hl-kw) {
  color: #f472b6;
}

:deep(.hl-cls) {
  color: #7dd3fc;
}

:deep(.hl-fn) {
  color: #86efac;
}

:deep(.hl-str) {
  color: #a5f3fc;
}

:deep(.hl-var) {
  color: #e2e8f0;
}

:deep(.hl-op) {
  color: #c084fc;
}

:deep(.hl-num) {
  color: #fcd34d;
}

.hero-code-terminal {
  margin-top: 1rem;
  padding: 0.85rem 0.95rem;
  border-radius: 10px;
  background: #0e0e12;
  border: 1px solid rgba(255, 255, 255, 0.07);
  font-size: 0.74rem;
  line-height: 1.6;
  color: #a1a1b0;
}

.hero-term-cmd {
  display: flex;
  gap: 0.45rem;
  color: #d4d4df;
  overflow-x: auto;
  white-space: nowrap;
  padding-bottom: 0.35rem;
}

.hero-term-prompt {
  color: #6b6b7b;
  user-select: none;
}

.hero-term-status {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  margin-bottom: 0.3rem;
}

.hero-term-badge {
  display: inline-block;
  padding: 0.05rem 0.42rem;
  border-radius: 4px;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: #0b0b0e;
}

.badge-green {
  background: #4ade80;
}

.badge-violet {
  background: #a78bfa;
}

.badge-cyan {
  background: #38bdf8;
}

.hero-term-title {
  color: #f4f4f8;
  font-weight: 500;
}

.hero-term-out {
  color: #86efac;
  padding-left: 0.2rem;
}

.hero-term-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-top: 0.35rem;
  padding-top: 0.35rem;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
  font-size: 0.72rem;
}

.hero-term-label {
  color: #8e8e9e;
}

.hero-term-val {
  color: #4ade80;
}

.hero-term-dot {
  color: #525260;
}

.hero-term-meta {
  color: #a78bfa;
}
</style>
