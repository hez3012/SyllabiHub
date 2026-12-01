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
