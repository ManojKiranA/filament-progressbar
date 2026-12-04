import { build, context } from 'esbuild'

const options = {
    entryPoints: ['resources/js/progressbar.js'],
    outfile: 'resources/dist/components/progressbar.js',
    bundle: true,
    format: 'esm',
    minify: true,
    target: ['es2020'],
    legalComments: 'none',
    banner: { js: '/* progressbar.js (MIT, Kimmo Brunfeldt) bundled for manojkiran/filament-progressbar */' },
}

if (process.argv.includes('--watch')) {
    const ctx = await context(options)
    await ctx.watch()
    console.log('Watching resources/js ...')
} else {
    await build(options)
    console.log('Built resources/dist/components/progressbar.js')
}
