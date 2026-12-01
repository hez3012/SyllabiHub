<template>
    <div class="poc">
        <header class="poc-bar">
            <div class="poc-brand">
                <span class="poc-logo" aria-hidden="true">
                    <img :src="'/brand/syllabihub-logo.png'" alt="">
                </span>
                <span class="poc-brand-text">
                    <strong>{{ workspaceMode ? 'SyllabiHub editor' : 'Umo proof of concept' }}</strong>
                    <span class="poc-tag">{{ workspaceMode ? 'Course syllabus workspace' : 'SyllabiHub · FoR Stage 5B.0' }}</span>
                </span>
            </div>

            <nav class="poc-groups" aria-label="Workspace actions">
                <div v-if="workspaceMode && !readOnly" class="poc-group">
                    <button class="poc-tool poc-tool-primary" type="button" :disabled="busy" @click="manualSave">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.save"/></svg>
                        <span>Save revision</span>
                    </button>

                    <label class="poc-tool">
                        <input type="file" accept=".docx" hidden @change="onImport">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.import"/></svg>
                        <span>Import Word</span>
                    </label>

                    <button class="poc-tool" type="button" @click="exportWorkspace('docx')">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.docx"/></svg>
                        <span>Export DOCX</span>
                    </button>

                    <button class="poc-tool" type="button" @click="exportWorkspace('pdf')">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.pdf"/></svg>
                        <span>Export PDF</span>
                    </button>
                </div>

                <div v-if="workspaceMode && readOnly" class="poc-group">
                    <span class="poc-locked">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.lock"/></svg>
                        <span>Read-only · sent to the Director</span>
                    </span>

                    <button class="poc-tool" type="button" @click="exportWorkspace('docx')">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.docx"/></svg>
                        <span>Export DOCX</span>
                    </button>

                    <button class="poc-tool" type="button" @click="exportWorkspace('pdf')">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.pdf"/></svg>
                        <span>Export PDF</span>
                    </button>
                </div>

                <div v-if="!workspaceMode" class="poc-group">
                    <button class="poc-tool" type="button" @click="newTemplate">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.new"/></svg>
                        <span>New template</span>
                    </button>

                    <label class="poc-tool poc-tool-primary">
                        <input type="file" accept=".docx" hidden @change="onImport">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.import"/></svg>
                        <span>Import Word</span>
                    </label>
                </div>

                <div v-if="!workspaceMode" class="poc-group">
                    <button class="poc-tool" type="button" :disabled="busy" @click="exportDocx">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.docx"/></svg>
                        <span>Export DOCX</span>
                    </button>

                    <button class="poc-tool" type="button" :disabled="busy" @click="exportPdf">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.pdf"/></svg>
                        <span>Export PDF</span>
                    </button>
                </div>

                <div v-if="!workspaceMode" class="poc-group">
                    <button class="poc-tool" type="button" @click="showDrafts = true">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.drafts"/></svg>
                        <span>Drafts</span>
                        <span class="poc-badge">{{ drafts.length }}</span>
                    </button>

                    <button class="poc-tool" type="button" @click="showLog = true">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.log"/></svg>
                        <span>Log</span>
                        <span class="poc-badge">{{ history.length }}</span>
                    </button>
                </div>

                <div v-if="workspaceMode" class="poc-group">
                    <button class="poc-tool" type="button" @click="showLog = true">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.log"/></svg>
                        <span>Log</span>
                        <span class="poc-badge">{{ history.length }}</span>
                    </button>
                </div>

                <div class="poc-group">
                    <button class="poc-tool" type="button" @click="showShortcuts = true">
                        <svg class="poc-icon" viewBox="0 0 24 24" aria-hidden="true"><path :d="iconPaths.help"/></svg>
                        <span>Shortcuts</span>
                    </button>
                </div>
            </nav>

            <div class="poc-status" :class="statusTone">{{ status }}</div>
        </header>

        <div class="poc-frame-head"
             :title="readOnly ? 'Institutional header' : 'Double-click to edit the header'"
             @dblclick="readOnly ? null : openHeaderEditor()">
            <span>{{ headerText }}</span>
            <span class="poc-frame-note">
                {{ readOnly ? 'header · locked' : 'header · double-click to edit · applied on export' }}
            </span>
        </div>

        <main class="poc-editor">
            <umo-editor ref="editor" v-bind="options" />

            <div v-if="selectAllActive" class="poc-select-all" role="status">
                All content selected · Ctrl+C to copy
            </div>
        </main>

        <div class="poc-frame-foot">
            <span class="poc-frame-note">footer · page numbers applied on export</span>
            <span>{{ pageLabel }}</span>
        </div>

        <!-- Toasts: bottom-right, auto-dismiss after 5 seconds -->
        <div class="poc-toasts" aria-live="polite">
            <div v-for="notice in notices" :key="notice.id" class="poc-toast" :class="notice.tone">
                <div class="poc-toast-body">
                    <div class="poc-toast-text">{{ notice.text }}</div>
                    <div class="poc-toast-time">{{ notice.at }}</div>
                </div>
                <button type="button" class="poc-toast-close" aria-label="Dismiss" @click="dismiss(notice.id)">×</button>
            </div>
        </div>

        <!-- Full log modal -->
        <div v-if="showLog" class="poc-modal-backdrop" @click.self="showLog = false" @keydown.escape.window="showLog = false">
            <div class="poc-modal" role="dialog" aria-modal="true" aria-labelledby="poc-log-title">
                <div class="poc-modal-head">
                    <h2 id="poc-log-title">Run log</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="showLog = false">×</button>
                </div>
                <div class="poc-modal-body">
                    <p v-if="history.length === 0" class="poc-muted">No entries yet.</p>
                    <ul v-else class="poc-history">
                        <li v-for="entry in history" :key="entry.id" :class="entry.tone">
                            <span class="poc-time">{{ entry.at }}</span>
                            <span>{{ entry.text }}</span>
                        </li>
                    </ul>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn" @click="history = []">Clear log</button>
                    <button type="button" class="poc-btn poc-btn-primary" @click="showLog = false">Close</button>
                </div>
            </div>
        </div>

        <!-- Import confirmation (workspace mode) -->
        <div v-if="showImportConfirm" class="poc-modal-backdrop" @click.self="cancelImport" @keydown.escape.window="cancelImport">
            <div class="poc-modal" role="dialog" aria-modal="true">
                <div class="poc-modal-head">
                    <h2>Import this Word file?</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="cancelImport">×</button>
                </div>
                <div class="poc-modal-body">
                    <p style="margin: 0 0 8px; font-size: 13px;">
                        <strong>{{ pendingImportName }}</strong>
                    </p>
                    <p class="poc-muted" style="margin: 0;">
                        The current editor content is replaced and a new revision is created from the
                        imported file. Colours, images and page breaks are not carried across — the
                        structure and text are.
                    </p>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn" @click="cancelImport">Cancel</button>
                    <button type="button" class="poc-btn poc-btn-primary" @click="runImport">Import and save revision</button>
                </div>
            </div>
        </div>

        <!-- Import report -->
        <div v-if="showImportReport" class="poc-modal-backdrop" @click.self="showImportReport = false" @keydown.escape.window="showImportReport = false">
            <div class="poc-modal" role="dialog" aria-modal="true">
                <div class="poc-modal-head">
                    <h2>Import finished</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="showImportReport = false">×</button>
                </div>
                <div class="poc-modal-body">
                    <p style="margin: 0 0 10px; font-size: 13px;">
                        A revision was created from the imported file. Review the content before sending
                        it to FRRS.
                    </p>

                    <p v-if="importReport.length === 0" class="poc-muted" style="margin: 0;">
                        No conversion warnings.
                    </p>

                    <ul v-else class="poc-history">
                        <li v-for="(message, index) in importReport" :key="index" class="tone-warn">
                            <span class="poc-time">{{ index + 1 }}</span>
                            <span>{{ message }}</span>
                        </li>
                    </ul>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn poc-btn-primary" @click="showImportReport = false">Review content</button>
                </div>
            </div>
        </div>

        <!-- Workspace drafts modal -->
        <div v-if="showDrafts" class="poc-modal-backdrop" @click.self="showDrafts = false" @keydown.escape.window="closeDrafts">
            <div class="poc-modal" role="dialog" aria-modal="true" aria-labelledby="poc-drafts-title">
                <div class="poc-modal-head">
                    <h2 id="poc-drafts-title">Workspace drafts</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="showDrafts = false">×</button>
                </div>
                <div class="poc-modal-body">
                    <p v-if="drafts.length === 0" class="poc-muted">
                        No saved snapshots yet. Press <kbd>Ctrl+S</kbd> or wait for autosave.
                    </p>
                    <ul v-else class="poc-drafts">
                        <li v-for="draft in drafts" :key="draft.id">
                            <div class="poc-draft-main">
                                <strong>{{ draft.at }}</strong>
                                <span class="poc-muted">
                                    {{ draft.reason === 'auto' ? 'Autosave' : 'Manual save' }} ·
                                    {{ (draft.size / 1000).toFixed(1) }}k characters
                                </span>
                            </div>
                            <div class="poc-draft-actions">
                                <button type="button" class="poc-btn" @click="confirmAction = { type: 'restore', draft }">Restore</button>
                                <button type="button" class="poc-btn poc-btn-danger" @click="confirmAction = { type: 'delete', draft }">Delete</button>
                            </div>
                        </li>
                    </ul>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn" @click="saveSnapshot('manual')">Save snapshot now</button>
                    <button type="button" class="poc-btn poc-btn-primary" @click="showDrafts = false">Close</button>
                </div>
            </div>
        </div>

        <!-- Snapshot confirmation modal -->
        <div v-if="confirmAction" class="poc-modal-backdrop" @click.self="confirmAction = null" @keydown.escape.window="confirmAction = null">
            <div class="poc-modal" role="dialog" aria-modal="true" aria-labelledby="poc-confirm-title">
                <div class="poc-modal-head">
                    <h2 id="poc-confirm-title">
                        {{ confirmAction.type === 'delete' ? 'Delete this snapshot?' : 'Restore this snapshot?' }}
                    </h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="confirmAction = null">×</button>
                </div>
                <div class="poc-modal-body">
                    <p style="margin: 0 0 8px; font-size: 13px; color: #111827;">
                        <strong>{{ confirmAction.draft.at }}</strong>
                        <span class="poc-muted">
                            · {{ confirmAction.draft.reason === 'auto' ? 'Autosave' : 'Manual save' }}
                            · {{ (confirmAction.draft.size / 1000).toFixed(1) }}k characters
                        </span>
                    </p>

                    <p v-if="confirmAction.type === 'delete'" class="poc-muted" style="margin: 0;">
                        This snapshot will be removed from workspace drafts. This cannot be undone.
                    </p>
                    <p v-else class="poc-muted" style="margin: 0;">
                        The editor will load this snapshot. Anything you changed since the last save
                        will be replaced.
                    </p>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn" @click="confirmAction = null">Cancel</button>
                    <button
                        type="button"
                        class="poc-btn"
                        :class="confirmAction.type === 'delete' ? 'poc-btn-danger' : 'poc-btn-primary'"
                        @click="runConfirmed"
                    >
                        {{ confirmAction.type === 'delete' ? 'Delete snapshot' : 'Restore snapshot' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Header editor modal -->
        <div v-if="showHeaderEditor" class="poc-modal-backdrop" @click.self="showHeaderEditor = false" @keydown.escape.window="showHeaderEditor = false">
            <div class="poc-modal" role="dialog" aria-modal="true" aria-labelledby="poc-header-title">
                <div class="poc-modal-head">
                    <h2 id="poc-header-title">Edit header</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="showHeaderEditor = false">×</button>
                </div>
                <div class="poc-modal-body">
                    <label class="poc-field">
                        <span>Header text</span>
                        <input v-model="headerDraft" type="text" maxlength="120" class="poc-input" @keyup.enter="saveHeader">
                    </label>
                    <p class="poc-muted" style="margin-top: 10px;">
                        Calibri 14 is applied on export. The header repeats on every page.
                    </p>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn" @click="showHeaderEditor = false">Cancel</button>
                    <button type="button" class="poc-btn poc-btn-primary" @click="saveHeader">Save header</button>
                </div>
            </div>
        </div>

        <!-- Shortcuts modal -->
        <div v-if="showShortcuts" class="poc-modal-backdrop" @click.self="showShortcuts = false" @keydown.escape.window="showShortcuts = false">
            <div class="poc-modal" role="dialog" aria-modal="true" aria-labelledby="poc-shortcuts-title">
                <div class="poc-modal-head">
                    <h2 id="poc-shortcuts-title">Keyboard shortcuts</h2>
                    <button type="button" class="poc-modal-close" aria-label="Close" @click="showShortcuts = false">×</button>
                </div>
                <div class="poc-modal-body">
                    <table class="poc-shortcuts">
                        <tbody>
                            <tr v-for="row in shortcuts" :key="row.keys">
                                <td><kbd>{{ row.keys }}</kbd></td>
                                <td>{{ row.action }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="poc-muted" style="margin-top: 12px;">
                        Items marked “editor” are provided by Umo itself. The rest are handled by
                        SyllabiHub and will be wired to real save and export actions in Phase 5B.3.
                    </p>
                </div>
                <div class="poc-modal-foot">
                    <button type="button" class="poc-btn poc-btn-primary" @click="showShortcuts = false">Close</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { UmoEditor } from '@umoteam/editor'
import mammoth from 'mammoth/mammoth.browser.js'
import { loadSkeleton } from './preset.js'

const editor = ref(null)
const busy = ref(false)
const status = ref('Ready. Import a .docx to begin.')
const statusTone = ref('tone-neutral')

const notices = ref([])
const history = ref([])
const showLog = ref(false)
const showShortcuts = ref(false)
const showDrafts = ref(false)

const DRAFT_KEY = 'syllabihub-poc-drafts'
const drafts = ref(loadDrafts())
const lastSavedHtml = ref('')
const confirmAction = ref(null)

const headerText = ref('PUP-TAGUIG · COURSE SYLLABUS')
const headerDraft = ref(headerText.value)
const showHeaderEditor = ref(false)
const selectAllActive = ref(false)

const showImportConfirm = ref(false)
const showImportReport = ref(false)
const pendingImportFile = ref(null)
const pendingImportName = ref('')
const importReport = ref([])

const currentPage = ref(1)
const totalPages = ref(1)

const pageLabel = computed(() => `Page ${currentPage.value} of ${totalPages.value}`)

let sequence = 0

const csrfToken = (() => {
    const match = window.location.hash.match(/csrf=([^&]+)/)
    return match ? decodeURIComponent(match[1]) : ''
})()

// Workspace mode: the same editor bundle is embedded inside a real workspace.
const hash = new URLSearchParams(window.location.hash.slice(1))
const workspaceMode = hash.has('workspace')
// A submitted syllabus is locked: the same editor is shown, but read-only.
const readOnly = hash.has('readonly')
const workspaceContentUrl = hash.get('content')
const workspaceDraftUrl = hash.get('draft')
const workspaceRevisionUrl = hash.get('revision')
const workspaceDocxUrl = hash.get('docx')
const workspacePdfUrl = hash.get('pdf')

const iconPaths = {
    new: 'M12 5v14M5 12h14',
    save: 'M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2zM7 3v5h8M7 21v-7h10v7',
    import: 'M12 3v12M7 10l5 5 5-5M4 21h16',
    docx: 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5',
    pdf: 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M9 15h6M9 18h4',
    drafts: 'M4 7a8 8 0 1 1 8 8H4l3-3',
    log: 'M4 6h16M4 12h16M4 18h10',
    help: 'M12 17h.01M9.1 9a3 3 0 1 1 5.8 1c0 2-3 2.5-3 4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z',
    lock: 'M7 11V7a5 5 0 0 1 10 0v4M6 11h12a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z',
}

const shortcuts = [
    { keys: 'Ctrl + S', action: 'Save a snapshot into workspace drafts' },
    { keys: 'Ctrl + Shift + S', action: 'Export DOCX' },
    { keys: 'Ctrl + Shift + P', action: 'Export PDF' },
    { keys: 'Ctrl + Shift + D', action: 'Open workspace drafts' },
    { keys: 'Ctrl + P', action: 'Print / save as PDF (editor)' },
    { keys: 'Ctrl + B', action: 'Bold (editor)' },
    { keys: 'Ctrl + I', action: 'Italic (editor)' },
    { keys: 'Ctrl + U', action: 'Underline (editor)' },
    { keys: 'Ctrl + Z', action: 'Undo (editor)' },
    { keys: 'Ctrl + Y', action: 'Redo (editor)' },
    { keys: 'Ctrl + Shift + Z', action: 'Redo (editor)' },
    { keys: 'Ctrl + C / V / X', action: 'Copy, paste, cut (editor)' },
    { keys: 'Ctrl + Shift + V', action: 'Paste without formatting (editor)' },
    { keys: 'Ctrl + A', action: 'Select all (editor)' },
    { keys: 'Ctrl + F', action: 'Find (editor)' },
    { keys: 'Ctrl + K', action: 'Insert link (editor)' },
    { keys: 'Ctrl + Enter', action: 'Insert page break (editor)' },
    { keys: 'Ctrl + 1…6', action: 'Heading levels (editor)' },
    { keys: 'Ctrl + Shift + 7', action: 'Numbered list (editor)' },
    { keys: 'Ctrl + Shift + 8', action: 'Bulleted list (editor)' },
    { keys: 'Ctrl + ?', action: 'This shortcut list' },
]

const options = ref({
    editorKey: 'syllabihub-poc',
    locale: 'en-US',
    height: '100%',
    theme: 'light',
    readonly: readOnly,
    page: {
        layouts: ['page'],
        defaultOrientation: 'landscape',
        defaultMargin: { left: 1.5, right: 1.5, top: 1.5, bottom: 1.5 },
    },
    toolbar: {
        defaultMode: 'ribbon',
        menus: ['base', 'insert', 'table', 'tools', 'page', 'view', 'export'],
    },
    // The editor asks for a save handler when Ctrl+S is pressed. Umo rejects a
    // handler that is not async, so this must stay `async` and return a message.
    onSave: async () => {
        await manualSave()

        return 'Revision saved.'
    },
    document: {
        title: 'Course Syllabus',
        content: '<p></p>',
    },
})

const stamp = () => new Date().toLocaleTimeString()

function note(text, tone = 'tone-neutral') {
    const entry = { id: ++sequence, at: stamp(), text, tone }

    history.value.unshift(entry)
    if (history.value.length > 300) {
        history.value.pop()
    }

    notices.value.unshift(entry)
    if (notices.value.length > 4) {
        notices.value.pop()
    }

    window.setTimeout(() => dismiss(entry.id), 5000)

    status.value = text
    statusTone.value = tone
}

function dismiss(id) {
    notices.value = notices.value.filter((notice) => notice.id !== id)
}

function loadDrafts() {
    try {
        const raw = window.localStorage.getItem(DRAFT_KEY)
        return raw ? JSON.parse(raw) : []
    } catch {
        return []
    }
}

function persistDrafts() {
    try {
        window.localStorage.setItem(DRAFT_KEY, JSON.stringify(drafts.value))
    } catch {
        note('Storage is unavailable, so the snapshot was not kept.', 'tone-warn')
    }
}

function saveSnapshot(reason = 'manual', silent = false) {
    const html = editorHtml()

    if (!html.trim()) {
        if (!silent) {
            note('Nothing to save yet.', 'tone-warn')
        }

        return
    }

    const entry = {
        id: reason === 'auto' ? 'autosave-current' : Date.now(),
        at: new Date().toLocaleString(),
        reason,
        size: html.length,
        header: headerText.value,
        html,
    }

    if (reason === 'auto') {
        // One rolling autosave entry, replaced in place, so a 3-second cadence
        // does not flood the drafts list.
        const existing = drafts.value.findIndex((draft) => draft.id === 'autosave-current')

        if (existing >= 0) {
            drafts.value.splice(existing, 1, entry)
        } else {
            drafts.value.unshift(entry)
        }
    } else {
        drafts.value = drafts.value.filter((draft) => draft.id !== 'autosave-current')
        drafts.value.unshift(entry)

        if (drafts.value.length > 20) {
            drafts.value.pop()
        }
    }

    persistDrafts()
    lastSavedHtml.value = html

    if (silent) {
        status.value = `Autosaved · ${(html.length / 1000).toFixed(1)}k characters`
        statusTone.value = 'tone-ok'

        return
    }

    note(
        reason === 'auto'
            ? `Autosaved to workspace drafts (${(html.length / 1000).toFixed(1)}k characters).`
            : `Snapshot saved to workspace drafts · ${(html.length / 1000).toFixed(1)}k characters.`,
        'tone-ok'
    )
}

function restoreDraft(draft) {
    editor.value?.setContent?.(draft.html)

    if (draft.header) {
        headerText.value = draft.header
        headerDraft.value = draft.header
    }

    lastSavedHtml.value = draft.html
    showDrafts.value = false
    note(`Restored the snapshot from ${draft.at}.`, 'tone-ok')
    window.setTimeout(updatePageInfo, 300)
}

function deleteDraft(id) {
    drafts.value = drafts.value.filter((draft) => draft.id !== id)
    persistDrafts()
    note('Snapshot deleted.', 'tone-warn')
}

function runConfirmed() {
    const action = confirmAction.value

    if (!action) {
        return
    }

    if (action.type === 'delete') {
        deleteDraft(action.draft.id)
    } else {
        restoreDraft(action.draft)
    }

    confirmAction.value = null
}

function closeDrafts() {
    if (!confirmAction.value) {
        showDrafts.value = false
    }
}

function autosaveTick() {
    if (workspaceMode) {
        autosaveDraft()

        return
    }

    const html = editorHtml()

    if (html.trim() === '' || html === lastSavedHtml.value) {
        return
    }

    saveSnapshot('auto', true)
}

async function loadWorkspace() {
    if (!workspaceMode || !workspaceContentUrl) {
        return
    }

    try {
        const response = await fetch(workspaceContentUrl, { headers: { Accept: 'application/json' } })

        if (!response.ok) {
            throw new Error(`status ${response.status}`)
        }

        const data = await response.json()

        editor.value?.setContent?.(data.content)
        lastSavedHtml.value = data.content

        if (data.header) {
            headerText.value = data.header
            headerDraft.value = data.header
        }

        note(`Loaded “${data.workspace.title}”.`, 'tone-ok')
        window.setTimeout(updatePageInfo, 400)
    } catch (error) {
        note(`Could not load the workspace: ${error.message}`, 'tone-bad')
    }
}

async function autosaveDraft() {
    if (!workspaceMode || !workspaceDraftUrl || busy.value) {
        return
    }

    const html = editorHtml()

    if (html.trim() === '' || html === lastSavedHtml.value) {
        return
    }

    busy.value = true

    try {
        const response = await fetch(workspaceDraftUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({ content: html, _token: csrfToken }),
        })

        if (!response.ok) {
            throw new Error(`status ${response.status}`)
        }

        lastSavedHtml.value = html
        status.value = `Saved ${new Date().toLocaleTimeString()}`
        statusTone.value = 'tone-ok'
    } catch (error) {
        note(`Autosave failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
    }
}

async function manualSave() {
    if (!workspaceMode || !workspaceRevisionUrl) {
        saveSnapshot('manual')

        return
    }

    const html = editorHtml()

    if (!html.trim()) {
        note('Nothing to save yet.', 'tone-warn')

        return
    }

    busy.value = true

    try {
        const response = await fetch(workspaceRevisionUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({ content: html, note: 'Manual save', _token: csrfToken }),
        })

        if (!response.ok) {
            throw new Error(`status ${response.status}`)
        }

        const data = await response.json()

        lastSavedHtml.value = html
        note(
            data.created ? `Revision v${data.revision} saved.` : 'Nothing changed since the last revision.',
            'tone-ok',
        )
        window.parent?.postMessage({ type: 'workspace-saved' }, '*')
    } catch (error) {
        note(`Save failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
    }
}

function editorHtml() {
    return editor.value?.getHTML?.() ?? ''
}

function findScroller() {
    const candidates = Array.from(document.querySelectorAll('.poc-editor *'))
        .filter((el) => el.scrollHeight > el.clientHeight + 40)

    if (candidates.length === 0) {
        return document.scrollingElement
    }

    return candidates.reduce((best, el) =>
        el.scrollHeight - el.clientHeight > best.scrollHeight - best.clientHeight ? el : best
    )
}

/**
 * The editor canvas is a single scroll surface, so the page count is an
 * approximation computed from the scrollable height.
 */
function updatePageInfo() {
    const el = findScroller()

    if (!el || el.clientHeight === 0) {
        return
    }

    totalPages.value = Math.max(1, Math.ceil(el.scrollHeight / el.clientHeight))
    currentPage.value = Math.min(
        totalPages.value,
        Math.max(1, Math.floor(el.scrollTop / el.clientHeight) + 1)
    )
}

function newTemplate() {
    loadSkeleton(editor.value)
    showHeaderEditor.value = false
    note('PUP syllabus template loaded with outlines and institutional content.', 'tone-ok')
    window.setTimeout(updatePageInfo, 400)
}

function openHeaderEditor() {
    headerDraft.value = headerText.value
    showHeaderEditor.value = true
}

function saveHeader() {
    headerText.value = headerDraft.value.trim() || 'PUP-TAGUIG · COURSE SYLLABUS'
    showHeaderEditor.value = false
    note(`Header set to “${headerText.value}”.`, 'tone-ok')
}

async function onImport(event) {
    const file = event.target.files?.[0]
    if (!file) return

    if (workspaceMode) {
        if (file.size > 26_214_400) {
            note('That file is larger than 25 MB; importing it would freeze the editor.', 'tone-bad')
            event.target.value = ''

            return
        }

        pendingImportFile.value = file
        pendingImportName.value = file.name
        showImportConfirm.value = true
        event.target.value = ''

        return
    }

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

        messages.slice(0, 10).forEach((message) => {
            note(`mammoth: ${message.message}`, 'tone-warn')
        })
    } catch (error) {
        note(`Import failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
        event.target.value = ''
    }
}

function cancelImport() {
    showImportConfirm.value = false
    pendingImportFile.value = null
    pendingImportName.value = ''
}

async function runImport() {
    const file = pendingImportFile.value

    if (!file) {
        return
    }

    showImportConfirm.value = false
    busy.value = true

    try {
        const arrayBuffer = await file.arrayBuffer()
        const result = await mammoth.convertToHtml({ arrayBuffer })

        editor.value?.setContent?.(result.value)
        importReport.value = (result.messages ?? []).map((message) => message.message).slice(0, 20)

        await saveImportedRevision(file.name)

        showImportReport.value = true
        note(`Imported “${file.name}”.`, 'tone-ok')
        window.setTimeout(updatePageInfo, 400)
    } catch (error) {
        note(`Import failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
        pendingImportFile.value = null
        pendingImportName.value = ''
    }
}

async function saveImportedRevision(fileName) {
    const html = editorHtml()

    if (!html.trim() || !workspaceRevisionUrl) {
        return
    }

    const response = await fetch(workspaceRevisionUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
        },
        body: JSON.stringify({
            content: html,
            note: `Imported from ${fileName}`,
            _token: csrfToken,
        }),
    })

    if (!response.ok) {
        throw new Error(`status ${response.status}`)
    }

    lastSavedHtml.value = html
    window.parent?.postMessage({ type: 'workspace-saved' }, '*')
}

function exportWorkspace(kind) {
    const url = kind === 'docx' ? workspaceDocxUrl : workspacePdfUrl

    if (!url) {
        note(`No ${kind.toUpperCase()} export is configured.`, 'tone-warn')

        return
    }

    note(`Preparing the ${kind.toUpperCase()} reference copy…`, 'tone-warn')
    window.open(url, '_blank', 'noopener')
}

async function download(kind) {
    busy.value = true
    const started = performance.now()

    try {
        const html = editorHtml()

        if (!html.trim()) {
            note('Nothing to export.', 'tone-warn')
            return
        }

        const response = await fetch(`/poc/umo/${kind}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: kind === 'pdf' ? 'application/pdf' : 'application/octet-stream',
            },
            body: JSON.stringify({
                html,
                title: 'Course Syllabus',
                header: headerText.value,
                _token: csrfToken,
            }),
        })

        if (!response.ok) {
            const detail = await response.text()
            throw new Error(`server responded ${response.status} · ${detail.slice(0, 200)}`)
        }

        const blob = await response.blob()

        if (blob.size < 800) {
            throw new Error('the response was not a document')
        }

        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = `umo-export.${kind}`
        link.click()
        URL.revokeObjectURL(url)

        note(
            `${kind.toUpperCase()} generated in ${Math.round(performance.now() - started)} ms · ${(blob.size / 1024).toFixed(0)} KB.`,
            'tone-ok'
        )
    } catch (error) {
        note(`${kind.toUpperCase()} export failed: ${error.message}`, 'tone-bad')
    } finally {
        busy.value = false
    }
}

const exportDocx = () => download('docx')
const exportPdf = () => download('pdf')

function onKeydown(event) {
    const mod = event.ctrlKey || event.metaKey
    if (!mod) return

    const key = event.key.toLowerCase()

    if (key === 'a') {
        selectAllActive.value = true
        window.setTimeout(() => {
            selectAllActive.value = false
        }, 2200)
    }

    if (key === 's' && event.shiftKey) {
        event.preventDefault()
        exportDocx()
        return
    }

    if (key === 'p' && event.shiftKey) {
        event.preventDefault()
        exportPdf()
        return
    }

    if (key === 's') {
        event.preventDefault()

        if (workspaceMode) {
            if (readOnly) {
                note('This syllabus was sent to the Director and is read-only.', 'tone-warn')
            } else {
                manualSave()
            }
        } else {
            saveSnapshot('manual')
        }

        return
    }

    if (key === '?') {
        event.preventDefault()
        showShortcuts.value = true
        return
    }

    if (key === 'l' && event.shiftKey) {
        event.preventDefault()
        showLog.value = true
        return
    }

    if (key === 'd' && event.shiftKey) {
        event.preventDefault()
        showDrafts.value = true
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown, { capture: true })
    window.addEventListener('scroll', updatePageInfo, true)
    window.addEventListener('message', onParentMessage)
    window.setInterval(updatePageInfo, 1500)

    if (!readOnly) {
        window.setInterval(autosaveTick, 3000)
    }

    if (workspaceMode) {
        loadWorkspace()
    } else {
        note('Editor mounted. Ctrl+S saves a snapshot, Ctrl+? lists shortcuts.', 'tone-ok')
    }
})

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown, { capture: true })
    window.removeEventListener('scroll', updatePageInfo, true)
    window.removeEventListener('message', onParentMessage)
})

function onParentMessage(event) {
    if (event.data?.type === 'workspace-save') {
        manualSave()
    }
}
</script>

<style>
html, body { height: 100%; }

* {
    scrollbar-width: thin;
    scrollbar-color: #9ca3af #e5e7eb;
}

*::-webkit-scrollbar { width: 11px; height: 11px; }
*::-webkit-scrollbar-track { background: #e5e7eb; }
*::-webkit-scrollbar-thumb { background: #9ca3af; border-radius: 8px; border: 2px solid #e5e7eb; }
*::-webkit-scrollbar-thumb:hover { background: #6b7280; }

.poc { display: flex; flex-direction: column; height: 100%; min-height: 0; font-family: "Inter", "Segoe UI", system-ui, sans-serif; }

@font-face {
    font-family: "Inter";
    font-style: normal;
    font-weight: 400;
    font-display: swap;
    src: url("/fonts/inter-400.woff2") format("woff2");
}

@font-face {
    font-family: "Inter";
    font-style: normal;
    font-weight: 500;
    font-display: swap;
    src: url("/fonts/inter-500.woff2") format("woff2");
}

@font-face {
    font-family: "Inter";
    font-style: normal;
    font-weight: 600;
    font-display: swap;
    src: url("/fonts/inter-600.woff2") format("woff2");
}

@font-face {
    font-family: "Plus Jakarta Sans";
    font-style: normal;
    font-weight: 700;
    font-display: swap;
    src: url("/fonts/plus-jakarta-sans-700.woff2") format("woff2");
}

.poc-bar {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 9px 14px;
    background: #ffffff;
    color: #3d3033;
    border-bottom: 1px solid #eddfe1;
    flex-wrap: wrap;
}

.poc-brand { display: flex; align-items: center; gap: 10px; line-height: 1.2; }

.poc-brand-text { display: flex; flex-direction: column; }

.poc-brand strong {
    font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: -0.02em;
    color: #1b1315;
}

.poc-logo {
    display: inline-flex;
    width: 32px;
    height: 32px;
    border-radius: 9px;
    overflow: hidden;
    flex: none;
    background: linear-gradient(160deg, #66000e, #3a0006);
    box-shadow: 0 6px 14px rgba(74, 6, 12, 0.28);
}

.poc-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scale(1.4);
    mix-blend-mode: screen;
}

.poc-tag { font-size: 11px; color: #9a8a8d; }

/* Umo ribbon chrome — brand type, warm borders and a calm active tab. */
.poc .umo-editor-container {
    font-family: "Inter", "Segoe UI", system-ui, sans-serif;
    background: #f4f1f2;
}

.poc .umo-toolbar {
    background: #ffffff;
    border-bottom: 1px solid #eddfe1;
}

.poc .umo-ribbon-tabs {
    gap: 2px;
    padding: 5px 10px;
}

.poc .umo-ribbon-tabs-item {
    padding: 6px 12px;
    border-radius: 8px;
    font-family: "Inter", "Segoe UI", system-ui, sans-serif;
    font-size: 12.5px;
    font-weight: 500;
    color: #6b5a5e;
    transition: background-color 140ms ease, color 140ms ease;
}

.poc .umo-ribbon-tabs-item:hover {
    background: #fdf4f5;
    color: #8a0e16;
}

.poc .umo-ribbon-tabs-item.active {
    background: #fdf4f5;
    color: #8a0e16;
    font-weight: 600;
}

.poc-groups {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.poc-group {
    display: flex;
    align-items: center;
    gap: 6px;
}

.poc-group + .poc-group {
    padding-left: 16px;
    border-left: 1px solid #f0e2e4;
}

.poc-locked {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 32px;
    padding: 0 12px;
    border-radius: 8px;
    background: rgba(251, 191, 36, 0.16);
    border: 1px solid rgba(251, 191, 36, 0.45);
    color: #fcd34d;
    font-size: 12px;
    font-weight: 600;
}

.poc-tool {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 34px;
    padding: 0 12px;
    border: 1px solid transparent;
    border-radius: 9px;
    background: transparent;
    color: #6b5a5e;
    font-family: "Inter", "Segoe UI", system-ui, sans-serif;
    font-size: 12.5px;
    font-weight: 500;
    white-space: nowrap;
    cursor: pointer;
    transition: background 140ms ease, color 140ms ease, border-color 140ms ease;
}

.poc-tool:hover:not(:disabled) {
    background: #fdf4f5;
    border-color: #f6c2c6;
    color: #8a0e16;
}

.poc-tool:focus-visible {
    outline: none;
    box-shadow: 0 0 0 3px rgba(138, 14, 22, 0.22);
}

.poc-tool:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.poc-tool-primary {
    background: #8a0e16;
    border-color: #8a0e16;
    color: #ffffff;
    font-weight: 600;
}

.poc-tool-primary:hover:not(:disabled) {
    background: #66000e;
    border-color: #66000e;
    color: #ffffff;
}

.poc-icon {
    width: 16px;
    height: 16px;
    flex: none;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.poc-badge {
    display: inline-grid;
    place-items: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    font-size: 10px;
    font-weight: 700;
}

.poc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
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

.poc-btn:hover:not(:disabled) { background: #374151; }
.poc-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.poc-btn-primary { background: #8b1116; border-color: #a3181f; }

.poc-btn kbd,
.poc-shortcuts kbd {
    font-family: "Cascadia Code", Consolas, monospace;
    font-size: 10px;
    padding: 1px 5px;
    border: 1px solid #4b5563;
    border-radius: 4px;
    background: #111827;
    color: #d1d5db;
}

.poc-shortcuts kbd {
    border-color: #d1d5db;
    background: #f3f4f6;
    color: #111827;
    white-space: nowrap;
}

.poc-count {
    display: inline-grid;
    place-items: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #374151;
    font-size: 10px;
}

.poc-status {
    margin-left: auto;
    font-size: 12px;
    padding: 6px 11px;
    border-radius: 999px;
    border: 1px solid #eddfe1;
    background: #fbf6f6;
    color: #6b5a5e;
    max-width: 40%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.tone-ok { color: #86efac; }
.tone-warn { color: #fcd34d; }
.tone-bad { color: #fca5a5; }

.poc-frame-head,
.poc-frame-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 18px;
    background: #f9fafb;
    border-bottom: 1px solid #d1d5db;
    font-size: 11px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #374151;
}

.poc-frame-foot {
    border-bottom: 0;
    border-top: 1px solid #d1d5db;
    text-transform: none;
    letter-spacing: 0;
}

.poc-frame-note {
    font-size: 10px;
    letter-spacing: 0;
    text-transform: none;
    color: #9ca3af;
}

.poc-editor { position: relative; flex: 1; min-height: 0; background: #e5e7eb; }

/* Umo hides the selection highlight for node-range selections (Ctrl+A). */
.poc-editor .umo-editor ::selection,
.poc-editor .umo-editor *::selection,
.poc-editor .ProseMirror-noderangeselection *::selection {
    background: rgba(37, 99, 235, 0.35) !important;
    color: inherit !important;
}

.poc-select-all {
    position: absolute;
    top: 12px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 20;
    padding: 6px 12px;
    border-radius: 999px;
    background: #111827;
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.02em;
    box-shadow: 0 6px 18px rgba(16, 24, 40, 0.25);
    pointer-events: none;
}

.poc-scroll-help {
    position: absolute;
    right: 18px;
    bottom: 18px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    z-index: 30;
}

.poc-scroll-help button {
    width: 34px;
    height: 34px;
    border: 1px solid #9ca3af;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.95);
    color: #111827;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(16, 24, 40, 0.18);
}

.poc-scroll-help button:hover { background: #fff; border-color: #6b7280; }

/* Toasts: bottom-right, one row each, auto-dismiss after 5s */
.poc-toasts {
    position: fixed;
    right: 18px;
    bottom: 54px;
    z-index: 60;
    display: flex;
    flex-direction: column-reverse;
    gap: 8px;
    width: min(380px, calc(100vw - 32px));
    pointer-events: none;
}

.poc-toast {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px 12px 13px 14px;
    border-radius: 14px;
    border: 1px solid #eddfe1;
    background: #ffffff;
    box-shadow: 0 18px 40px rgba(74, 6, 12, 0.14);
    pointer-events: auto;
    overflow: hidden;
    animation: poc-slide 200ms ease;
    font-family: "Inter", "Segoe UI", system-ui, sans-serif;
}

.poc-toast::before {
    content: "";
    width: 8px;
    height: 8px;
    margin-top: 6px;
    border-radius: 50%;
    flex: none;
    background: #6b5a5e;
    box-shadow: 0 0 0 4px #f4eced;
}

.poc-toast.tone-ok { border-color: #d5ecdf; }
.poc-toast.tone-ok::before { background: #16794a; box-shadow: 0 0 0 4px #e8f6ee; }

.poc-toast.tone-warn { border-color: #f3dfba; }
.poc-toast.tone-warn::before { background: #a85f0b; box-shadow: 0 0 0 4px #fdf3e3; }

.poc-toast.tone-bad { border-color: #f5cfcb; }
.poc-toast.tone-bad::before { background: #b42318; box-shadow: 0 0 0 4px #fdeceb; }

.poc-toast-body { flex: 1; min-width: 0; }
.poc-toast-text { font-size: 12.5px; line-height: 1.5; color: #1b1315; overflow-wrap: anywhere; }
.poc-toast-time { font-size: 10.5px; color: #9a8a8d; margin-top: 3px; }

.poc-toast-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    flex: none;
    border: 1px solid transparent;
    border-radius: 7px;
    background: transparent;
    color: #9a8a8d;
    font-size: 15px;
    line-height: 1;
    cursor: pointer;
    padding: 0;
}

.poc-toast-close:hover { background: #fbf6f6; border-color: #eddfe1; color: #8a0e16; }

@keyframes poc-slide {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Modals */
.poc-modal-backdrop {
    position: fixed;
    inset: 0;
    background-color: rgba(38, 4, 8, 0.44);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 80;
}

.poc-modal {
    width: 100%;
    max-width: 640px;
    max-height: 80vh;
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #eddfe1;
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(74, 6, 12, 0.3);
    overflow: hidden;
    font-family: "Inter", "Segoe UI", system-ui, sans-serif;
    animation: poc-modal-in 220ms ease-out both;
}

.poc-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 17px 20px;
    border-bottom: 1px solid #eddfe1;
}

.poc-modal-head h2 {
    margin: 0;
    font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif;
    font-size: 17px;
    font-weight: 700;
    letter-spacing: -0.02em;
    color: #1b1315;
}

.poc-modal-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border: 1px solid #eddfe1;
    border-radius: 8px;
    background: #fff;
    font-size: 16px;
    color: #6b5a5e;
    cursor: pointer;
}

.poc-modal-close:hover { background: #fdf4f5; border-color: #f6c2c6; color: #8a0e16; }

.poc-modal-body { padding: 18px 20px; overflow-y: auto; color: #3d3033; font-size: 13px; }

.poc-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 13px 20px;
    border-top: 1px solid #eddfe1;
    background: #fbf6f6;
}

@keyframes poc-modal-in {
    from { opacity: 0; transform: translateY(10px) scale(0.985); }
    to { opacity: 1; transform: none; }
}

.poc-history { margin: 0; padding: 0; list-style: none; font-size: 12px; }
.poc-history li { display: flex; gap: 10px; padding: 6px 0; border-bottom: 1px solid #f4eced; }
.poc-history li.tone-warn { color: #8a4c08; }
.poc-history li.tone-bad { color: #9e1f16; }
.poc-history li.tone-ok { color: #16794a; }

.poc-time { min-width: 76px; color: #9a8a8d; }

.poc-shortcuts { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.poc-shortcuts td { padding: 7px 4px; border-bottom: 1px solid #f4eced; vertical-align: top; }
.poc-shortcuts td:first-child { width: 170px; }

.poc-muted { color: #6b7280; font-size: 12px; }

/* Approved typography (DEC-161): Verdana 11 body, Tahoma outlines and title. */
.poc-editor .umo-editor .ProseMirror {
    font-size: 11pt;
}

.poc-editor .umo-editor .ProseMirror,
.poc-editor .umo-editor .ProseMirror * {
    font-family: Verdana, "DejaVu Sans", sans-serif !important;
}

.poc-editor .umo-editor .ProseMirror h1,
.poc-editor .umo-editor .ProseMirror h1 *,
.poc-editor .umo-editor .ProseMirror h2,
.poc-editor .umo-editor .ProseMirror h2 *,
.poc-editor .umo-editor .ProseMirror h3,
.poc-editor .umo-editor .ProseMirror h3 * {
    font-family: Tahoma, sans-serif !important;
}

.poc-field { display: flex; flex-direction: column; gap: 4px; font-size: 12px; color: #374151; }

.poc-input {
    height: 34px;
    padding: 0 10px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 13px;
    color: #111827;
}

.poc-input:focus {
    outline: none;
    border-color: #8b1116;
    box-shadow: 0 0 0 3px rgba(139, 17, 22, 0.18);
}

.poc-btn-danger {
    border-color: #f0c6c1;
    color: #b42318;
    background: #fffafa;
}

.poc-btn-danger:hover {
    background: #fdeceb;
    border-color: #b42318;
}

.poc-drafts { margin: 0; padding: 0; list-style: none; }

.poc-drafts li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid #f3f4f6;
}

.poc-draft-main { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.poc-draft-main strong { font-size: 13px; color: #111827; }
.poc-draft-main .poc-muted { font-size: 11px; }
.poc-draft-actions { display: flex; gap: 6px; flex: none; }
</style>
