import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import {
    createIcons,
    Search,
    Menu,
    X,
    ChevronDown,
    ChevronRight,
    ChevronLeft,
    Check,
    CircleAlert,
    Info,
    TriangleAlert,
    FileText,
    LayoutDashboard,
    Users,
    Settings,
    Shield,
    BookOpen,
    Upload,
    Download,
    Eye,
    Trash2,
    Plus,
    ArrowLeft,
    ArrowRight,
    ExternalLink,
    Clock,
    Lock,
    FolderOpen,
    History,
    CheckCircle2,
    XCircle,
    RefreshCw,
    Folder,
    CalendarDays,
    FileCheck2,
    Loader2,
    RotateCcw,
    Archive,
    Save,
    Send,
    LogIn,
    ShieldCheck,
    Wrench,
    Library,
    ListChecks,
    EyeOff,
    UserRound,
    Sparkles,
} from 'lucide';

window.bootstrap = bootstrap;
window.Alpine = Alpine;

/**
 * Editor shell component: relays save requests into the iframe and keeps the
 * revision list in sync after a save.
 */
window.workspaceEditor = (config) => ({    revisions: config.revisions ?? [],
    saveState: '',
    collapsed: false,

    init() {
        window.addEventListener('message', (event) => {
            if (event.data && event.data.type === 'workspace-saved') {
                this.refresh()
            }
        })
    },

    saveNow() {
        const frame = document.getElementById('workspace-frame')

        if (!frame || !frame.contentWindow) {
            return
        }

        frame.contentWindow.postMessage({ type: 'workspace-save' }, '*')
        this.saveState = 'Saving…'
    },

    restore(revision) {
        window.dispatchEvent(new CustomEvent('restore-revision', { detail: revision }))
    },

    confirmDelete(revision) {
        window.dispatchEvent(new CustomEvent('delete-revision', { detail: revision }))
    },

    async refresh() {
        try {
            const response = await fetch(config.revisionsUrl, {
                headers: { Accept: 'application/json' },
            })

            if (!response.ok) {
                throw new Error('refresh failed')
            }

            const data = await response.json()
            this.revisions = data.revisions
            this.saveState = 'Saved'
        } catch (error) {
            this.saveState = 'Could not refresh the revisions'
        }
    },
})

/**
 * Public catalogue: live search and program filter. Nothing is fetched — the
 * published list is already on the page, so suggestions appear as you type and
 * the table filters instantly without a search button.
 */
window.publicCatalogue = (items, initialQuery) => ({
    items: items || [],
    query: initialQuery || '',
    program: '',

    get trimmed() {
        return this.query.trim().toLowerCase()
    },

    get showSuggestions() {
        return this.trimmed.length >= 3
    },

    get suggestions() {
        if (!this.showSuggestions) {
            return []
        }

        return this.items.filter((item) => item.haystack.includes(this.trimmed)).slice(0, 6)
    },

    get isFiltered() {
        return this.trimmed !== '' || this.program !== ''
    },

    get visibleCount() {
        return this.items.filter((item) => this.matches(item.haystack, item.program)).length
    },

    matches(haystack, program) {
        if (this.program !== '' && program !== this.program) {
            return false
        }

        return this.trimmed === '' || (haystack || '').includes(this.trimmed)
    },

    matchRow(haystack, program) {
        return this.matches(haystack, program)
    },

    openFirst() {
        const first = this.suggestions[0]

        if (first) {
            window.location.href = first.url
        }
    },

    reset() {
        this.query = ''
        this.program = ''
    },
})

/**
 * Role switcher in the top bar. The roles are resolved on the server (from FRRS,
 * cached per session) so opening the dialog never waits on a round trip.
 */
window.roleSwitcher = (roles) => ({
    open: false,
    roles: roles || [],

    load() {
        this.open = true
    },

    close() {
        this.open = false
    },
})

Alpine.start();

createIcons({
    icons: {
        Search,
        Menu,
        X,
        ChevronDown,
        ChevronRight,
        ChevronLeft,
        Check,
        CircleAlert,
        Info,
        TriangleAlert,
        FileText,
        LayoutDashboard,
        Users,
        Settings,
        Shield,
        BookOpen,
        Upload,
        Download,
        Eye,
        Trash2,
        Plus,
        ArrowLeft,
        ArrowRight,
        ExternalLink,
        Clock,
        Lock,
        FolderOpen,
        History,
        CheckCircle2,
        XCircle,
        RefreshCw,
        Folder,
        CalendarDays,
        FileCheck2,
        Loader2,
        RotateCcw,
        Archive,
        Save,
        Send,
        LogIn,
        ShieldCheck,
        Wrench,
        Library,
        ListChecks,
        EyeOff,
        UserRound,
        Sparkles,
    },
});
