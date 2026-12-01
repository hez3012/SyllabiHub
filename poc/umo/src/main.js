import { createApp } from 'vue'
import App from './App.vue'
import '@umoteam/editor/style'

// The editor library registers a `beforeunload` guard that makes the browser ask
// "Leave site?" even though every change is autosaved and revisions are saved
// explicitly. Autosave already flushes on pagehide/visibilitychange, so the
// unload prompt is noise here. Ignore only that one event registration.
const nativeAddEventListener = window.addEventListener.bind(window)

window.addEventListener = (type, listener, options) => {
    if (type === 'beforeunload') {
        return
    }

    return nativeAddEventListener(type, listener, options)
}

createApp(App).mount('#app')
