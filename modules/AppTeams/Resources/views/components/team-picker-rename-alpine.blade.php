teamId: @js((int) $team->id),
renaming: false,
saving: false,
savedName: @js($team->name),
name: @js($team->name),
startRename() {
    this.name = this.savedName;
    this.renaming = true;
    this.$nextTick(() => {
        const el = this.$refs.nameInput;
        el?.focus();
        el?.select();
    });
},
cancelRename() {
    this.renaming = false;
    this.name = this.savedName;
},
applyRename(detail) {
    this.savedName = detail.name;
    this.name = detail.name;
},
async submitRename(event) {
    event.preventDefault();
    if (this.saving) {
        return;
    }
    this.saving = true;
    const form = event.target;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const fieldError = payload.errors?.name?.[0];
            throw new Error(fieldError || payload.message || @js(__('Could not update team name.')));
        }
        if (payload.team) {
            this.applyRename(payload.team);
            window.dispatchEvent(new CustomEvent('workspace-team-renamed', { detail: payload.team }));
        }
        this.renaming = false;
    } catch (error) {
        window.alert(error?.message || @js(__('Could not update team name.')));
    } finally {
        this.saving = false;
    }
},