const STORAGE_PREFIX = "tendaku:form-draft:";
const SAVE_DELAY_MS = 300;

/**
 * Ambil nilai field form yang ingin disimpan sebagai draft.
 * File input sengaja dilewati karena tidak bisa disimpan di localStorage.
 */
function collectValues(root, fields) {
    const values = {};

    fields.forEach((name) => {
        const field = root.elements.namedItem(name);

        if (!field || !field.tagName || field.type === "file") {
            return;
        }

        values[name] = field.type === "checkbox" ? field.checked : field.value;
    });

    return values;
}

function hasUserContent(values) {
    return Object.entries(values).some(([name, value]) => {
        // Status aktif default-nya sudah tercentang, jadi bukan isian pengguna.
        if (name === "is_active") {
            return false;
        }

        return String(value ?? "").trim() !== "";
    });
}

export function createFormDraftState(config = {}) {
    return {
        draftStorageKey: "",
        draftFields: Array.isArray(config.fields) ? config.fields : [],
        draftAvailable: false,
        draftSavedAt: null,
        draftValues: null,
        draftTimer: null,
        draftSubmitting: false,
        draftRestoring: false,

        get draftSavedLabel() {
            if (!this.draftSavedAt) {
                return "";
            }

            const savedAt = this.draftSavedAt instanceof Date
                ? this.draftSavedAt
                : new Date(this.draftSavedAt);

            return savedAt.toLocaleTimeString("id-ID", {
                hour: "2-digit",
                minute: "2-digit",
            });
        },

        init() {
            this.draftStorageKey = `${STORAGE_PREFIX}${config.key || window.location.pathname}`;

            this.onDraftInput = () => this.scheduleDraftSave();
            this.onDraftSubmit = () => this.clearDraft();
            this.onDraftPageHide = () => this.persistDraft();

            this.$root.addEventListener("input", this.onDraftInput);
            this.$root.addEventListener("change", this.onDraftInput);
            this.$root.addEventListener("submit", this.onDraftSubmit);
            window.addEventListener("pagehide", this.onDraftPageHide);
            document.addEventListener("livewire:navigating", this.onDraftPageHide);

            this.loadDraft();

            // Setelah validasi server gagal, form dirender ulang dengan old().
            // Simpan kembali sebagai draft supaya tidak hilang saat pindah halaman.
            if (config.hasErrors) {
                this.persistDraft();
            }
        },

        destroy() {
            this.persistDraft();
            this.clearDraftTimer();

            this.$root.removeEventListener("input", this.onDraftInput);
            this.$root.removeEventListener("change", this.onDraftInput);
            this.$root.removeEventListener("submit", this.onDraftSubmit);
            window.removeEventListener("pagehide", this.onDraftPageHide);
            document.removeEventListener("livewire:navigating", this.onDraftPageHide);
        },

        loadDraft() {
            if (!this.draftStorageKey) {
                return;
            }

            try {
                const raw = window.localStorage.getItem(this.draftStorageKey);

                if (!raw) {
                    return;
                }

                const draft = JSON.parse(raw);

                if (!draft || typeof draft !== "object" || !draft.values) {
                    window.localStorage.removeItem(this.draftStorageKey);

                    return;
                }

                if (!hasUserContent(draft.values)) {
                    window.localStorage.removeItem(this.draftStorageKey);

                    return;
                }

                this.draftValues = draft.values;
                this.draftSavedAt = draft.savedAt ? new Date(draft.savedAt) : null;
                this.draftAvailable = true;
            } catch (error) {
                window.localStorage.removeItem(this.draftStorageKey);
            }
        },

        scheduleDraftSave() {
            if (this.draftSubmitting || this.draftRestoring) {
                return;
            }

            // Pengguna mulai mengetik lagi, banner draft lama tidak relevan.
            this.draftAvailable = false;
            this.draftValues = null;

            this.clearDraftTimer();
            this.draftTimer = window.setTimeout(() => this.persistDraft(), SAVE_DELAY_MS);
        },

        persistDraft() {
            if (!this.draftStorageKey || this.draftSubmitting) {
                return;
            }

            this.clearDraftTimer();

            const values = collectValues(this.$root, this.draftFields);

            if (!hasUserContent(values)) {
                window.localStorage.removeItem(this.draftStorageKey);

                return;
            }

            try {
                window.localStorage.setItem(
                    this.draftStorageKey,
                    JSON.stringify({ savedAt: Date.now(), values }),
                );
                this.draftSavedAt = new Date();
            } catch (error) {
                // localStorage penuh atau diblokir: form tetap bisa disubmit.
            }
        },

        restoreDraft() {
            if (!this.draftValues) {
                return;
            }

            this.draftRestoring = true;

            Object.entries(this.draftValues).forEach(([name, value]) => {
                const field = this.$root.elements.namedItem(name);

                if (!field || !field.tagName || field.type === "file") {
                    return;
                }

                if (field.type === "checkbox") {
                    field.checked = Boolean(value);

                    return;
                }

                field.value = String(value ?? "");
            });

            this.draftRestoring = false;
            this.draftAvailable = false;
            this.draftValues = null;
        },

        discardDraft() {
            this.clearDraftTimer();

            if (this.draftStorageKey) {
                window.localStorage.removeItem(this.draftStorageKey);
            }

            this.draftAvailable = false;
            this.draftValues = null;
            this.draftSavedAt = null;
        },

        clearDraft() {
            this.draftSubmitting = true;
            this.clearDraftTimer();

            if (this.draftStorageKey) {
                window.localStorage.removeItem(this.draftStorageKey);
            }

            this.draftAvailable = false;
            this.draftValues = null;
            this.draftSavedAt = null;
        },

        clearDraftTimer() {
            if (this.draftTimer) {
                window.clearTimeout(this.draftTimer);
                this.draftTimer = null;
            }
        },
    };
}

function registerFormDraft() {
    if (typeof window !== "undefined" && window.Alpine) {
        window.Alpine.data("formDraft", createFormDraftState);
    }
}

document.addEventListener("alpine:init", registerFormDraft);

if (typeof window !== "undefined" && window.Alpine) {
    registerFormDraft();
}
