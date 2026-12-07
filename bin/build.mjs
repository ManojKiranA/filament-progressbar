import { build, context } from 'esbuild'

const options = {
    entryPoints: ['resources/js/progressbar.js'],
    outfile: 'resources/dist/components/progressbar.js',
    bundle: true,
    format: 'esm',
    minify: true,
    target: ['es2020'],
    legalComments: 'none',
    banner: { js: '/*! manojkiran/filament-progressbar (MIT). Bundles progressbar.js (c) Kimmo Brunfeldt, shifty (c) Jeremy Kahn and lodash.merge (c) OpenJS Foundation, all MIT: see THIRD-PARTY-NOTICES.md */' },
}

if (process.argv.includes('--watch')) {
    const ctx = await context(options)
    await ctx.watch()
    console.log('Watching resources/js ...')
} else {
    await build(options)
    console.log('Built resources/dist/components/progressbar.js')
}
