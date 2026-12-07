<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'

interface CodeTab {
  id: string
  label: string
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
    label: 'PostRepository',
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
    badge: 'CACHEABLE',
    badgeClass: 'bg-emerald-400 text-zinc-950',
    outputLines: [
      '✓ Keyed by query state, pagination page, and transformer',
      '✓ Auto-invalidated on Post & Comment writes (afterCommit)',
    ],
    summaryLabel: 'Store:',
    summaryValue: 'Tag or version-token fallback',
    summaryMeta: 'TTL: 60 min',
  },
  {
    id: 'filter',
    label: 'PostListFilter',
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
      '✓ Lifecycle: preHook → filterMethods → postHook',
    ],
    summaryLabel: 'Criteria:',
    summaryValue: 'Composable FilterCriteria stack',
    summaryMeta: 'Eloquent Builder',
  },
  {
    id: 'transformer',
    label: 'PostTransformer',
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
      `        ];`,
      `    }`,
      ``,
      `    <span class="text-pink-400">public function</span> <span class="text-emerald-300">includeComments</span>(<span class="text-sky-300">Post</span> <span class="text-slate-200">$post</span>)`,
      `    {`,
      `        <span class="text-pink-400">return</span> <span class="text-slate-200">$this</span><span class="text-purple-400">-&gt;</span><span class="text-emerald-300">collection</span>(<span class="text-slate-200">$post</span><span class="text-purple-400">-&gt;</span>comments, <span class="text-pink-400">new</span> <span class="text-sky-300">CommentTransformer</span>());`,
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
    label: 'PostController',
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
    badge: 'SCAFFOLD',
    badgeClass: 'bg-emerald-400 text-zinc-950',
    outputLines: [
      '✓ app/Repositories/PostEloquentRepository.php',
      '✓ app/Repositories/PostRepository.php',
    ],
    summaryLabel: 'Next step:',
    summaryValue: 'Register binding manually in config/bindings/repositories.php',
    summaryMeta: 'Laravel 9–13',
  },
]

const activeIndex = ref<number>(0)
const tabRefs = ref<HTMLButtonElement[]>([])
const activeTab = computed(() => tabs[activeIndex.value] ?? tabs[0])

function selectTab(index: number, focus = false): void {
  activeIndex.value = (index + tabs.length) % tabs.length

  nextTick(() => {
    const el = tabRefs.value[activeIndex.value]
    el?.scrollIntoView({ inline: 'nearest', block: 'nearest' })

    if (focus) {
      el?.focus()
    }
  })
}

function onTabKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowRight') {
    event.preventDefault()
    selectTab(activeIndex.value + 1, true)
  } else if (event.key === 'ArrowLeft') {
    event.preventDefault()
    selectTab(activeIndex.value - 1, true)
  } else if (event.key === 'Home') {
    event.preventDefault()
    selectTab(0, true)
  } else if (event.key === 'End') {
    event.preventDefault()
    selectTab(tabs.length - 1, true)
  }
}
</script>

<template>
  <div
    class="w-full min-w-0 max-w-full overflow-hidden rounded-2xl border border-white/10 bg-[#16161b] text-left font-mono shadow-2xl ring-1 ring-violet-500/15 lg:max-w-[580px]"
  >
    <div class="relative border-b border-white/10 bg-white/[0.02]">
      <div
        class="flex gap-0.5 overflow-x-auto px-2.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        role="tablist"
        aria-label="Code examples"
      >
        <button
          v-for="(tab, index) in tabs"
          :id="`hero-tab-${tab.id}`"
          :key="tab.id"
          ref="tabRefs"
          type="button"
          role="tab"
          :aria-selected="index === activeIndex"
          :aria-controls="`hero-panel-${tab.id}`"
          :tabindex="index === activeIndex ? 0 : -1"
          :class="[
            'relative cursor-pointer whitespace-nowrap border-0 bg-transparent px-2.5! py-3! font-mono text-xs! leading-none! transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-violet-400',
            index === activeIndex
              ? 'font-medium! text-white! after:absolute after:inset-x-1.5 after:bottom-0 after:h-0.5 after:rounded-t after:bg-violet-400'
              : 'text-zinc-400! hover:text-zinc-200!',
          ]"
          @click="selectTab(index)"
          @keydown="onTabKeydown"
        >
          {{ tab.label }}
        </button>
      </div>
      <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-[#16161b] to-transparent sm:hidden"
      />
    </div>

    <div
      :id="`hero-panel-${activeTab.id}`"
      role="tabpanel"
      :aria-labelledby="`hero-tab-${activeTab.id}`"
      tabindex="0"
      class="p-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-violet-400 sm:p-5"
    >
      <pre class="m-0 overflow-x-auto bg-transparent p-0 pb-1 text-[12px] leading-relaxed text-zinc-200 [color-scheme:dark] [scrollbar-color:rgba(255,255,255,0.18)_transparent] [scrollbar-width:thin] sm:text-[13px]"><code><span
        v-for="(line, idx) in activeTab.lines"
        :key="`${activeTab.id}-${idx}`"
        class="block"
        v-html="line || ' '"
      /></code></pre>

      <div class="mt-4 rounded-xl border border-white/[0.07] bg-[#0e0e12] px-3.5 py-3 text-xs leading-relaxed text-zinc-400 sm:px-4">
        <div class="flex gap-2 overflow-x-auto whitespace-nowrap pb-1.5 text-zinc-300 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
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
          <span class="truncate font-medium text-zinc-100">{{ activeTab.filename }}</span>
        </div>

        <div
          v-for="(out, i) in activeTab.outputLines"
          :key="i"
          class="break-words pl-0.5 text-emerald-300"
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
