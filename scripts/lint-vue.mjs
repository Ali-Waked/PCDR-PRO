import { readdir, readFile } from 'node:fs/promises'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { compileScript, compileTemplate, parse } from 'vue/compiler-sfc'

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', 'resources', 'js')

async function vueFiles(directory) {
  const entries = await readdir(directory, { withFileTypes: true })
  const files = []
  for (const entry of entries) {
    const fullPath = path.join(directory, entry.name)
    if (entry.isDirectory()) {
      files.push(...await vueFiles(fullPath))
    } else if (entry.name.endsWith('.vue')) {
      files.push(fullPath)
    }
  }
  return files
}

const failures = []
const files = await vueFiles(root)

for (const filename of files) {
  const source = await readFile(filename, 'utf8')
  const id = path.relative(root, filename)

  try {
    const { descriptor, errors } = parse(source, { filename })
    if (errors.length) {
      throw new Error(errors.map((error) => error.message).join('\n'))
    }

    const hasScript = Boolean(descriptor.script || descriptor.scriptSetup)
    const script = hasScript ? compileScript(descriptor, { id, filename }) : null
    if (descriptor.template) {
      const template = compileTemplate({
        id,
        filename,
        source: descriptor.template.content,
        compilerOptions: script ? { bindingMetadata: script.bindings } : {},
      })
      if (template.errors.length) {
        throw new Error(template.errors.map((error) => String(error.message ?? error)).join('\n'))
      }
    }
  } catch (error) {
    failures.push(`${id}: ${error.message}`)
  }
}

if (failures.length) {
  console.error(`Vue lint failed for ${failures.length} file(s):\n${failures.join('\n')}`)
  process.exit(1)
}

console.log(`Vue lint passed for ${files.length} component(s).`)
