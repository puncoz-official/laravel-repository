<script setup lang="ts">
import { computed, ref } from 'vue'

interface CodeTab {
  id: string
  filename: string
  lines: string[]
  command: string
  badge: string
  badgeClass: string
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
      `<span class="text-pink-400">class</span> <span class="text-sky-300">PostEloquentRepository</span> <span class="text-pink-400">extends</span> <span class="text-sky-300">LaravelRepository</span>`,
      `    <span class="text-pink-400">implements</span> <span class="text-sky-300">PostRepository</span>, <span class="text-sky-300">CacheableInterface</span>`,
      `{`,
      `    <span class="text-pink-400">use</span> <span class="text-sky-300">CacheableRepository</span>;`,
      ``,
      `    <span class="text-pink-400">protected</span> <span class="text-slate-200">$cacheMinutes</span> <span class="text-purple-400">=</span> <span class="text-amber-300">60</span>;`,
      `    <span class="text-pink-400">protected</span> <span class="text-slate-200">$cacheOnly</span> <span class="text-purple-400">=</span> [<span class="text-cyan-200">'all'</span>, <span class="text-cyan-200">'paginate'</span>, <span class="text-cyan-200">'find'</span>];`,
      ``,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">model</span>(): <span class="text-sky-300">string</span>`,
      `    {`,
      `        <span class="text-pink-400">return</span> <span class="text-sky-300">Post</span>::<span class="text-pink-400">class</span>;`,
      `    }`,
      `}`,
    ],
    command: "$posts = $repository->with('comments')->paginate(15);",
    badge: 'CACHE HIT',
    badgeClass: 'bg-emerald-400 text-zinc-950',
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
      `<span class="text-pink-400">class</span> <span class="text-sky-300">PostListFilter</span> <span class="text-pink-400">extends</span> <span class="text-sky-300">Filterable</span>`,
      `{`,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">searchFilter</span>(<span class="text-sky-300">Builder</span> <span class="text-slate-200">$query</span>, ?<span class="text-sky-300">string</span> <span class="text-slate-200">$term</span>): <span class="text-sky-300">Builder</span>`,
      `    {`,
      `        <span class="text-pink-400">return</span> <span class="text-slate-200">$query</span><span class="text-purple-400">-&gt;</span><span class="text-emerald-300">where</span>(<span class="text-cyan-200">'title'</span>, <span class="text-cyan-200">'like'</span>, <span class="text-cyan-200">"%{$term}%"</span>);`,
      `    }`,
      ``,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">statusFilter</span>(<span class="text-sky-300">Builder</span> <span class="text-slate-200">$query</span>, ?<span class="text-sky-300">string</span> <span class="text-slate-200">$status</span>): <span class="text-sky-300">Builder</span>`,
      `    {`,
      `        <span class="text-pink-400">return</span> <span class="text-slate-200">$query</span><span class="text-purple-400">-&gt;</span><span class="text-emerald-300">where</span>(<span class="text-cyan-200">'status'</span>, <span class="text-slate-200">$status</span>);`,
      `    }`,
      `}`,
    ],
    command: '$repository->filter(new PostListFilter($request->all()))->all();',
    badge: 'FILTERED',
    badgeClass: 'bg-violet-400 text-zinc-950',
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
      `<span class="text-pink-400">class</span> <span class="text-sky-300">PostTransformer</span> <span class="text-pink-400">extends</span> <span class="text-sky-300">TransformerAbstract</span>`,
      `{`,
      `    <span class="text-pink-400">protected array</span> <span class="text-slate-200">$availableIncludes</span> <span class="text-purple-400">=</span> [<span class="text-cyan-200">'comments'</span>];`,
      ``,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">transform</span>(<span class="text-sky-300">Post</span> <span class="text-slate-200">$post</span>): <span class="text-sky-300">array</span>`,
      `    {`,
      `        <span class="text-pink-400">return</span> [`,
      `            <span class="text-cyan-200">'id'</span> <span class="text-purple-400">=&gt;</span> <span class="text-slate-200">$post</span><span class="text-purple-400">-&gt;</span>id,`,
      `            <span class="text-cyan-200">'title'</span> <span class="text-purple-400">=&gt;</span> <span class="text-slate-200">$post</span><span class="text-purple-400">-&gt;</span>title,`,
      `            <span class="text-cyan-200">'status'</span> <span class="text-purple-400">=&gt;</span> <span class="text-slate-200">$post</span><span class="text-purple-400">-&gt;</span>status,`,
      `        ];`,
      `    }`,
      `}`,
    ],
    command: "$repository->setTransformer(PostTransformer::class)->setIncludes('comments')->find(1);",
    badge: 'FRACTAL',
    badgeClass: 'bg-sky-400 text-zinc-950',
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
      `<span class="text-pink-400">class</span> <span class="text-sky-300">PostController</span> <span class="text-pink-400">extends</span> <span class="text-sky-300">Controller</span>`,
      `{`,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">__construct</span>(`,
      `        <span class="text-pink-400">private</span> <span class="text-sky-300">PostRepository</span> <span class="text-slate-200">$posts</span>`,
      `    ) {}`,
      ``,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">index</span>(<span class="text-sky-300">Request</span> <span class="text-slate-200">$request</span>)`,
      `    {`,
      `        <span class="text-pink-400">return</span> <span class="text-slate-200">$this</span><span class="text-purple-400">-&gt;</span>posts`,
      `            <span class="text-purple-400">-&gt;</span><span class="text-emerald-300">filter</span>(<span class="text-pink-400">new</span> <span class="text-sky-300">PostListFilter</span>(<span class="text-slate-200">$request</span><span class="text-purple-400">-&gt;</span><span class="text-emerald-300">all</span>()))`,
      `            <span class="text-purple-400">-&gt;</span><span class="text-emerald-300">orderBy</span>(<span class="text-cyan-200">'created_at'</span>, <span class="text-cyan-200">'desc'</span>)`,
      `            <span class="text-purple-400">-&gt;</span><span class="text-emerald-300">paginate</span>(<span class="text-amber-300">15</span>);`,
      `    }`,
      `}`,
    ],
    command: 'php artisan make:repository Post',
    badge: 'CREATED',
    badgeClass: 'bg-emerald-400 text-zinc-950',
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
  <div
    class="w-full max-w-[580px] overflow-hidden rounded-2xl border border-white/10 bg-[#16161b] text-left font-mono shadow-2xl ring-1 ring-violet-500/15"
  >
    <div
      class="flex gap-1 overflow-x-auto border-b border-white/10 bg-white/[0.02] px-3"
      role="tablist"
      aria-label="Code examples"
    >
      <button
        v-for="tab in tabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="tab.id === activeTab.id"
        :class="[
          'relative cursor-pointer whitespace-nowrap border-0 bg-transparent px-3 py-3 font-mono text-xs transition-colors',
          tab.id === activeTab.id
            ? 'font-medium text-white after:absolute after:inset-x-1.5 after:bottom-0 after:h-0.5 after:rounded-t after:bg-violet-400'
            : 'text-zinc-400 hover:text-zinc-200',
        ]"
        @click="activeId = tab.id"
      >
        {{ tab.filename }}
      </button>
    </div>

    <div class="p-5">
      <pre class="m-0 overflow-x-auto bg-transparent p-0 text-[13px] leading-relaxed text-zinc-200"><code><span
        v-for="(line, idx) in activeTab.lines"
        :key="`${activeTab.id}-${idx}`"
        class="block"
        v-html="line || ' '"
      /></code></pre>

      <div class="mt-4 rounded-xl border border-white/[0.07] bg-[#0e0e12] px-4 py-3 text-xs leading-relaxed text-zinc-400">
        <div class="flex gap-2 overflow-x-auto whitespace-nowrap pb-1.5 text-zinc-300">
          <span class="select-none text-zinc-500">$</span>
          <span>{{ activeTab.command }}</span>
        </div>

        <div class="mb-1 flex items-center gap-2">
          <span
            :class="[
              'inline-block rounded px-1.5 py-0.5 text-[11px] font-bold tracking-wider',
              activeTab.badgeClass,
            ]"
          >
            {{ activeTab.badge }}
          </span>
          <span class="font-medium text-zinc-100">{{ activeTab.filename }}</span>
        </div>

        <div
          v-for="(out, i) in activeTab.outputLines"
          :key="i"
          class="pl-0.5 text-emerald-300"
        >
          {{ out }}
        </div>

        <div class="mt-2 flex flex-wrap items-center gap-1.5 border-t border-white/[0.06] pt-2 text-[11.5px]">
          <span class="text-zinc-400">{{ activeTab.summaryLabel }}</span>
          <span class="text-emerald-400">{{ activeTab.summaryValue }}</span>
          <span class="text-zinc-600">·</span>
          <span class="text-violet-400">{{ activeTab.summaryMeta }}</span>
        </div>
      </div>
    </div>
  </div>
</template>
