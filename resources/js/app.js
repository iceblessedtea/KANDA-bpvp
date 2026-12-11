import Alpine from 'alpinejs';
import { pushToggle } from './push';

window.Alpine = Alpine;
Alpine.data('pushToggle', pushToggle);

function createThemeStore() {
    const isDark = document.documentElement.classList.contains('dark');

    return {
        dark: isDark,
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            try {
                localStorage.setItem('kanda_theme', this.dark ? 'dark' : 'light');
            } catch {
                // Storage unavailable
            }
        },
    };
}

Alpine.store('theme', createThemeStore());

Alpine.data('photoQueue', (maxBatch = 10, maxTotal = 20, existingCount = 0) => ({
    files: [],
    previews: [],
    errorMessage: '',
    maxBatch,
    maxTotal,
    existingCount,

    get remainingSlots() {
        return Math.max(0, this.maxTotal - this.existingCount - this.files.length);
    },

    addFromInput(event) {
        this.errorMessage = '';
        const selected = Array.from(event.target.files || []);
        if (!selected.length) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxBytes = 10 * 1024 * 1024;

        for (const file of selected) {
            if (this.files.length >= this.maxBatch) {
                this.errorMessage = `Maksimal ${this.maxBatch} foto per pengiriman.`;
                break;
            }
            if ((this.existingCount + this.files.length) >= this.maxTotal) {
                this.errorMessage = `Batas total ${this.maxTotal} foto per agenda sudah tercapai.`;
                break;
            }
            if (!allowedTypes.includes(file.type) && !/\.(jpe?g|png|webp)$/i.test(file.name)) {
                this.errorMessage = `File "${file.name}" ditolak. Format harus JPG, PNG, atau WEBP.`;
                continue;
            }
            if (file.size > maxBytes) {
                this.errorMessage = `File "${file.name}" melebihi batas 10 MB.`;
                continue;
            }

            this.files.push(file);
            this.previews.push({
                url: URL.createObjectURL(file),
                name: file.name,
                sizeLabel: this.formatSize(file.size),
            });
        }

        event.target.value = '';
        this.syncHiddenInput();
    },

    removeAt(index) {
        const item = this.previews[index];
        if (item?.url) {
            URL.revokeObjectURL(item.url);
        }
        this.files.splice(index, 1);
        this.previews.splice(index, 1);
        this.errorMessage = '';
        this.syncHiddenInput();
    },

    syncHiddenInput() {
        if (!this.$refs.mergedInput) return;
        const dt = new DataTransfer();
        this.files.forEach((f) => dt.items.add(f));
        this.$refs.mergedInput.files = dt.files;
    },

    formatSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    },
}));

Alpine.data('documentQueue', (maxBatch = 5, maxTotal = 10, existingCount = 0) => ({
    files: [],
    items: [],
    errorMessage: '',
    maxBatch,
    maxTotal,
    existingCount,

    get remainingSlots() {
        return Math.max(0, this.maxTotal - this.existingCount - this.files.length);
    },

    addFromInput(event) {
        this.errorMessage = '';
        const selected = Array.from(event.target.files || []);
        if (!selected.length) return;

        const allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt'];
        const maxBytes = 10 * 1024 * 1024;

        for (const file of selected) {
            if (this.files.length >= this.maxBatch) {
                this.errorMessage = `Maksimal ${this.maxBatch} dokumen per pengiriman.`;
                break;
            }
            if ((this.existingCount + this.files.length) >= this.maxTotal) {
                this.errorMessage = `Batas total ${this.maxTotal} dokumen per agenda sudah tercapai.`;
                break;
            }

            const extMatch = /\.([a-z0-9]+)$/i.exec(file.name);
            const ext = extMatch ? extMatch[1].toLowerCase() : '';
            if (!allowedExt.includes(ext)) {
                this.errorMessage = `File "${file.name}" ditolak. Format yang didukung: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, CSV, TXT.`;
                continue;
            }
            if (file.size > maxBytes) {
                this.errorMessage = `File "${file.name}" melebihi batas 10 MB.`;
                continue;
            }

            this.files.push(file);
            this.items.push({
                key: `${file.name}-${file.size}-${Date.now()}-${Math.random()}`,
                name: file.name,
                ext: ext.toUpperCase(),
                sizeLabel: this.formatSize(file.size),
            });
        }

        event.target.value = '';
        this.syncHiddenInput();
    },

    removeAt(index) {
        this.files.splice(index, 1);
        this.items.splice(index, 1);
        this.errorMessage = '';
        this.syncHiddenInput();
    },

    syncHiddenInput() {
        if (!this.$refs.mergedInput) return;
        const dt = new DataTransfer();
        this.files.forEach((f) => dt.items.add(f));
        this.$refs.mergedInput.files = dt.files;
    },

    formatSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    },
}));

Alpine.data('agendaForm', (config) => ({
    categories: config.categories || [],
    selectedCategoryId: String(config.initialCategoryId || ''),
    initialCategoryId: String(config.originalCategoryId || ''),
    isEdit: Boolean(config.isEdit),
    formType: config.initialFormType || '',
    hasJobVacancy: Boolean(config.initialHasJobVacancy),
    vacancies: config.initialVacancies && config.initialVacancies.length
        ? config.initialVacancies
        : [],
    categoryWarning: false,
    submitting: false,

    init() {
        this.updateFormType();
        if (this.hasJobVacancy && this.vacancies.length === 0) {
            this.addVacancy();
        }
    },

    selectCategory(id) {
        const nextId = String(id);
        if (this.isEdit && this.initialCategoryId && nextId !== this.initialCategoryId) {
            const currentCat = this.categories.find((c) => String(c.id) === this.selectedCategoryId);
            const nextCat = this.categories.find((c) => String(c.id) === nextId);
            if (currentCat && nextCat && currentCat.form_type !== nextCat.form_type) {
                this.categoryWarning = true;
            }
        } else {
            this.categoryWarning = false;
        }
        this.selectedCategoryId = nextId;
        this.updateFormType();
    },

    updateFormType() {
        const found = this.categories.find((c) => String(c.id) === String(this.selectedCategoryId));
        this.formType = found ? found.form_type : '';
    },

    toggleVacancy() {
        this.hasJobVacancy = !this.hasJobVacancy;
        if (this.hasJobVacancy && this.vacancies.length === 0) {
            this.addVacancy();
        }
    },

    addVacancy() {
        if (this.vacancies.length >= 20) return;
        this.vacancies.push({
            position: '',
            quota: 1,
            qualifications: '',
            work_location: '',
            deadline: '',
        });
    },

    removeVacancy(index) {
        this.vacancies.splice(index, 1);
    },

    onSubmit(event) {
        if (this.submitting) {
            event.preventDefault();
            return;
        }
        this.submitting = true;
    },
}));

Alpine.data('photoLightbox', (items = []) => ({
    items,
    open: false,
    currentIndex: 0,
    lastFocused: null,

    show(index) {
        this.lastFocused = document.activeElement;
        this.currentIndex = index;
        this.open = true;
        document.body.style.overflow = 'hidden';
        this.$nextTick(() => {
            this.$refs.closeBtn?.focus();
        });
    },

    close() {
        this.open = false;
        document.body.style.overflow = '';
        this.$nextTick(() => {
            this.lastFocused?.focus();
        });
    },

    prev() {
        if (!this.items.length) return;
        this.currentIndex = (this.currentIndex - 1 + this.items.length) % this.items.length;
    },

    next() {
        if (!this.items.length) return;
        this.currentIndex = (this.currentIndex + 1) % this.items.length;
    },

    get current() {
        return this.items[this.currentIndex] || null;
    },
}));

Alpine.start();
