import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import test from 'node:test'
import zlib from 'node:zlib'
import { buildArtwork } from '../scripts/make-fingerprint.mjs'

const root = path.resolve(import.meta.dirname, '..')
const output = path.join(root, 'resources/js/Components/Public/fingerprint-paths.json')
const artwork = JSON.parse(fs.readFileSync(output, 'utf8'))
function assertPathData(d) {
    assert.match(d, /^M/, 'path must start with a move command')
    const commands = d.match(/[MCZ][^MCZ]*/g) || []

    for (const command of commands) {
        const name = command[0]
        const args = command.slice(1).trim().split(/[\s,]+/).filter(Boolean)
        const expected = name === 'M' ? 2 : name === 'C' ? 6 : 0
        assert.equal(args.length, expected, `invalid ${name} command in ${d.slice(0, 40)}`)
        for (const arg of args) {
            assert.match(arg, /^-?\d+(?:\.\d+)?$/, `invalid number: ${arg}`)
            assert.ok(Number.isFinite(Number(arg)), `invalid number: ${arg}`)
        }
    }

    assert.equal(commands.map((command) => command[0]).join(''), d.match(/[MCZ]/g)?.join('') ?? '')
}

test('fingerprint artwork has enough ridges at both detail levels', () => {
    assert.ok(artwork.lg.ridges.length >= 26, `expected at least 26 lg ridges, got ${artwork.lg.ridges.length}`)
    assert.ok(artwork.sm.ridges.length >= 16, `expected at least 16 sm ridges, got ${artwork.sm.ridges.length}`)
    assert.equal(artwork.viewBox, '0 0 200 260')
})

test('fingerprint path data is valid SVG', () => {
    for (const level of ['lg', 'sm']) {
        assertPathData(artwork[level].pad || artwork.pad)
        for (const ridge of artwork[level].ridges) {
            assertPathData(ridge.d)
            assert.ok(ridge.rank >= 0)
            assert.ok(ridge.edgeFade > 0 && ridge.edgeFade <= 1)
            assert.ok(ridge.weight >= 0.88 && ridge.weight <= 1.12)
        }
    }
    assertPathData(artwork.pad)
})

test('fingerprint JSON stays under the gzip budget', () => {
    const bytes = zlib.gzipSync(JSON.stringify(artwork)).length
    assert.ok(bytes < 14 * 1024, `gzip size ${bytes} exceeds 14 KB`)
})

test('fingerprint generator is deterministic and matches the committed JSON', () => {
    const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'fingerprint-'))
    const first = path.join(directory, 'first.json')
    const second = path.join(directory, 'second.json')
    const script = path.join(root, 'scripts/make-fingerprint.mjs')

    execFileSync(process.execPath, [script, '--out', first], { cwd: root, stdio: 'ignore' })
    execFileSync(process.execPath, [script, '--out', second], { cwd: root, stdio: 'ignore' })

    assert.equal(fs.readFileSync(first, 'utf8'), fs.readFileSync(second, 'utf8'))
    assert.equal(fs.readFileSync(first, 'utf8'), fs.readFileSync(output, 'utf8'))
    assert.equal(JSON.stringify(buildArtwork()), JSON.stringify(artwork), null, 2)
})
