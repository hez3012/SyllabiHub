<template>
    <div class="poc">
        <header class="poc-bar">
            <div class="poc-brand">
                <strong>Umo proof of concept</strong>
                <span class="poc-tag">SyllabiHub · FoR Stage 5B.0</span>
            </div>

            <div class="poc-actions">
                <label class="poc-btn poc-btn-primary">
                    <input type="file" accept=".docx" hidden @change="onImport">
                    Import .docx
                </label>

                <button class="poc-btn" type="button" :disabled="busy" @click="exportDocx">
                    Export DOCX
                </button>

                <button class="poc-btn" type="button" :disabled="busy" @click="exportHtml">
                    Export HTML
                </button>

                <button class="poc-btn" type="button" :disabled="busy" @click="exportPdf">
                    Export PDF
                </button>
            </div>

            <div class="poc-status" :class="statusTone">{{ status }}</div>
        </header>

        <main class="poc-editor">
            <umo-editor ref="editor" v-bind="options" />
        </main>

        <aside v-if="log.length" class="poc-log">
            <div class="poc-log-head">
                <strong>Run log</strong>
                <button class="poc-link" type="button" @click="log = []">clear</button>
            </div>
            <ul>
                <li v-for="(entry, index) in log" :key="index">
                    <span class="poc-time">{{ entry.at }}</span>
                    <span>{{ entry.text }}</span>
                </li>
            </ul>
        </aside>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { UmoEditor } from '@umoteam/editor'
import mammoth from 'mammoth/mammoth.browser.js'

const editor = ref(null)
const busy = ref(false)
const status = ref('Ready. Import a .docx to begin.')
const statusTone = ref('tone-neutral')
const log = ref([])

const csrfToken = (() => {
    const match = window.location.hash.match(/csrf=([^&]+)/)
    return match ? decodeURIComponent(match[1]) : ''
})()

const options = ref({
    editorKey: 'syllabihub-poc',
    locale: 'en-US',
    height: '100%',
    theme: 'light',
    page: {
        layouts: ['page'],
        defaultOrientation: 'landscape',
        defaultMargin: { left: 1.5, right: 1.5, top: 1.5, bottom: 1.5 },
    },
    toolbar: {
        defaultMode: 'ribbon',
        menus: ['base', 'insert', 'table', 'tools', 'page', 'view', 'export'],
    },
    document: {
        title: 'Course Syllabus',
        content: '<p></p>',
    },
})

const stamp = () => new Date().toLocaleTimeString()

function note(text, tone = 'tone-neutral') {
    status.value = text
    statusTone.value = tone
    log.value.unshift({ at: stamp(), text })
}

function editorHtml() {
    return editor.value?.getHTML?.() ?? ''
}

async function onImport(event) {
    const file = event.target.files?.[0]
    if (!file) return

    busy.value = true
    const started = performance.now()

    try {
        note(`Reading ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)…`)

        const arrayBuffer = await file.arrayBuffer()
        const result = await mammoth.convertToHtml({ arrayBuffer })

        const messages = result.messages ?? []
        editor.value?.setContent?.(result.value)

        const elapsed = Math.round(performance.now() - started)
        note(
            `Imported in ${elapsed} ms · ${messages.length} conversion message(s).`,
            messages.length > 0 ? 'tone-warn' : 'tone-ok'
        )

        messages.slice(0, 8).forEach((message) => {
            log.value.push({ at: stamp(), text: `mammoth: ${message.message}` })
        })
    } catch (error) {
        note(`Import failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
        event.target.value = ''
    }
}

async function exportDocx() {
    busy.value = true
    const started = performance.now()

    try {
        const html = editorHtml()

        if (!html.trim()) {
            note('Nothing to export.', 'tone-warn')
            return
        }

        const response = await fetch('/poc/umo/docx', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            },
            body: JSON.stringify({ html, title: 'Course Syllabus' }),
        })

        if (!response.ok) {
            throw new Error(`server responded ${response.status}`)
        }

        const blob = await response.blob()
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = 'umo-export.docx'
        link.click()
        URL.revokeObjectURL(url)

        note(`DOCX generated in ${Math.round(performance.now() - started)} ms.`, 'tone-ok')
    } catch (error) {
        note(`DOCX export failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
    }
}

function exportHtml() {
    try {
        const html = editorHtml()
        const blob = new Blob([html], { type: 'text/html' })
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = 'umo-export.html'
        link.click()
        URL.revokeObjectURL(url)

        note(`HTML exported · ${html.length.toLocaleString()} characters.`, 'tone-ok')
    } catch (error) {
        note(`HTML export failed: ${error.message}`, 'tone-bad')
    }
}

function exportPdf() {
    note('Use the editor toolbar: Export → PDF. Print preview opens with the page frame.', 'tone-warn')
}

onMounted(() => {
    note('Editor mounted. Use Import .docx, then edit and export.', 'tone-ok')
})
</script>

<style>
.poc {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
}

.poc-bar {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 10px 16px;
    background: #111827;
    color: #f9fafb;
    flex-wrap: wrap;
}

.poc-brand {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}

.poc-tag {
    font-size: 11px;
    color: #9ca3af;
}

.poc-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.poc-btn {
    display: inline-flex;
    align-items: center;
    height: 32px;
    padding: 0 12px;
    border: 1px solid #374151;
    border-radius: 6px;
    background: #1f2937;
    color: #e5e7eb;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.poc-btn:hover:not(:disabled) {
    background: #374151;
}

.poc-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.poc-btn-primary {
    background: #8b1116;
    border-color: #a3181f;
}

.poc-status {
    margin-left: auto;
    font-size: 12px;
    padding: 6px 10px;
    border-radius: 999px;
    background: #1f2937;
    color: #d1d5db;
}

.tone-ok { color: #86efac; }
.tone-warn { color: #fcd34d; }
.tone-bad { color: #fca5a5; }

.poc-editor {
    flex: 1;
    min-height: 0;
    background: #e5e7eb;
}

.poc-log {
    max-height: 160px;
    overflow: auto;
    background: #0b1120;
    color: #cbd5f5;
    font-size: 12px;
    padding: 8px 16px;
    border-top: 1px solid #1f2937;
}

.poc-log-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
}

.poc-log ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.poc-log li {
    padding: 2px 0;
}

.poc-time {
    display: inline-block;
    min-width: 76px;
    color: #64748b;
}

.poc-link {
    border: 0;
    background: none;
    color: #93c5fd;
    cursor: pointer;
    font-size: 12px;
}
</style>
