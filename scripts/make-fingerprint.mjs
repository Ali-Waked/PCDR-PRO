#!/usr/bin/env node
/**
 * Reproducible fingerprint artwork generator.
 *
 * Uses a seeded Sherlock–Monro loop field, Jobard–Lefer style streamlines and
 * smoothing (RDP + Catmull–Rom). No external packages, no raster assets.
 */

import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const SEED = 0x5eed1a7
const VIEWBOX = { width: 200, height: 260 }
const PAD = { cx: 100, cy: 130, halfWidth: 78, halfHeight: 104 }
const CORE = { x: 100, y: 92 }
const DELTA = { x: 142, y: 186 }
const THETA0 = -0.4
const STEP = 1.2
const MAX_STEPS = 420
const TAU = Math.PI * 2

const LEVELS = {
  lg: { separation: 6.0, strokeWidth: 2.2 },
  sm: { separation: 8.8, strokeWidth: 3.2 },
}

function mulberry32(seed) {
  let state = seed >>> 0

  return function next() {
    state = (state + 0x6D2B79F5) >>> 0
    let value = state
    value = Math.imul(value ^ (value >>> 15), value | 1)
    value ^= value + Math.imul(value ^ (value >>> 7), value | 61)

    return ((value ^ (value >>> 14)) >>> 0) / 4294967296
  }
}

const noiseRandom = mulberry32(SEED ^ 0x9e3779b9)
const NOISE_PHASE = [noiseRandom() * TAU, noiseRandom() * TAU, noiseRandom() * TAU]

function fieldAngle(x, y) {
  const coreArg = Math.atan2(y - CORE.y, x - CORE.x)
  const deltaArg = Math.atan2(y - DELTA.y, x - DELTA.x)
  const noise = (
    Math.sin(x * 0.031 + NOISE_PHASE[0]) * Math.cos(y * 0.024 + NOISE_PHASE[1])
    + 0.5 * Math.sin((x + y) * 0.018 + NOISE_PHASE[2])
  ) * (5 * Math.PI / 180 / 1.5)

  return 0.5 * (coreArg - deltaArg) + THETA0 + noise
}

function padHalfWidth(y) {
  const t = (y - PAD.cy) / PAD.halfHeight
  if (Math.abs(t) >= 1) {
    return 0
  }
  const body = Math.pow(Math.max(0, 1 - Math.pow(Math.abs(t), 2.6)), 0.42)
  const shoulder = 1 + 0.035 * Math.exp(-Math.pow((t + 0.18) / 0.34, 2))

  return PAD.halfWidth * body * shoulder
}

function insidePad(x, y, margin = 0) {
  if (y < PAD.cy - PAD.halfHeight + margin || y > PAD.cy + PAD.halfHeight - margin) {
    return false
  }

  return Math.abs(x - PAD.cx) <= padHalfWidth(y) - margin
}

function distance(a, b) {
  return Math.hypot(a.x - b.x, a.y - b.y)
}

function derivative(point) {
  const angle = fieldAngle(point.x, point.y)

  return { x: Math.cos(angle), y: Math.sin(angle) }
}

function rk4(point, direction, step) {
  const k1 = derivative(point)
  const k2 = derivative({ x: point.x + direction * step * k1.x / 2, y: point.y + direction * step * k1.y / 2 })
  const k3 = derivative({ x: point.x + direction * step * k2.x / 2, y: point.y + direction * step * k2.y / 2 })
  const k4 = derivative({ x: point.x + direction * step * k3.x, y: point.y + direction * step * k3.y })

  return {
    x: point.x + direction * step * (k1.x + 2 * k2.x + 2 * k3.x + k4.x) / 6,
    y: point.y + direction * step * (k1.y + 2 * k2.y + 2 * k3.y + k4.y) / 6,
  }
}

class PointIndex {
  constructor(cellSize) {
    this.cellSize = cellSize
    this.cells = new Map()
  }

  key(x, y) {
    return `${Math.floor(x / this.cellSize)}:${Math.floor(y / this.cellSize)}`
  }

  add(point) {
    const key = this.key(point.x, point.y)
    const cell = this.cells.get(key) || []
    cell.push(point)
    this.cells.set(key, cell)
  }

  hasNear(point, radius) {
    const cx = Math.floor(point.x / this.cellSize)
    const cy = Math.floor(point.y / this.cellSize)
    const span = Math.ceil(radius / this.cellSize)
    const limit = radius * radius

    for (let dx = -span; dx <= span; dx++) {
      for (let dy = -span; dy <= span; dy++) {
        const cell = this.cells.get(`${cx + dx}:${cy + dy}`)
        if (!cell) {
          continue
        }
        for (const other of cell) {
          const sx = other.x - point.x
          const sy = other.y - point.y
          if (sx * sx + sy * sy < limit) {
            return true
          }
        }
      }
    }

    return false
  }
}

function integrate(seed, direction, stopRadius, index) {
  const points = [seed]
  let current = seed

  for (let stepNumber = 0; stepNumber < MAX_STEPS; stepNumber++) {
    const next = rk4(current, direction, STEP)

    if (!insidePad(next.x, next.y, 1.5)
        || distance(next, CORE) < 3.2
        || distance(next, DELTA) < 3.4
        || index.hasNear(next, stopRadius)) {
      break
    }

    points.push(next)
    current = next
  }

  return points
}

function addWobble(points, random) {
  const phase = random() * TAU
  let travelled = 0

  return points.map((point, index) => {
    if (index > 0) {
      travelled += distance(points[index - 1], point)
    }
    const offset = 0.34 * Math.sin(travelled * 0.048 + phase)
      + 0.14 * Math.sin(travelled * 0.107 + phase * 0.7)
    const angle = fieldAngle(point.x, point.y)

    return {
      x: point.x - Math.sin(angle) * offset,
      y: point.y + Math.cos(angle) * offset,
    }
  })
}

function perpendicularDistance(point, start, end) {
  const dx = end.x - start.x
  const dy = end.y - start.y
  if (dx === 0 && dy === 0) {
    return distance(point, start)
  }
  const t = Math.max(0, Math.min(1, ((point.x - start.x) * dx + (point.y - start.y) * dy) / (dx * dx + dy * dy)))

  return Math.hypot(point.x - (start.x + t * dx), point.y - (start.y + t * dy))
}

function simplify(points, epsilon) {
  if (points.length <= 2) {
    return points
  }
  let furthestIndex = 0
  let furthestDistance = 0

  for (let index = 1; index < points.length - 1; index++) {
    const d = perpendicularDistance(points[index], points[0], points[points.length - 1])
    if (d > furthestDistance) {
      furthestDistance = d
      furthestIndex = index
    }
  }

  if (furthestDistance <= epsilon) {
    return [points[0], points[points.length - 1]]
  }

  return [
    ...simplify(points.slice(0, furthestIndex + 1), epsilon).slice(0, -1),
    ...simplify(points.slice(furthestIndex), epsilon),
  ]
}

function round(value) {
  return Math.round(value * 10) / 10
}

function cubicPath(points) {
  if (points.length < 2) {
    return ''
  }
  const smooth = simplify(points, 0.35)
  let output = `M${round(smooth[0].x)} ${round(smooth[0].y)}`

  for (let index = 0; index < smooth.length - 1; index++) {
    const previous = smooth[index - 1] || smooth[index]
    const current = smooth[index]
    const next = smooth[index + 1]
    const after = smooth[index + 2] || next
    const c1x = current.x + (next.x - previous.x) / 6
    const c1y = current.y + (next.y - previous.y) / 6
    const c2x = next.x - (after.x - current.x) / 6
    const c2y = next.y - (after.y - current.y) / 6
    output += `C${round(c1x)} ${round(c1y)} ${round(c2x)} ${round(c2y)} ${round(next.x)} ${round(next.y)}`
  }

  return output
}

function breakOuterRidge(points, random) {
  const lengths = [0]
  for (let index = 1; index < points.length; index++) {
    lengths.push(lengths[index - 1] + distance(points[index - 1], points[index]))
  }
  const total = lengths[lengths.length - 1]
  if (total < 28) {
    return [points]
  }
  const start = total * (0.35 + random() * 0.3)
  const end = start + 2.8
  const before = points.filter((_, index) => lengths[index] < start)
  const after = points.filter((_, index) => lengths[index] > end)
  if (before.length < 4 || after.length < 4) {
    return [points]
  }

  return [before, after]
}

function buildLevel(name, level) {
  const random = mulberry32(SEED + (name === 'lg' ? 0x11 : 0x29))
  const separation = level.separation
  const index = new PointIndex(separation * 1.6)
  const seeds = []
  let row = 0

  for (let y = PAD.cy - PAD.halfHeight + 7; y <= PAD.cy + PAD.halfHeight - 7; y += separation * 2.8) {
    let column = 0
    for (let x = PAD.cx - PAD.halfWidth + 7; x <= PAD.cx + PAD.halfWidth - 7; x += separation * 2.8) {
      const jittered = {
        x: x + (row % 2 ? separation * 0.36 : 0) + (random() - 0.5) * 1.1,
        y: y + (random() - 0.5) * 1.1,
      }
      if (insidePad(jittered.x, jittered.y, 4)
          && distance(jittered, CORE) > 6.5
          && distance(jittered, DELTA) > 6.5) {
        seeds.push(jittered)
      }
      column++
    }
    row++
  }

  seeds.sort((first, second) => distance(first, CORE) - distance(second, CORE))

  const ridges = []

  for (const seed of seeds) {
    const ridgeGap = separation * (0.88 + random() * 0.24)
    const stopRadius = ridgeGap * 0.8
    const backward = integrate(seed, -1, stopRadius, index)
    const forward = integrate(seed, 1, stopRadius, index)
    const points = addWobble([...backward.reverse().slice(0, -1), ...forward], random)

    if (points.length < 12) {
      continue
    }

    let centroid = { x: 0, y: 0 }
    for (const point of points) {
      centroid.x += point.x
      centroid.y += point.y
    }
    centroid.x /= points.length
    centroid.y /= points.length

    if (!insidePad(centroid.x, centroid.y, 0)) {
      continue
    }

    for (const point of points) {
      index.add(point)
    }

    ridges.push({
      points,
      centroid,
      weight: [0.88, 1, 1.12][Math.floor(random() * 3)],
    })
  }

  ridges.sort((first, second) => distance(first.centroid, CORE) - distance(second.centroid, CORE))

  const outerBreakCandidates = ridges.slice(Math.max(0, ridges.length - 14))
  const broken = new Set()
  for (const ridge of outerBreakCandidates) {
    if (broken.size >= 3 && random() > 0.25) {
      continue
    }
    if (random() < 0.42) {
      broken.add(ridge)
    }
  }

  const fadeLadder = [0.6, 0.53, 0.46, 0.4]

  return {
    strokeWidth: level.strokeWidth,
    ridges: ridges.map((ridge, rank) => {
      const segments = broken.has(ridge) ? breakOuterRidge(ridge.points, random) : [ridge.points]
      const edgeFade = rank >= ridges.length - 4 ? fadeLadder[rank - (ridges.length - 4)] : 1

      return {
        d: segments.map(cubicPath).filter(Boolean).join(''),
        rank,
        edgeFade,
        weight: ridge.weight,
      }
    }),
  }
}

function padPath() {
  const right = []
  const left = []

  for (let index = 0; index <= 60; index++) {
    const y = PAD.cy - PAD.halfHeight + (PAD.halfHeight * 2 * index / 60)
    const half = padHalfWidth(y)
    right.push({ x: PAD.cx + half, y })
    left.unshift({ x: PAD.cx - half, y })
  }

  return `${cubicPath([...right, ...left, right[0]])}Z`
}

export function buildArtwork() {
  return {
    seed: SEED,
    viewBox: `0 0 ${VIEWBOX.width} ${VIEWBOX.height}`,
    pad: padPath(),
    core: { x: CORE.x, y: CORE.y },
    delta: { x: DELTA.x, y: DELTA.y },
    lg: buildLevel('lg', LEVELS.lg),
    sm: buildLevel('sm', LEVELS.sm),
  }
}

function main() {
  const outIndex = process.argv.indexOf('--out')
  const relativeOut = outIndex >= 0 ? process.argv[outIndex + 1] : 'resources/js/Components/Public/fingerprint-paths.json'
  const outPath = path.isAbsolute(relativeOut) ? relativeOut : path.resolve(process.cwd(), relativeOut)
  const json = `${JSON.stringify(buildArtwork(), null, 2)}\n`

  fs.mkdirSync(path.dirname(outPath), { recursive: true })
  fs.writeFileSync(outPath, json)
  process.stdout.write(`${relativeOut}: ${json.length} bytes\n`)
}

if (process.argv[1] && fileURLToPath(import.meta.url) === path.resolve(process.argv[1])) {
  main()
}
